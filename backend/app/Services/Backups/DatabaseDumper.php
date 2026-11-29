<?php

namespace App\Services\Backups;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * گرفتن دامپ سازگار با هر هاست از پایگاه‌داده.
 *
 * MySQL/MariaDB با `mysqldump` گرفته می‌شود و SQLite با کپی فایل؛ خروجی هر
 * دو، فایل SQL استاندارد است که با `mysql`/کپی روی سرور جدید بازیابی
 * می‌شود. رمز عبور هرگز در خط فرمان (قابل دیدن در `ps`) نمی‌آید؛ در یک فایل
 * موقت `--defaults-extra-file` با مجوز ۰۶۰۰ نوشته و بلافاصله پاک می‌شود.
 */
class DatabaseDumper
{
    /**
     * @return array{driver: string, bytes: int}
     */
    public function dumpTo(string $targetPath): array
    {
        $connection = (string) config('database.default');
        $config = (array) config("database.connections.{$connection}", []);
        $driver = (string) ($config['driver'] ?? '');

        return match ($driver) {
            'sqlite' => $this->dumpSqlite($config, $targetPath),
            'mysql', 'mariadb' => $this->dumpMysql($config, $targetPath),
            default => throw new RuntimeException(
                "درایور پایگاه‌دادهٔ «{$driver}» برای بکاپ خودکار پشتیبانی نمی‌شود."
            ),
        };
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{driver: string, bytes: int}
     */
    private function dumpSqlite(array $config, string $targetPath): array
    {
        $database = (string) ($config['database'] ?? '');

        if ($database === '' || $database === ':memory:') {
            throw new RuntimeException(
                'پایگاه‌دادهٔ SQLite در حافظه قابل بکاپ‌گیری نیست؛ DB_DATABASE را به مسیر یک فایل تغییر دهید.'
            );
        }

        if (! is_file($database)) {
            throw new RuntimeException('فایل پایگاه‌دادهٔ SQLite پیدا نشد: ' . $database);
        }

        if (! copy($database, $targetPath)) {
            throw new RuntimeException('کپی فایل پایگاه‌دادهٔ SQLite ناموفق بود.');
        }

        return ['driver' => 'sqlite', 'bytes' => (int) (filesize($targetPath) ?: 0)];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{driver: string, bytes: int}
     */
    private function dumpMysql(array $config, string $targetPath): array
    {
        $binary = (string) config('backup.mysql.dump_binary', 'mysqldump');
        $credentials = MysqlCredentialsFile::write($config);

        $command = [$binary, '--defaults-extra-file=' . $credentials];

        foreach ((array) config('backup.mysql.connection_options', []) as $option) {
            $command[] = (string) $option;
        }

        foreach ((array) config('backup.mysql.extra_options', []) as $option) {
            $command[] = (string) $option;
        }

        $command[] = '--result-file=' . $targetPath;
        $command[] = (string) ($config['database'] ?? '');

        try {
            $process = new Process($command);
            $process->setTimeout(max(60, (int) config('backup.mysql.timeout', 1800)));
            $process->run();

            if (! $process->isSuccessful()) {
                @unlink($targetPath);

                throw new RuntimeException(
                    'گرفتن دامپ دیتابیس ناموفق بود: ' . trim($process->getErrorOutput() ?: $process->getOutput())
                );
            }
        } catch (RuntimeException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            @unlink($targetPath);

            throw new RuntimeException(
                'اجرای mysqldump ناموفق بود (نصب‌بودن آن و BACKUP_MYSQLDUMP را بررسی کنید): '
                . $exception->getMessage(),
                0,
                $exception
            );
        } finally {
            @unlink($credentials);
        }

        if (! is_file($targetPath) || (int) filesize($targetPath) === 0) {
            throw new RuntimeException('فایل دامپ خالی یا ساخته‌نشده است.');
        }

        return ['driver' => 'mysql', 'bytes' => (int) filesize($targetPath)];
    }

}
