<?php

namespace App\Console\Commands;

use App\Services\Support\AdminAlertService;
use Illuminate\Console\Command;

/**
 * بررسی تنظیمات امنیتی محیط (پیش از استقرار، و ماهانه در Cron).
 *
 * چک‌لیست دستی «APP_DEBUG=false و کوکی امن و CORS دقیق» در روز حادثه فراموش
 * می‌شود؛ این کامند همان موارد را با خروجی ماشین‌خوان می‌سنجد. هیچ مقدار
 * محرمانه‌ای چاپ نمی‌شود (فقط «تنظیم‌شده/خالی» و طول).
 *
 *   php artisan security:check
 *   php artisan security:check --strict     (هشدارها هم شکست حساب شوند)
 *   php artisan security:check --json       (برای CI/Pre-Deploy)
 *
 * خروجی 1 = دست‌کم یک خطای امنیتی؛ در production هشدار تلگرام هم می‌رود.
 */
class SecurityCheck extends Command
{
    protected $signature = 'security:check
                            {--strict : هشدارها هم باعث خروجی ناموفق شوند}
                            {--json : خروجی JSON برای CI}';

    protected $description = 'بررسی تنظیمات امنیتی محیط (debug، کوکی نشست، CORS، بکاپ، هشدار، پرداخت)';

    /**
     * @var array<int, array{name: string, status: string, value: string, hint: string}>
     */
    private array $rows = [];

    public function handle(AdminAlertService $alerts): int
    {
        $production = app()->isProduction();

        $this->applicationChecks($production);
        $this->sessionChecks($production);
        $this->corsChecks($production);
        $this->accountChecks($production);
        $this->backupChecks($production);
        $this->alertChecks($production);
        $this->paymentChecks($production);

        $fails = $this->count('fail');
        $warns = $this->count('warn');
        $ok = $this->count('ok');

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'environment' => (string) config('app.env'),
                'summary' => ['ok' => $ok, 'warn' => $warns, 'fail' => $fails],
                'checks' => $this->rows,
            ], JSON_UNESCAPED_UNICODE));

            return $this->exitCode($fails, $warns);
        }

        $this->table(
            ['بررسی', 'وضعیت', 'مقدار', 'راهنما'],
            array_map(static fn (array $row): array => [
                $row['name'],
                match ($row['status']) {
                    'fail' => '✖ خطا',
                    'warn' => '! هشدار',
                    default => '✔ سالم',
                },
                $row['value'],
                $row['hint'],
            ], $this->rows)
        );

        $this->line(sprintf('خلاصه: %d سالم، %d هشدار، %d خطا', $ok, $warns, $fails));

        if ($fails > 0) {
            $this->error('تنظیمات امنیتی ناقص است؛ پیش از استقرار عمومی موارد بالا را اصلاح کنید.');

            if ($production) {
                $alerts->send($this->alertBody(), 'security-check');
            }
        } elseif ($warns > 0) {
            $this->warn('هشدارها اختیاری‌اند ولی برای production واقعی توصیه می‌شود رفع شوند.');
        } else {
            $this->info('بررسی امنیتی بدون ایراد تمام شد.');
        }

        return $this->exitCode($fails, $warns);
    }

    private function applicationChecks(bool $production): void
    {
        $this->row('APP_ENV', 'ok', (string) config('app.env'));

        $debug = (bool) config('app.debug');

        $this->row(
            'APP_DEBUG',
            $debug ? ($production ? 'fail' : 'warn') : 'ok',
            $debug ? 'true' : 'false',
            $debug && $production
                ? 'صفحهٔ خطا در production متغیرهای env و مسیرها را نشان می‌دهد؛ false کنید.'
                : ($debug ? 'در توسعه طبیعی است.' : '')
        );

        $this->row(
            'APP_KEY',
            (string) config('app.key') === '' ? 'fail' : 'ok',
            self::presence((string) config('app.key')),
            'بدون APP_KEY رمزنگاری داده و کوکی کار نمی‌کند.'
        );

        $url = (string) config('app.url');
        $https = str_starts_with($url, 'https://');

        $this->row(
            'APP_URL (https)',
            $https ? 'ok' : ($production ? 'warn' : 'ok'),
            $url === '' ? '(خالی)' : $url,
            $https ? '' : 'آدرس‌های مطلق و لینک بازیابی رمز باید https باشند.'
        );
    }

    private function sessionChecks(bool $production): void
    {
        $driver = (string) config('session.driver');

        $this->row(
            'SESSION_DRIVER',
            $production && $driver === 'array' ? 'fail' : 'ok',
            $driver,
            $driver === 'array' ? 'درایور array نشست را ذخیره نمی‌کند.' : ''
        );

        $secure = (bool) config('session.secure');

        $this->row(
            'SESSION_SECURE_COOKIE',
            $secure ? 'ok' : ($production ? 'warn' : 'ok'),
            $secure ? 'true' : 'false',
            $secure ? '' : 'روی https باید true باشد تا کوکی نشست روی http ارسال نشود.'
        );

        $httpOnly = (bool) config('session.http_only');

        $this->row(
            'SESSION_HTTP_ONLY',
            $httpOnly ? 'ok' : 'fail',
            $httpOnly ? 'true' : 'false',
            $httpOnly ? '' : 'کوکی نشست باید از دسترس جاوااسکریپت بیرون باشد.'
        );

        $sameSite = (string) config('session.same_site');

        $this->row(
            'SESSION_SAME_SITE',
            in_array($sameSite, ['lax', 'strict'], true) ? 'ok' : 'fail',
            $sameSite,
            'مقدار none (به‌ویژه بدون secure) خطر CSRF را بالا می‌برد.'
        );

        $encrypt = (bool) config('session.encrypt');

        $this->row(
            'SESSION_ENCRYPT',
            $encrypt ? 'ok' : ($production ? 'warn' : 'ok'),
            $encrypt ? 'true' : 'false',
            $encrypt ? '' : 'رمزنگاری محتوای نشست یک لایهٔ دفاعی اضافه است.'
        );

        $expiration = (int) config('sanctum.expiration');

        $this->row(
            'SANCTUM_EXPIRATION',
            $expiration > 0 ? 'ok' : 'fail',
            $expiration > 0 ? $expiration . ' دقیقه' : 'بدون انقضا',
            $expiration > 0 ? '' : 'توکن بدون انقضا در صورت لو رفتن همیشه معتبر می‌ماند.'
        );
    }

    private function corsChecks(bool $production): void
    {
        $origins = array_values(array_map('strval', (array) config('cors.allowed_origins', [])));
        $wildcard = in_array('*', $origins, true);
        $localOnly = array_filter(
            $origins,
            static fn (string $origin): bool => str_contains($origin, 'localhost')
                || str_contains($origin, '127.0.0.1')
        );

        $status = 'ok';
        $hint = '';

        if ($wildcard) {
            $status = 'fail';
            $hint = 'با * هر سایتی می‌تواند API را صدا بزند؛ دامنهٔ فرانت را دقیق بگذارید.';
        } elseif ($origins === []) {
            $status = $production ? 'fail' : 'warn';
            $hint = 'CORS_ALLOWED_ORIGINS را تنظیم کنید.';
        } elseif ($production && count($localOnly) === count($origins)) {
            $status = 'fail';
            $hint = 'در production دامنهٔ واقعی فرانت را بگذارید، نه localhost.';
        }

        $this->row(
            'CORS_ALLOWED_ORIGINS',
            $status,
            $origins === [] ? '(خالی)' : implode(', ', $origins),
            $hint
        );

        if (config('cors.supports_credentials')) {
            $this->row(
                'CORS supports_credentials',
                'warn',
                'true',
                'این پروژه با توکن Bearer کار می‌کند؛ نیازی به کوکی CORS نیست.'
            );
        }
    }

    private function accountChecks(bool $production): void
    {
        $password = (string) config('admin.password');

        $this->row(
            'ADMIN_PASSWORD',
            $password === '' ? 'ok' : ($production ? 'warn' : 'ok'),
            self::presence($password),
            $password === '' ? '' : 'بعد از ساخت مدیر از env حذفش کنید تا سیدر رمز را بازنویسی نکند.'
        );

        $email = (string) config('admin.email');

        $this->row(
            'ADMIN_EMAIL',
            $production && str_ends_with($email, '.local') ? 'warn' : 'ok',
            $email,
            'در production ایمیل واقعی مدیر را بگذارید.'
        );
    }

    private function backupChecks(bool $production): void
    {
        $key = trim((string) config('backup.encryption_key'));

        $this->row(
            'BACKUP_ENCRYPTION_KEY',
            $key === '' ? ($production ? 'fail' : 'warn') : 'ok',
            self::presence($key),
            $key === '' ? 'بکاپ بدون رمز روی باکت در صورت نفوذ لو می‌رود؛ با backup:key بسازید.' : ''
        );

        $diskName = (string) config('backup.disk');
        $diskEnabled = (bool) config('backup.enabled');

        $this->row(
            'BACKUP_DISK',
            $diskName === 'local' && $production ? 'warn' : 'ok',
            $diskName,
            $diskName === 'local' ? 'بکاپ روی همان سرور است؛ دیسک بیرونی (s3) تنظیم کنید.' : ''
        );

        $this->row(
            'BACKUP_ENABLED',
            $diskEnabled ? 'ok' : ($production ? 'warn' : 'ok'),
            $diskEnabled ? 'true' : 'false',
            $diskEnabled ? '' : 'زمان‌بندی بکاپ خاموش است.'
        );

        if ((string) config("filesystems.disks.{$diskName}.driver") !== 's3') {
            return;
        }

        $installed = class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class);

        $this->row(
            'درایور S3',
            $installed ? 'ok' : 'fail',
            $installed ? 'نصب است' : 'نصب نیست',
            $installed ? '' : 'composer require league/flysystem-aws-s3-v3'
        );

        if (! $installed) {
            return;
        }

        $missing = [];

        foreach ([
            'key' => 'AWS_ACCESS_KEY_ID',
            'secret' => 'AWS_SECRET_ACCESS_KEY',
            'bucket' => 'AWS_BUCKET',
        ] as $field => $env) {
            if (trim((string) config("filesystems.disks.{$diskName}.{$field}")) === '') {
                $missing[] = $env;
            }
        }

        $this->row(
            'اعتبارنامهٔ باکت',
            $missing === [] ? 'ok' : 'fail',
            $missing === [] ? 'کامل' : implode(', ', $missing),
            $missing === [] ? '' : 'متغیرهای AWS ناقص است.'
        );
    }

    private function alertChecks(bool $production): void
    {
        $enabled = (bool) config('alerts.enabled');
        $channel = (string) config('alerts.channel');
        $token = trim((string) config("messaging.channels.{$channel}.bot_token"));
        $chatId = trim((string) config("messaging.channels.{$channel}.chat_id"));
        $channelEnabled = (bool) config("messaging.channels.{$channel}.enabled");
        $usable = $channelEnabled && $token !== '' && $chatId !== '';

        $this->row(
            'ALERTS_ENABLED',
            $enabled ? 'ok' : ($production ? 'warn' : 'ok'),
            $enabled ? 'true' : 'false',
            $enabled ? '' : 'بدون هشدار، خطای سرور و شکست بکاپ بی‌صدا می‌ماند.'
        );

        $this->row(
            'کانال هشدار (' . $channel . ')',
            $usable ? 'ok' : ($production && $enabled ? 'warn' : 'ok'),
            $usable ? 'قابل استفاده' : 'ناقص',
            $usable ? '' : 'TELEGRAM_ENABLED/TOKEN/CHAT_ID را کامل کنید.'
        );
    }

    private function paymentChecks(bool $production): void
    {
        $mode = (string) config('payment.mode');

        $this->row(
            'PAYMENT_MODE',
            'ok',
            $mode,
            $mode === 'disabled' ? 'تا اتصال درگاه واقعی فقط «پرداخت در محل» فعال است.' : ''
        );

        $codMax = (int) config('payment.cod_max_total');

        $this->row(
            'سقف پرداخت در محل',
            $production && $codMax <= 0 ? 'warn' : 'ok',
            $codMax > 0 ? number_format($codMax) : 'بدون سقف',
            $production && $codMax <= 0
                ? 'سفارش جعلی با مبلغ بالا روی COD ممکن است؛ COD_MAX_TOTAL بگذارید.'
                : ''
        );
    }

    private function row(string $name, string $status, string $value, string $hint = ''): void
    {
        $this->rows[] = ['name' => $name, 'status' => $status, 'value' => $value, 'hint' => $hint];
    }

    private function count(string $status): int
    {
        return count(array_filter(
            $this->rows,
            static fn (array $row): bool => $row['status'] === $status
        ));
    }

    private function exitCode(int $fails, int $warns): int
    {
        if ($fails > 0) {
            return self::FAILURE;
        }

        return $this->option('strict') && $warns > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function alertBody(): string
    {
        $lines = ['🔒 بررسی امنیتی production ایراد دارد (' . config('app.env') . ')'];

        foreach ($this->rows as $row) {
            if ($row['status'] === 'fail') {
                $lines[] = '✖ ' . $row['name'] . ': ' . $row['value'];
            }
        }

        $lines[] = 'زمان: ' . now()->toDateTimeString() . ' UTC';

        return implode("\n", $lines);
    }

    /**
     * مقدار محرمانه هرگز چاپ نمی‌شود؛ فقط وجود/نبود آن.
     */
    private static function presence(string $value): string
    {
        return trim($value) === '' ? '(خالی)' : '(تنظیم‌شده)';
    }
}
