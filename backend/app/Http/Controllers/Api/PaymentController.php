<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PaymentService;
use App\Support\PaymentStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * مسیرهای عمومی/مشتری پرداخت:
 * - بازگشت از درگاه (`callback`): عمومی است و امنیتش با `payment.callback_token`
 *   و تایید سمت سرور درایور (`confirm`) تامین می‌شود؛ به هیچ هویت کاربری
 *   وابسته نیست چون درگاه بیرونی است.
 * - `fakeStart`: صفحهٔ شبیه‌سازی درگاه آزمایشی؛ در production بسته است.
 * - `claim`: اعلام «پرداخت کردم» در روش کارت به کارت (نیازمند ورود مشتری).
 */
class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    /** بازگشت از درگاه و تایید سمت سرور، سپس بازگشت کاربر به صفحهٔ پرداخت. */
    public function callback(Request $request, string $gateway): RedirectResponse
    {
        $driver = $this->gateways->resolve($gateway);

        abort_if($driver === null || ! $driver->isEnabled(), 404);

        $payment = Payment::query()->find((int) $request->query('payment'));

        abort_if($payment === null, 404);

        $token = (string) $request->query('token');

        abort_unless(
            $payment->callback_token !== null
            && hash_equals((string) $payment->callback_token, $token),
            403
        );

        $order = $payment->order;

        abort_if($order === null, 404);

        // بازگشت دوباره از درگاه: پرداخت تکرار نمی‌شود.
        if ($payment->status === PaymentStatus::PAID) {
            return $this->backToStore($order, 'success');
        }

        $result = $driver->confirm($order, $payment, $request->query());

        if (($result['success'] ?? false) === true) {
            $this->payments->settle(
                $payment,
                isset($result['ref_id']) ? (string) $result['ref_id'] : null,
                ['gateway_payload' => $request->query()]
            );

            return $this->backToStore($order, 'success');
        }

        $this->payments->fail(
            $payment,
            (string) ($result['message'] ?? 'پرداخت تایید نشد.')
        );

        return $this->backToStore($order, 'failed');
    }

    /** صفحهٔ شبیه‌سازی‌شدهٔ درگاه آزمایشی (فقط خارج از production). */
    public function fakeStart(Request $request, Payment $payment): RedirectResponse
    {
        abort_if(app()->environment('production'), 404);

        $driver = $this->gateways->resolve('fake');

        abort_if($driver === null || ! $driver->isEnabled(), 404);
        abort_if($payment->gateway !== 'fake', 404);

        $token = (string) $request->query('token');

        abort_unless(
            $payment->callback_token !== null
            && hash_equals((string) $payment->callback_token, $token),
            403
        );

        $query = http_build_query([
            'payment' => $payment->getKey(),
            'token' => $payment->callback_token,
            'status' => 'OK',
        ]);

        return redirect()->away(url('/api/v1/payments/callback/fake?'.$query));
    }

    /** اعلام پرداخت کارت به کارت توسط مشتری (پس از واریز). */
    public function claim(Request $request, string $orderNumber): JsonResponse
    {
        $validated = $request->validate([
            'payer_reference' => ['required', 'string', 'min:2', 'max:60'],
        ]);

        $user = $request->user();

        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->where('user_id', $user?->id)
            ->first();

        if ($order === null) {
            return response()->json([
                'success' => false,
                'message' => 'سفارش موردنظر پیدا نشد.',
            ], 404);
        }

        $result = $this->payments->claim($order, (string) $validated['payer_reference']);

        if (($result['ok'] ?? false) !== true) {
            return response()->json([
                'success' => false,
                'message' => $result['error'] ?? 'اعلام پرداخت انجام نشد.',
            ], (int) ($result['status'] ?? 422));
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'] ?? 'اعلام پرداخت ثبت شد.',
            'data' => [
                'payment' => $result['payment'] ?? null,
                'already_claimed' => (bool) ($result['already_claimed'] ?? false),
            ],
        ]);
    }

    /** بازگشت کاربر به صفحهٔ پرداخت سایت با نتیجه. */
    private function backToStore(Order $order, string $result): RedirectResponse
    {
        $base = rtrim((string) config('app.frontend_url'), '/');

        return redirect()->away(sprintf(
            '%s/payment/%s?result=%s',
            $base,
            $order->order_number,
            $result
        ));
    }
}
