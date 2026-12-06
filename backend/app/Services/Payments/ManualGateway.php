<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;

/**
 * درایور «کارت به کارت» — پرداخت آنلاین بدون نیاز به درگاه.
 *
 * مشتری مبلغ را به شمارهٔ کارت فروشگاه واریز می‌کند و شمارهٔ پیگیری را در سایت
 * ثبت می‌کند؛ تراکنش تا تایید مدیر در وضعیت `awaiting_review` می‌ماند و تایید
 * نهایی از همان مسیر مدیریت سفارش‌ها انجام می‌شود.
 *
 * شمارهٔ کارت از env می‌آید (`PAYMENT_CARD_NUMBER` / `PAYMENT_CARD_HOLDER`)؛
 * تا شمارهٔ کارت تنظیم نشود این درایور غیرفعال است و چک‌اوت گزینهٔ آنلاین را
 * نشان نمی‌دهد.
 */
class ManualGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'manual';
    }

    public function label(): string
    {
        return 'کارت به کارت';
    }

    public function isEnabled(): bool
    {
        $config = config('payment.gateways.manual', []);

        return (bool) ($config['enabled'] ?? false)
            && trim((string) ($config['card_number'] ?? '')) !== '';
    }

    public function initiate(Order $order, Payment $payment): array
    {
        $minutes = max(1, (int) config('payment.gateways.manual.deadline_minutes', 120));

        return [
            'mode' => 'manual',
            'url' => null,
            'message' => 'مبلغ سفارش را به شمارهٔ کارت زیر واریز کنید و سپس دکمهٔ «پرداخت کردم» را بزنید.',
            'instructions' => [
                'gateway' => $this->key(),
                'gateway_label' => $this->label(),
                'card_number' => $this->cardNumber(),
                'card_holder' => (string) config('payment.gateways.manual.card_holder', ''),
                'amount' => (float) $payment->amount,
                'order_number' => (string) $order->order_number,
                'deadline_minutes' => $minutes,
                'deadline_at' => now()->addMinutes($minutes)->toIso8601String(),
            ],
        ];
    }

    /**
     * تایید «کارت به کارت» فقط توسط مدیر است؛ بازگشت از درگاه وجود ندارد.
     */
    public function confirm(Order $order, Payment $payment, array $payload = []): array
    {
        return [
            'success' => false,
            'message' => 'تایید پرداخت کارت به کارت فقط توسط مدیر فروشگاه انجام می‌شود.',
        ];
    }

    /** شمارهٔ کارت به‌صورت گروه‌بندی‌شدهٔ چهاررقمی. */
    public function cardNumber(): string
    {
        $digits = preg_replace('/\D+/', '', (string) config('payment.gateways.manual.card_number', '')) ?? '';

        return trim(chunk_split($digits, 4, ' '));
    }
}
