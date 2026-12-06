<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;

class StoreSettingController extends Controller
{
    /**
     * تنظیمات عمومی فروشگاه برای استفاده در سایت (فوتر، هزینه ارسال، مالیات).
     */
    public function index(): JsonResponse
    {
        $settings = StoreSetting::publicSettings();

        return response()->json([
            'success' => true,
            'data' => [
                'store_name' => $settings['store_name'],
                'store_slogan' => $settings['store_slogan'],
                'store_phone' => $settings['store_phone'],
                'store_mobile' => $settings['store_mobile'],
                'store_email' => $settings['store_email'],
                'store_address' => $settings['store_address'],
                'store_working_hours' => $settings['store_working_hours'],
                'store_instagram' => $settings['store_instagram'],
                'store_telegram' => $settings['store_telegram'],
                'store_whatsapp' => $settings['store_whatsapp'],
                'support_note' => $settings['support_note'],
                'shipping_note' => $settings['shipping_note'],
                'return_policy_days' => (int) $settings['return_policy_days'],
                'vat_enabled' => $this->toBool($settings['vat_enabled']),
                'vat_percent' => $this->toPercent($settings['vat_percent']),
                'shipping_cost' => (float) $settings['shipping_cost'],
                'free_shipping_enabled' => $this->toBool(
                    $settings['free_shipping_enabled']
                ),
                'free_shipping_threshold' => (float) $settings['free_shipping_threshold'],

                /*
                 * سقف مبلغ سفارش «پرداخت در محل» (تومان؛ صفر = بدون سقف).
                 * چک‌اوت برای غیرفعال‌کردن گزینهٔ COD و نمایش علت از این عدد
                 * استفاده می‌کند؛ اعتبارسنجی نهایی سمت سرور انجام می‌شود.
                 */
                'cod_max_total' => max(0, (int) config('payment.cod_max_total', 0)),

                /*
                 * کارمزد پرداخت در محل (تومان؛ صفر = بدون کارمزد). چک‌اوت این
                 * عدد را به مبلغ نهایی COD اضافه و نمایش می‌دهد؛ محاسبهٔ نهایی
                 * همیشه سمت سرور انجام می‌شود.
                 */
                'cod_fee' => max(0, (int) config('payment.cod_fee', 0)),

                /*
                 * تصویر پشت کارت‌های «دسته‌بندی محصولات» صفحهٔ اول
                 * (slug → مسیر فایل روی دیسک public). خالی‌بودن یک اسلاگ یعنی
                 * کارت همان شکل سادهٔ قبلی (بدون عکس) نمایش داده شود.
                 */
                'home_category_cards' => StoreSetting::homeCategoryCardImages(),

                /*
                 * تصویر مخصوص موبایل/تبلت همان کارت‌ها. کارت در موبایل عریض
                 * (~۲:۱) و در دسکتاپ مربع رندر می‌شود؛ اسلاگ بدون تصویر موبایل
                 * یعنی همان تصویر دسکتاپ استفاده شود (سازگاری با نصب قبلی).
                 */
                'home_category_cards_mobile' => StoreSetting::homeCategoryCardImages('mobile'),

                /*
                 * آیا پرداخت آنلاین در این نصب فعال است؟ (`PAYMENT_MODE` در
                 * محیط production به‌صورت سخت‌گیرانه `disabled` می‌شود.) چک‌اوت
                 * با این فلگ گزینهٔ «پرداخت آنلاین» را غیرفعال و «پرداخت در
                 * محل» را پیش‌فرض می‌کند تا مشتری به خطای 403 در صفحهٔ پرداخت
                 * نخورد. اعتبارسنجی نهایی همیشه سمت سرور است.
                 */
                'payment_online_enabled' => app(\App\Services\Payments\PaymentGatewayManager::class)->onlineEnabled()
                    || config('payment.mode') === 'demo',

                /*
                 * تنظیمات «چه اطلاعاتی روی کارت محصول نمایش داده شود»، به
                 * تفکیک صفحهٔ محصولات (grid)، صفحهٔ اول (home)، ریل افقی
                 * (rail) و مودال نمایش سریع (quick_view). پیش‌فرض‌ها همان
                 * رفتار قبلی سایت‌اند.
                 */
                'product_card' => StoreSetting::productCardSettings(),
            ],
        ]);
    }

    /**
     * درصد مالیات فعال فروشگاه.
     */
    public function tax(): JsonResponse
    {
        $settings = StoreSetting::publicSettings();

        $vatEnabled = $this->toBool($settings['vat_enabled']);

        return response()->json([
            'success' => true,
            'data' => [
                'vat_enabled' => $vatEnabled,
                'vat_percent' => $vatEnabled
                    ? $this->toPercent($settings['vat_percent'])
                    : 0,
            ],
        ]);
    }

    private function toBool(string|bool|null $value): bool
    {
        return filter_var((string) $value, FILTER_VALIDATE_BOOLEAN);
    }

    private function toPercent(string|float|null $value): float
    {
        return min(max((float) $value, 0), 100);
    }
}

