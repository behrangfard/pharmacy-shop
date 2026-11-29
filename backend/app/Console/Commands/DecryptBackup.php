<?php

namespace App\Console\Commands;

use App\Services\Backups\BackupCipher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * رمزگشایی یک فایل بکاپ رمزنگاری‌شده (`.enc`) برای بازیابی.
 *
 * فایل می‌تواند روی دیسک مقصد باشد (نام مثل `backups/db-....sql.gz.enc`) یا
 * مسیر محلی. مراحل بازیابی کامل در DEPLOY.md آمده است:
 *   php artisan backup:decrypt backups/db-....sql.gz.enc --output=storage/app/restore/db.sql.gz
 *   gunzip -c storage/app/restore/db.sql.gz | mysql -u USER -p DBNAME
 */
class DecryptBackup extends Command
{
    protected $signature = 'backup:decrypt
                            {file : نام فایل روی دیسک مقصد یا مسیر محلی فایل .enc}
                            {--output= : مسیر فایل خروجی (پیش‌فرض: storage/app/restore/<name>)}';

    protected $description = 'رمزگشایی فایل بکاپ برای بازیابی روی همین یا سرور دیگر';

    public function handle(BackupCipher $cipher): int
    {
        $key = trim((string) config('backup.encryption_key'));

        if ($key === '') {
            $this->error('BACKUP_ENCRYPTION_KEY تنظیم نشده است؛ بدون کلید، بکاپ رمزگذاری‌شده قابل بازیابی نیست.');

            return self::FAILURE;
        }

        $file = (string) $this->argument('file');
        $temp = null;

        try {
            if (! is_file($file)) {
                $disk = Storage::disk((string) config('backup.disk', 'local'));
                $relative = ltrim($file, '/');

                if (! $disk->exists($relative)) {
                    $this->error('فایل بکاپ پیدا نشد: ' . $file);

                    return self::FAILURE;
                }

                $temp = tempnam(sys_get_temp_dir(), 'bsh-decrypt-');
                $source = $disk->readStream($relative);

                if ($temp === false || $source === null) {
                    throw new RuntimeException('دریافت فایل بکاپ از مقصد ناموفق بود.');
                }

                $target = fopen($temp, 'wb');

                if ($target === false) {
                    throw new RuntimeException('ساخت فایل موقت رمزگشایی ناموفق بود.');
                }

                stream_copy_to_stream($source, $target);
                fclose($target);

                if (is_resource($source)) {
                    fclose($source);
                }

                $file = $temp;
            }

            $output = (string) ($this->option('output')
                ?: storage_path('app/restore/' . preg_replace('/\.enc$/', '', basename($file))));
            $directory = dirname($output);

            if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new RuntimeException('ساخت پوشهٔ خروجی ناموفق بود: ' . $directory);
            }

            $cipher->decryptFile($file, $output, $key);

            $size = (int) (filesize($output) ?: 0);

            $this->info(sprintf('فایل رمزگشایی شد: %s (%s مگابایت)', $output, number_format($size / 1048576, 2)));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            if ($temp !== null) {
                @unlink($temp);
            }
        }
    }
}
