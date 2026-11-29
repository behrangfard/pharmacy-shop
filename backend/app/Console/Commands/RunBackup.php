<?php

namespace App\Console\Commands;

use App\Services\Backups\BackupService;
use App\Services\Support\AdminAlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * بکاپ خودکار «دیتابیس + فایل‌های آپلودی» با رمزنگاری و چرخش نسخه‌ها.
 *
 * در routes/console.php روزانه اجرا می‌شود. مثال‌های دستی:
 *   php artisan backup:run --dry-run
 *   php artisan backup:run --only=db
 *   php artisan backup:run --only=files --keep=3
 *
 * مقصد از `config/backup.php` می‌آید؛ پیش‌فرض `local`
 * (storage/app/private/backups) و برای باکت بیرونی، دیسک `s3`.
 */
class RunBackup extends Command
{
    protected $signature = 'backup:run
                            {--only=all : db | files | all}
                            {--keep= : سقف نگه‌داری نسخه‌ها در این اجرا (پیش‌فرض از config)}
                            {--no-upload : ساخت بکاپ بدون آپلود به مقصد}
                            {--no-encrypt : بدون رمزنگاری (فقط آزمون محلی؛ پیش‌فرض همیشه رمزنگاری است)}
                            {--dry-run : نمایش فایل‌هایی که ساخته می‌شوند، بدون ساخت}';

    protected $description = 'ساخت و آپلود بکاپ رمزنگاری‌شدهٔ دیتابیس و فایل‌های فروشگاه';

    public function handle(BackupService $service, AdminAlertService $alerts): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $keep = $this->option('keep');

        try {
            $result = $service->run([
                'only' => (string) $this->option('only'),
                'upload' => ! $this->option('no-upload'),
                'encrypt' => $this->option('no-encrypt') ? false : null,
                'keep' => $keep !== null && $keep !== '' ? (int) $keep : null,
                'dry_run' => $dryRun,
            ]);
        } catch (Throwable $exception) {
            Log::error('بکاپ خودکار ناموفق بود: ' . $exception->getMessage(), ['exception' => $exception]);

            $this->error('بکاپ ناموفق بود: ' . $exception->getMessage());

            if (! $dryRun) {
                $alerts->send(implode("\n", [
                    '❗️ بکاپ ناموفق (' . config('alerts.environment') . ')',
                    'پیام: ' . mb_substr($exception->getMessage(), 0, 500),
                    'زمان: ' . now()->toDateTimeString() . ' UTC',
                ]), 'backup-failure:' . $exception::class);
            }

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%s دیسک «%s» / مسیر «%s»',
            $dryRun ? 'برنامهٔ بکاپ روی' : 'بکاپ روی',
            $result['disk'],
            $result['directory']
        ));

        foreach ($result['items'] as $item) {
            if (isset($item['planned'])) {
                $this->line(' • ' . $item['planned']);

                continue;
            }

            $this->line(sprintf(
                ' • %s → %s | %s | %s',
                (string) ($item['file'] ?? '—'),
                (string) ($item['remote'] ?? '—'),
                $this->humanBytes((int) ($item['bytes'] ?? 0)),
                ($item['encrypted'] ?? false) ? 'رمزنگاری‌شده' : 'بدون رمز'
            ));

            if (! empty($item['local'])) {
                $this->line('   مسیر محلی (آپلود نشد): ' . $item['local']);
            }
        }

        if (! $dryRun && (bool) $this->option('no-encrypt')) {
            $this->warn('این بکاپ رمزنگاری نشده است (--no-encrypt)؛ فقط برای آزمون محلی مناسب است.');
        }

        if ($result['pruned'] !== []) {
            $this->line($dryRun ? 'نسخه‌هایی که حذف خواهند شد:' : 'نسخه‌های قدیمی حذف شد:');

            foreach ($result['pruned'] as $path) {
                $this->line(' • ' . $path);
            }
        }

        $this->info($dryRun ? 'اجرای آزمایشی تمام شد؛ هیچ فایلی ساخته نشد.' : 'بکاپ با موفقیت تمام شد.');

        return self::SUCCESS;
    }

    private function humanBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
