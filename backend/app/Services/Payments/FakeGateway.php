<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;

/**
 * درایور آزمایشی: نقش یک درگاه واقعی را بازی می‌کند تا کل مسیر
 * «شروع پرداخت → بازگشت از درگاه → تایید سمت سرور» بدون درگاه واقعی تست شود.
 *
 * امنیت: در محیط production هرگز فعال نمی‌شود (هم در isEnabled و هم در کنترلر
 * بررسی می‌شود) و پیش‌فرض هم خاموش است (`PAYMENT_FAKE_ENABLED=false`).
 */
class FakeGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'fake';
    }

    public function label(): string
    {
        return 'پرداخت آزمایشی';
    }

    public function isEnabled(): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        return (bool) config('payment.gateways.fake.enabled', false);
    }

    public function initiate(Order $order, Payment $payment): array
    {
        return [
            'mode' => 'redirect',
            'url' => url(sprintf(
                '/api/v1/payments/%d/fake/start?token=%s',
                $payment->id,
                (string) $payment->callback_token
            )),
            'message' => 'در حال انتقال به درگاه آزمایشی…',
        ];
    }

    public function confirm(Order $order, Payment $payment, array $payload = []): array
    {
        return [
            'success' => true,
            'ref_id' => 'TEST-'.$payment->id,
            'message' => 'پرداخت آزمایشی با موفقیت تایید شد.',
        ];
    }
}
