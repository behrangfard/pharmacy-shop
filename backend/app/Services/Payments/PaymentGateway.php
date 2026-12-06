<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;

/**
 * قرارداد مشترک همهٔ روش‌های پرداخت آنلاین.
 *
 * هر درگاه واقعی (زرین‌پال، آیدی‌پی، …) فقط یک کلاس با همین قرارداد است؛
 * کنترلرها، جدول `payments` و رابط کاربری با درگاه کاری ندارند.
 */
interface PaymentGateway
{
    /** کلید درایور؛ همان مقدار `payments.gateway` (مثل manual یا zarinpal). */
    public function key(): string;

    /** برچسب فارسی برای نمایش در رابط کاربری. */
    public function label(): string;

    /** آیا این درایور روی این نصب فعال و قابل استفاده است؟ */
    public function isEnabled(): bool;

    /**
     * شروع پرداخت.
     *
     * خروجی:
     * - `mode`: `redirect` (انتقال کاربر به درگاه) یا `manual` (دستور پرداخت دستی)
     * - `url`: آدرس انتقال، وقتی mode = redirect
     * - `instructions`: آرایهٔ اطلاعات نمایشی، وقتی mode = manual
     * - `message`: متن راهنمای فارسی برای مشتری
     *
     * @return array{mode: string, url?: string|null, instructions?: array<string, mixed>, message: string}
     */
    public function initiate(Order $order, Payment $payment): array;

    /**
     * تایید پرداخت پس از بازگشت کاربر (یا تایید مدیر در روش دستی).
     *
     * @param  array<string, mixed>  $payload  دادهٔ بازگشتی درگاه/مدیر
     * @return array{success: bool, ref_id?: string|null, message?: string|null}
     */
    public function confirm(Order $order, Payment $payment, array $payload = []): array;
}
