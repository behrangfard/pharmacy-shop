<?php

namespace App\Console\Commands;

use App\Services\Backups\RestoreVerifier;
use App\Services\Support\AdminAlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * آزمون بازیابی واقعی بکاپ: نسخهٔ ذخیره‌شده (روی دیسک مقصد یا مسیر محلی) در
 * یک پایگاه‌دادهٔ دورریز import و با دادهٔ فعلی مقایسه می‌شود.
 *
 * مثال‌ها:
 *   php artisan backup:verify
 *   php artisan backup:verify --file=backups/db-20261129-144311.sql.gz.enc
 *   php artisan backup:verify --keep
 *
 * خروجی صفر یعنی «این بکاپ واقعاً بازیابی می‌شود»؛ هر شکستی هشدار تلگرام
 * (`config/alerts.php`) هم می‌فرستد تا آزمون ماهانه بی‌صدا خراب نشود.
 *
 * پیش‌نیاز MySQL: باینری `mysql` (BACKUP_MYSQL_CLIENT) و مجوز CREATE/DROP
 * DATABASE برای کاربر دیتابیس. روی SQLite فقط فایل باز‌شده مقایسه می‌شود.
 */
class VerifyBackup extends Command
{
    protected $signature = 'backup:verify
                            {--file= : نام فایل روی دیسک مقصد یا مسیر محلی}
                            {--keep : پایگاه‌دادهٔ دورریز بعد از بررسی حذف نشود}
                            {--database= : نام پایگاه‌دادهٔ دورریز (پیش‌فرض خودکار)}';

    protected $description = 'آزمون بازیابی بکاپ در پایگاه‌دادهٔ دورریز و مقایسه با داده‌های فعلی';

    public function handle(RestoreVerifier $verifier, AdminAlertService $alerts): int
    {
        try {
            $file = $this->resolveFile();
            $scratch = $this->option('database');

            $report = $verifier->verify(
                $file,
                (bool) $this->option('keep'),
                is_string($scratch) && trim($scratch) !== '' ? trim($scratch) : null
            );
        } catch (Throwable $exception) {
            $this->error('آزمون بازیابی ناموفق بود: ' . $exception->getMessage());

            $alerts->send(implode("\n", [
                '❗️ آزمون بازیابی بکاپ ناموفق (' . config('alerts.environment') . ')',
                'پیام: ' . Str::limit($exception->getMessage(), 500),
                'زمان: ' . now()->toDateTimeString() . ' UTC',
            ]), 'backup-verify-failure:' . $exception::class);

            return self::FAILURE;
        }

        $this->info(sprintf(
            'بکاپ: %s | %s | جدول‌های بازیابی‌شده: %d%s',
            $report['file'],
            $report['driver'],
            (int) $report['tables'],
            $report['manifest_checked'] ? ' | sha256 با manifest تأیید شد' : ''
        ));

        foreach ((array) $report['rows'] as $table => $counts) {
            $this->line(sprintf(' • %s: تولید %d / بازیابی‌شده %d', $table, $counts['source'], $counts['restored']));
        }

        if (! $report['ok']) {
            foreach ([
                'missing_tables' => 'جدول‌های غایب در بکاپ',
                'extra_tables' => 'جدول‌های اضافی در بکاپ',
                'mismatched_tables' => 'اختلاف تعداد رکورد',
            ] as $key => $label) {
                $list = (array) ($report[$key] ?? []);

                if ($list !== []) {
                    $this->line(' ' . $label . ': ' . implode('، ', $list));
                }
            }

            $this->error('بکاپ با داده‌های فعلی نمی‌خواند؛ این نسخه برای بازیابی قابل اتکا نیست.');

            $alerts->send(implode("\n", [
                '❗️ آزمون بازیابی بکاپ: ناسازگاری داده (' . config('alerts.environment') . ')',
                'فایل: ' . basename($report['file']),
                'جدول غایب: ' . (implode('، ', (array) $report['missing_tables']) ?: '—'),
                'اختلاف رکورد: ' . (implode('، ', (array) $report['mismatched_tables']) ?: '—'),
                'زمان: ' . now()->toDateTimeString() . ' UTC',
            ]), 'backup-verify-mismatch');

            return self::FAILURE;
        }

        if (! empty($report['scratch'])) {
            $this->line('پایگاه‌دادهٔ دورریز برای بررسی دستی نگه داشته شد: ' . $report['scratch']);
        }

        $this->info('آزمون بازیابی با موفقیت تمام شد.');

        return self::SUCCESS;
    }

    /**
     * اگر فایل داده نشده باشد، آخرین نسخهٔ دیتابیس روی دیسک مقصد انتخاب می‌شود.
     */
    private function resolveFile(): string
    {
        $file = (string) ($this->option('file') ?? '');

        if (trim($file) !== '') {
            return trim($file);
        }

        $disk = Storage::disk((string) config('backup.disk', 'local'));
        $directory = trim((string) config('backup.path', 'backups'), '/');

        $files = collect($disk->files($directory))
            ->filter(fn (string $path): bool => str_starts_with(basename($path), 'db-'))
            ->sort()
            ->values();

        if ($files->isEmpty()) {
            throw new RuntimeException(
                'هیچ بکاپ دیتابیسی روی دیسک «' . config('backup.disk') . '» پیدا نشد؛ اول backup:run را اجرا کنید.'
            );
        }

        return (string) $files->last();
    }
}
