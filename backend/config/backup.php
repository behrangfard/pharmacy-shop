<?php

/*
|--------------------------------------------------------------------------
| بکاپ خودکار (مستقل از هاست)
|--------------------------------------------------------------------------
|
| هدف: نسخهٔ قابل‌بازیابی از «دیتابیس + فایل‌های آپلودی» بیرون از سرور نگه
| داشته شود تا خرابی سرور، حذف پروژه در پلتفرم ابری یا انتقال به هاست جدید
| هیچ‌کدام باعث از دست رفتن داده نشود.
|
| خروجی‌ها فایل‌های استاندارد هستند (دامپ SQL + آرشیو tar.gz + manifest
| JSON) و روی هر سروری بازیابی می‌شوند؛ به سرویس بکاپ هیچ پلتفرمی وابسته
| نیستیم. برای رمزگذاری، `BACKUP_ENCRYPTION_KEY` را با
| `php artisan backup:key` بسازید و در env بگذارید.
|
| `disk`: نام دیسک در config/filesystems.php. پیش‌فرض `local` است
| (storage/app/private/backups). برای باکت بیرونی، دیسک `s3` را با
| AWS_* تنظیم کنید؛ درایور S3 لاراول به پکیج
| `league/flysystem-aws-s3-v3` نیاز دارد (در DEPLOY.md توضیح داده شده).
|
*/

/*
| گزینه‌های اتصال مشترک `mysqldump` و `mysql` (دامپ و آزمون بازیابی).
| از کلاینت MariaDB نسخهٔ ۱۱.۴ به بعد اعتبارسنجی گواهی سرور پیش‌فرض روشن است؛
| روی MySQL ابری با گواهی self-signed (Railway و مشابه) دامپ با خطای
| «2026: self-signed certificate in certificate chain» شکست می‌خورد. در آن
| محیط‌ها این متغیر را با مقدار `--ssl-verify-server-cert=OFF` بگذارید
| (اتصال رمزنگاری‌شده می‌ماند، فقط تأیید گواهی خاموش می‌شود). خالی = هیچ
| گزینهٔ اضافه‌ای (رفتار پیش‌فرض و سازگار با MySQL/MariaDB محلی).
*/
$connectionOptions = array_values(array_filter(
    preg_split('/\s+/', trim((string) env('BACKUP_MYSQL_CONNECTION_OPTIONS', ''))) ?: [],
    static fn (string $option): bool => $option !== ''
));

return [

    // خاموش‌کردن موقت زمان‌بندی (اجرای دستی کامند همچنان کار می‌کند)
    'enabled' => (bool) env('BACKUP_ENABLED', true),

    'disk' => env('BACKUP_DISK') ?: 'local',

    // پیشوند مسیر داخل دیسک مقصد (بدون اسلش ابتدا/انتها)
    'path' => trim((string) (env('BACKUP_PATH') ?: 'backups'), '/'),

    /*
    | مسیرهایی که در آرشیو فایل‌ها گنجانده می‌شوند؛ نسبت به storage/app.
    | `public` همان جایی است که تصاویر محصول/بنر/دسته و فونت بنرها ذخیره
    | می‌شوند (config/media.php). پوشه‌های framework/logs عمداً نیستند:
    | بازسازی‌شدنی‌اند و فقط حجم بکاپ را بالا می‌برند.
    */
    'files_paths' => ['public'],

    'mysql' => [
        // مسیر یا نام باینری؛ روی سرور معمولاً همین نام کافی است.
        'dump_binary' => env('BACKUP_MYSQLDUMP') ?: 'mysqldump',
        // باینری کلاینت برای آزمون بازیابی (backup:verify)
        'client_binary' => env('BACKUP_MYSQL_CLIENT') ?: 'mysql',
        'timeout' => max(60, (int) env('BACKUP_DUMP_TIMEOUT', 1800)),
        // گزینه‌های مخصوص دامپ
        'extra_options' => [
            '--single-transaction',
            '--quick',
            '--routines',
            '--events',
            '--no-tablespaces',
        ],
        // گزینه‌های اتصال که هم به `mysqldump` و هم به `mysql` داده می‌شوند
        'connection_options' => $connectionOptions,
    ],

    // باینری استاندارد آرشیو (روی Ubuntu نصب است؛ ویندوز ۱۰+ هم tar دارد)
    'tar_binary' => env('BACKUP_TAR_BINARY') ?: 'tar',
    'tar_timeout' => max(60, (int) env('BACKUP_TAR_TIMEOUT', 1800)),

    // تعداد نسخهٔ نگه‌داری‌شده در دیسک مقصد (قدیمی‌ترها پاک می‌شوند)
    'retention' => [
        'database' => max(1, (int) env('BACKUP_KEEP_DB', 14)),
        'files' => max(1, (int) env('BACKUP_KEEP_FILES', 14)),
    ],

    // base64 از ۳۲ بایت تصادفی؛ خالی = کامند بکاپ اجرا نمی‌شود (رمزنگاری اجباری)
    'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),

    // پوشهٔ موقت ساخت آرشیو؛ روی همان دیسکی باشد که فضای آزاد دارد
    'work_path' => env('BACKUP_WORK_PATH') ?: storage_path('app/backups-work'),

    /*
    | آزمون بازیابی (`backup:verify`): بکاپ در یک پایگاه‌دادهٔ دورریز import و
    | با دادهٔ فعلی مقایسه می‌شود. `tables` همان جدول‌هایی هستند که تعداد
    | رکوردشان مقایسه می‌شود (سبک و معنادار؛ همهٔ ۷۰+ جدول لازم نیست).
    | `enabled` فقط زمان‌بندی ماهانه را روشن می‌کند؛ اجرای دستی همیشه ممکن است.
    */
    'verify' => [
        'enabled' => (bool) env('BACKUP_VERIFY_ENABLED', false),
        'tables' => ['orders', 'order_items', 'products', 'users', 'coupons'],
    ],

];
