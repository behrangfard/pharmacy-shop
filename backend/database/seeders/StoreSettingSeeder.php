<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

/**
 * مقدارهای اولیهٔ «اطلاعات فروشگاه» برای نصب تازه.
 *
 * فقط کلیدهایی که هنوز در جدول `store_settings` ذخیره نشده‌اند پر می‌شوند؛
 * مقدارهای ذخیره‌شده (ویرایش‌شده از پنل مدیریت) هرگز بازنویسی نمی‌شوند، پس
 * اجرای این Seeder امن است و هیچ‌وقت اطلاعات واقعی مدیر را پاک نمی‌کند.
 *
 * مقدارهای اینجا placeholderهای شروع کار هستند؛ مدیر فروشگاه باید بعداً از
 * پنل «تنظیمات فروشگاه» تلفن، آدرس و شبکه‌های اجتماعی واقعی را وارد کند.
 */
class StoreSettingSeeder extends Seeder
{
    /**
     * @return array<string, string|int|bool>
     */
    private function placeholders(): array
    {
        return [
            'store_name' => 'بهرنگ شاپ',
            'store_slogan' => 'فروشگاه آنلاین لباس زیر با تمرکز بر کیفیت و راحتی',
            'store_phone' => '021-44445555',
            'store_mobile' => '09121112233',
            'store_email' => 'info@behrangshop.ir',
            'store_address' => 'تهران، خیابان ولیعصر، کوچه بهار، پلاک ۱۲، واحد ۳',
            'store_working_hours' => 'شنبه تا پنجشنبه، ۱۰ تا ۲۰',
            'store_instagram' => 'https://instagram.com/behrangshop',
            'store_telegram' => 'https://t.me/behrangshop',
            'store_whatsapp' => '09121112233',
            'vat_enabled' => true,
            'vat_percent' => 10,
            'shipping_cost' => 45000,
            'free_shipping_enabled' => true,
            'free_shipping_threshold' => 1500000,
            'shipping_note' => 'ارسال سفارش‌ها ۱ تا ۳ روز کاری پس از تأیید پرداخت انجام می‌شود.',
            'return_policy_days' => 7,
            'support_note' => 'همراه شما در مسیر خرید',
        ];
    }

    public function run(): void
    {
        $existing = StoreSetting::query()->pluck('key')->all();
        $filled = 0;

        foreach ($this->placeholders() as $key => $value) {
            if (in_array($key, $existing, true)) {
                continue;
            }

            StoreSetting::setValue($key, $value);
            $filled++;
        }

        if ($filled > 0) {
            StoreSetting::forgetCache();
        }

        $this->command?->info(
            "StoreSettingSeeder: {$filled} key(s) filled; existing values untouched."
        );
    }
}
