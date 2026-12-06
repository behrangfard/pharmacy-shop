<?php

namespace App\Services\Payments;

use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Notifications\AdminNotificationService;
use App\Support\OrderStatus;
use App\Support\PaymentMethod;
use App\Support\PaymentStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * هماهنگ‌کنندهٔ تراکنش‌های پرداخت (بدون آگاهی از درگاه مشخص).
 *
 * قواعد کلیدی:
 * - هر سفارش در هر لحظه فقط یک تراکنش باز دارد؛ شروع دوبارهٔ پرداخت همان
 *   تراکنش را ادامه می‌دهد (کاربر نباید با چند تراکنش روبه‌رو شود).
 * - `settle` کاملاً idempotent است: بازگشت دوبارهٔ درگاه پرداخت را تکرار نمی‌کند.
 * - «کارت به کارت» تا تایید مدیر `awaiting_review` می‌ماند و سفارش پرداخت‌شده
 *   محسوب نمی‌شود؛ تایید از مسیر مدیریت سفارش‌ها (`settle`) انجام می‌شود.
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly AdminNotificationService $notifications,
    ) {}

    /**
     * شروع (یا ادامهٔ) پرداخت آنلاین سفارش.
     *
     * @return array<string, mixed>
     */
    public function start(Order $order, ?string $requestedGateway = null): array
    {
        if ($order->payment_method === PaymentMethod::COD) {
            return $this->error(
                'این سفارش با روش «پرداخت در محل» ثبت شده است و پرداخت آنلاین برای آن امکان‌پذیر نیست.',
                422
            );
        }

        if (in_array($order->status, [OrderStatus::CANCELLED, 'canceled'], true)) {
            return $this->error('این سفارش لغو شده و امکان پرداخت آن وجود ندارد.', 422);
        }

        if ($order->payment_status === 'paid') {
            return ['ok' => true, 'already_paid' => true, 'message' => 'این سفارش قبلاً پرداخت شده است.'];
        }

        $gateway = $this->gateways->active($requestedGateway);

        if ($gateway === null) {
            return $this->error('درگاه پرداخت فروشگاه فعال نیست. لطفاً با پشتیبانی تماس بگیرید.', 503);
        }

        return DB::transaction(function () use ($order, $gateway): array {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return $this->error('سفارش موردنظر پیدا نشد.', 404);
            }

            $payment = Payment::query()
                ->where('order_id', $locked->getKey())
                ->whereIn('status', PaymentStatus::OPEN)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($payment !== null && $payment->gateway !== $gateway->key()) {
                $payment->status = PaymentStatus::CANCELLED;
                $payment->failure_reason = 'روش پرداخت تغییر کرد.';
                $payment->save();
                $payment = null;
            }

            /*
             * تراکنش «کارت به کارت» که مهلتش گذشته باشد منقضی و با تراکنش
             * تازه جایگزین می‌شود؛ وگرنه مشتری روی صفحهٔ پرداخت با مهلت
             * تمام‌شده روبه‌رو می‌شد.
             */
            if ($payment !== null && $payment->gateway === 'manual') {
                $deadline = $this->manualDeadline($payment);

                if (
                    $payment->status === PaymentStatus::PENDING
                    && $deadline !== null
                    && now()->greaterThan($deadline)
                ) {
                    $payment->status = PaymentStatus::EXPIRED;
                    $payment->failure_reason = 'مهلت پرداخت کارت به کارت تمام شد.';
                    $payment->save();
                    $payment = null;
                }
            }

            $payment ??= Payment::create([
                'order_id' => $locked->getKey(),
                'gateway' => $gateway->key(),
                'status' => PaymentStatus::PENDING,
                'amount' => $locked->total,
                'callback_token' => Str::random(40),
            ]);

            $initiation = $gateway->initiate($locked, $payment);

            $locked->payment_gateway = $gateway->key();
            $locked->save();

            return [
                'ok' => true,
                'payment' => $this->present($payment->fresh()),
                'payment_mode' => $initiation['mode'] ?? 'redirect',
                'payment_url' => $initiation['url'] ?? null,
                'instructions' => $initiation['instructions'] ?? null,
                'awaiting_review' => $payment->status === PaymentStatus::AWAITING_REVIEW,
                'message' => (string) ($initiation['message'] ?? ''),
            ];
        }, 3);
    }

    /**
     * اعلام «پرداخت کردم» در روش کارت به کارت.
     *
     * @return array<string, mixed>
     */
    public function claim(Order $order, string $reference): array
    {
        if ($order->payment_method === PaymentMethod::COD) {
            return $this->error('این سفارش پرداخت در محل است و نیازی به اعلام پرداخت ندارد.', 422);
        }

        if ($order->payment_status === 'paid') {
            return $this->error('این سفارش قبلاً پرداخت و تایید شده است.', 422);
        }

        return DB::transaction(function () use ($order, $reference): array {
            $payment = Payment::query()
                ->where('order_id', $order->getKey())
                ->whereIn('status', PaymentStatus::OPEN)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                return $this->error(
                    'تراکنش بازی برای این سفارش پیدا نشد. ابتدا دکمهٔ «پرداخت» را بزنید تا شمارهٔ کارت نمایش داده شود.',
                    404
                );
            }

            if ($payment->status === PaymentStatus::AWAITING_REVIEW) {
                return [
                    'ok' => true,
                    'already_claimed' => true,
                    'payment' => $this->present($payment),
                    'message' => 'پرداخت شما قبلاً اعلام شده و در انتظار تایید فروشگاه است.',
                ];
            }

            $deadline = $this->manualDeadline($payment);

            if ($deadline !== null && now()->greaterThan($deadline)) {
                $payment->status = PaymentStatus::EXPIRED;
                $payment->failure_reason = 'مهلت اعلام پرداخت تمام شد.';
                $payment->save();

                return $this->error(
                    'مهلت اعلام پرداخت این سفارش تمام شده است. لطفاً پرداخت را دوباره شروع کنید.',
                    422
                );
            }

            $payment->status = PaymentStatus::AWAITING_REVIEW;
            $payment->payer_reference = Str::limit($reference, 180, '');
            $payment->claimed_at = now();
            $payment->save();

            $this->notifications->push(
                AdminNotification::TYPE_ORDER,
                "اعلام پرداخت کارت به کارت: {$order->order_number}",
                trim(sprintf(
                    '%s • %s تومان • پیگیری: %s',
                    (string) $order->recipient_name,
                    number_format((float) $payment->amount),
                    (string) $reference,
                )),
                '/admin/orders',
                [
                    'order_number' => $order->order_number,
                    'payment_id' => $payment->getKey(),
                    'payer_reference' => (string) $reference,
                ],
            );

            return [
                'ok' => true,
                'already_claimed' => false,
                'payment' => $this->present($payment->fresh()),
                'message' => 'اعلام پرداخت ثبت شد و پس از تایید فروشگاه، سفارش شما پردازش می‌شود.',
            ];
        }, 3);
    }

    /**
     * بستن تراکنش به‌عنوان پرداخت‌شده (بازگشت درگاه یا تایید مدیر). idempotent است.
     *
     * @param  array<string, mixed>  $payload
     */
    public function settle(Payment $payment, ?string $refId = null, array $payload = []): bool
    {
        return DB::transaction(function () use ($payment, $refId, $payload): bool {
            $locked = Payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->status === PaymentStatus::PAID) {
                return false;
            }

            $order = Order::query()
                ->whereKey($locked->order_id)
                ->lockForUpdate()
                ->first();

            $locked->status = PaymentStatus::PAID;
            $locked->paid_at = now();

            if (is_string($refId) && $refId !== '') {
                $locked->ref_id = $refId;
            }

            if ($payload !== []) {
                $locked->payload = array_merge((array) $locked->payload, $payload);
            }

            $locked->save();

            // تراکنش‌های باز دیگر همین سفارش بسته می‌شوند.
            Payment::query()
                ->where('order_id', $locked->order_id)
                ->whereKeyNot($locked->getKey())
                ->whereIn('status', PaymentStatus::OPEN)
                ->update([
                    'status' => PaymentStatus::CANCELLED,
                    'failure_reason' => 'پرداخت با تراکنش دیگری تکمیل شد.',
                ]);

            if ($order === null) {
                return true;
            }

            $order->payment_status = 'paid';
            $order->paid_at ??= now();
            $order->payment_gateway = $locked->gateway;

            if ($order->status === OrderStatus::PENDING) {
                $order->status = OrderStatus::PROCESSING;
            }

            $order->save();

            return true;
        }, 3);
    }

    /** ثبت تلاش ناموفق؛ سفارش پرداخت‌نشده می‌ماند. */
    public function fail(Payment $payment, string $reason): void
    {
        if ($payment->status === PaymentStatus::PAID) {
            return;
        }

        $payment->status = PaymentStatus::FAILED;
        $payment->failure_reason = Str::limit($reason, 480, '…');
        $payment->save();
    }

    /** آخرین تراکنش باز سفارش (برای نمایش وضعیت در جزئیات سفارش). */
    public function openPayment(Order $order): ?Payment
    {
        return Payment::query()
            ->where('order_id', $order->getKey())
            ->whereIn('status', PaymentStatus::OPEN)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * خلاصهٔ امن تراکنش برای پاسخ API (بدون توکن بازگشت و payload خام).
     *
     * @return array<string, mixed>
     */
    public function present(Payment $payment): array
    {
        return [
            'id' => $payment->getKey(),
            'gateway' => $payment->gateway,
            'status' => $payment->status,
            'status_label' => PaymentStatus::label($payment->status),
            'amount' => (float) $payment->amount,
            'ref_id' => $payment->ref_id,
            'payer_reference' => $payment->payer_reference,
            'created_at' => optional($payment->created_at)?->toIso8601String(),
            'claimed_at' => optional($payment->claimed_at)?->toIso8601String(),
            'deadline_at' => optional($this->manualDeadline($payment))?->toIso8601String(),
        ];
    }

    /** مهلت اعلام پرداخت کارت به کارت (فقط درایور manual). */
    public function manualDeadline(Payment $payment): ?Carbon
    {
        if ($payment->gateway !== 'manual' || $payment->created_at === null) {
            return null;
        }

        $minutes = max(1, (int) config('payment.gateways.manual.deadline_minutes', 120));

        return $payment->created_at->copy()->addMinutes($minutes);
    }

    /** ابطال تراکنش‌های بازِ سفارش (مثلاً وقتی سفارش لغو می‌شود). */
    public function cancelOpen(Order $order, string $reason = 'سفارش لغو شد.'): void
    {
        Payment::query()
            ->where('order_id', $order->getKey())
            ->whereIn('status', PaymentStatus::OPEN)
            ->update([
                'status' => PaymentStatus::CANCELLED,
                'failure_reason' => $reason,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function error(string $message, int $status): array
    {
        return ['ok' => false, 'error' => $message, 'status' => $status];
    }
}
