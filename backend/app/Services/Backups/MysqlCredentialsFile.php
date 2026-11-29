<?php

namespace App\Services\Backups;

use RuntimeException;

/**
 * فایل موقت اطلاعات اتصال MySQL برای ابزارهای خط فرمان (`--defaults-extra-file`).
 *
 * چرا: رمز عبور نباید در خط فرمان بیاید (در `ps` و لاگ‌های سیستم دیده می‌شود).
 * فایل با مجوز ۰۶۰۰ ساخته می‌شود و **فراخوان** موظف است آن را در finally حذف کند.
 */
class MysqlCredentialsFile
{
    /**
     * @param  array<string, mixed>  $config  اتصال از config/database.php
     */
    public static function write(array $config): string
    {
        $path = tempnam(sys_get_temp_dir(), 'bsh-db-');

        if ($path === false) {
            throw new RuntimeException('ساخت فایل موقت اطلاعات دیتابیس ناموفق بود.');
        }

        $escape = static fn (mixed $value): string => str_replace(
            ['\\', '"'],
            ['\\\\', '\\"'],
            (string) $value
        );

        $lines = ['[client]', 'user="' . $escape($config['username'] ?? '') . '"'];

        $password = (string) ($config['password'] ?? '');

        if ($password !== '') {
            $lines[] = 'password="' . $escape($password) . '"';
        }

        if (! empty($config['unix_socket'])) {
            $lines[] = 'socket="' . $escape($config['unix_socket']) . '"';
        } else {
            $lines[] = 'host="' . $escape($config['host'] ?? '127.0.0.1') . '"';
            $lines[] = 'port=' . (int) ($config['port'] ?? 3306);
        }

        if (file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL) === false) {
            throw new RuntimeException('نوشتن فایل موقت اطلاعات دیتابیس ناموفق بود.');
        }

        @chmod($path, 0600);

        return $path;
    }
}
