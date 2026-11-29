<?php

namespace App\Services\Backups;

use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * آرشیو گرفتن از پوشهٔ فایل‌های آپلودی به‌صورت `.tar.gz`.
 *
 * از باینری استاندارد `tar` استفاده می‌شود چون `PharData` جدول فایل‌ها را در
 * حافظهٔ PHP نگه می‌دارد و روی پوشهٔ واقعی تصاویر (هزاران فایل) حافظه تمام
 * می‌شود. `tar` روی Ubuntu و ویندوز ۱۰+ موجود است و مسیرهای طولانی را هم
 * درست آرشیو می‌کند.
 */
class FileArchiver
{
    /**
     * @return string مسیر نهایی فایل `.tar.gz`
     */
    public function createTarGz(string $sourceDir, string $targetBase): string
    {
        if (! is_dir($sourceDir)) {
            throw new RuntimeException('مسیر آرشیو پیدا نشد: ' . $sourceDir);
        }

        $finalPath = $targetBase . '.tar.gz';
        @unlink($finalPath);

        $binary = (string) config('backup.tar_binary', 'tar');

        // آرشیو از پوشهٔ مادر ساخته می‌شود تا مسیرها نسبی و قابل بازیابی بمانند.
        $command = [
            $binary,
            '-czf',
            $finalPath,
            '-C',
            dirname($sourceDir),
            basename($sourceDir),
        ];

        try {
            $process = new Process($command);
            $process->setTimeout(max(60, (int) config('backup.tar_timeout', 1800)));
            $process->run();

            if (! $process->isSuccessful()) {
                @unlink($finalPath);

                throw new RuntimeException(
                    'ساخت آرشیو فایل‌ها ناموفق بود: '
                    . trim($process->getErrorOutput() ?: $process->getOutput())
                );
            }
        } catch (RuntimeException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            @unlink($finalPath);

            throw new RuntimeException(
                'اجرای tar ناموفق بود (نصب‌بودن آن و BACKUP_TAR_BINARY را بررسی کنید): '
                . $exception->getMessage(),
                0,
                $exception
            );
        }

        if (! is_file($finalPath) || (int) filesize($finalPath) === 0) {
            throw new RuntimeException('آرشیو فایل‌ها ساخته نشد: ' . $finalPath);
        }

        return $finalPath;
    }
}
