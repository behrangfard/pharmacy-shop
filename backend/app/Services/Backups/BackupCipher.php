<?php

namespace App\Services\Backups;

use RuntimeException;

/**
 * رمزنگاری جریانی فایل بکاپ با AES-256-GCM.
 *
 * چرا جریانی: فایل دامپ/آرشیو می‌تواند از حافظهٔ PHP بزرگ‌تر باشد؛ پس
 * فایل تکه‌تکه (۱ مگابایت) خوانده، رمز و نوشته می‌شود. هر تکه nonce
 * مستقل دارد (پیشوند تصادفی ۸ بایت + شمارهٔ تکه ۴ بایت) و شمارهٔ تکه به
 * عنوان AAD در احراز اصالت می‌آید؛ بنابراین حذف، جابه‌جایی یا دست‌کاری
 * ترتیب تکه‌ها هنگام رمزگشایی تشخیص داده می‌شود.
 *
 * ساختار فایل:
 *   "BSHBAK1\n"         امضا (۸ بایت)
 *   پیشوند nonce       ۸ بایت تصادفی
 *   تکرار تا پایان: [۴ بایت طول متن اصلی][متن رمزشده][۱۶ بایت tag]
 */
class BackupCipher
{
    private const MAGIC = "BSHBAK1\n";

    private const NONCE_PREFIX_BYTES = 8;

    private const CHUNK_BYTES = 1048576;

    private const TAG_BYTES = 16;

    /**
     * ساخت کلید تازه (base64 از ۳۲ بایت) برای قراردادن در env.
     */
    public static function generateKey(): string
    {
        return base64_encode(random_bytes(32));
    }

    public function encryptFile(string $source, string $target, string $keyBase64): void
    {
        $key = self::decodeKey($keyBase64);

        $input = fopen($source, 'rb');
        $output = fopen($target, 'wb');

        if ($input === false || $output === false) {
            throw new RuntimeException('باز کردن فایل برای رمزنگاری بکاپ ناموفق بود.');
        }

        try {
            $prefix = random_bytes(self::NONCE_PREFIX_BYTES);
            fwrite($output, self::MAGIC . $prefix);

            $index = 0;

            while (! feof($input)) {
                $chunk = fread($input, self::CHUNK_BYTES);

                if ($chunk === false) {
                    throw new RuntimeException('خواندن فایل بکاپ برای رمزنگاری ناموفق بود.');
                }

                if ($chunk === '') {
                    break;
                }

                $tag = '';
                $cipher = openssl_encrypt(
                    $chunk,
                    'aes-256-gcm',
                    $key,
                    OPENSSL_RAW_DATA,
                    $prefix . pack('N', $index),
                    $tag,
                    pack('N', $index),
                    self::TAG_BYTES
                );

                if ($cipher === false || $tag === '') {
                    throw new RuntimeException('رمزنگاری بکاپ ناموفق بود.');
                }

                fwrite($output, pack('N', strlen($chunk)) . $cipher . $tag);

                $index++;
            }
        } finally {
            fclose($input);
            fclose($output);
        }
    }

    public function decryptFile(string $source, string $target, string $keyBase64): void
    {
        $key = self::decodeKey($keyBase64);

        $input = fopen($source, 'rb');
        $output = fopen($target, 'wb');

        if ($input === false || $output === false) {
            throw new RuntimeException('باز کردن فایل بکاپ برای رمزگشایی ناموفق بود.');
        }

        try {
            $magic = fread($input, strlen(self::MAGIC));

            if ($magic !== self::MAGIC) {
                throw new RuntimeException('این فایل بکاپ رمزنگاری‌شدهٔ این پروژه نیست.');
            }

            $prefix = fread($input, self::NONCE_PREFIX_BYTES);

            if ($prefix === false || strlen($prefix) !== self::NONCE_PREFIX_BYTES) {
                throw new RuntimeException('سرآیند فایل بکاپ ناقص است.');
            }

            $index = 0;

            while (true) {
                $lengthRaw = fread($input, 4);

                if ($lengthRaw === false || $lengthRaw === '') {
                    break;
                }

                if (strlen($lengthRaw) !== 4) {
                    throw new RuntimeException('فایل بکاپ ناقص است (طول تکه خوانده نشد).');
                }

                $length = unpack('N', $lengthRaw)[1];
                $cipher = $length > 0 ? fread($input, $length) : '';
                $tag = fread($input, self::TAG_BYTES);

                if ($cipher === false || $tag === false
                    || strlen($cipher) !== $length || strlen($tag) !== self::TAG_BYTES) {
                    throw new RuntimeException('فایل بکاپ ناقص است (تکهٔ شمارهٔ ' . $index . ').');
                }

                $plain = openssl_decrypt(
                    $cipher,
                    'aes-256-gcm',
                    $key,
                    OPENSSL_RAW_DATA,
                    $prefix . pack('N', $index),
                    $tag,
                    pack('N', $index)
                );

                if ($plain === false) {
                    throw new RuntimeException('رمزگشایی بکاپ ناموفق بود؛ کلید اشتباه است یا فایل تغییر کرده.');
                }

                fwrite($output, $plain);

                $index++;
            }
        } finally {
            fclose($input);
            fclose($output);
        }
    }

    private static function decodeKey(string $keyBase64): string
    {
        $key = base64_decode(trim($keyBase64), true);

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException(
                'BACKUP_ENCRYPTION_KEY معتبر نیست؛ با «php artisan backup:key» یک کلید تازه بسازید.'
            );
        }

        return $key;
    }
}
