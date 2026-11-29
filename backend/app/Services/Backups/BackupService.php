<?php

namespace App\Services\Backups;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * ساخت، رمزنگاری، آپلود و چرخش (prune) بکاپ‌های فروشگاه.
 *
 * خروجی هر اجرا:
 *   db-YYYYmmdd-HHMMSS.sql.gz[.enc]
 *   files-public-YYYYmmdd-HHMMSS.tar.gz[.enc]
 *   manifest-YYYYmmdd-HHMMSS.json   (فهرست نسخه‌ها + sha256)
 *
 * نام‌گذاری زمان‌محور است تا مرتب‌سازی و چرخش نسخه‌ها ساده و قابل اتکا باشد.
 * چرخش فقط پس از آپلود موفق نسخهٔ تازه انجام می‌شود.
 */
class BackupService
{
    public function __construct(
        private readonly DatabaseDumper $dumper,
        private readonly FileArchiver $archiver,
        private readonly BackupCipher $cipher,
    ) {}

    /**
     * فایل‌هایی که در پاک‌سازی پوشهٔ موقت نباید حذف شوند (شکست آپلود یا --no-upload).
     *
     * @var array<int, string>
     */
    private array $preserved = [];

    /**
     * @param  array{only?: string, upload?: bool, encrypt?: bool|null, keep?: int|null, dry_run?: bool}  $options
     * @return array{items: array<int, array<string, mixed>>, pruned: array<int, string>, directory: string, disk: string, dry_run: bool}
     */
    public function run(array $options = []): array
    {
        $only = (string) ($options['only'] ?? 'all');

        if (! in_array($only, ['all', 'db', 'files'], true)) {
            throw new RuntimeException('مقدار --only باید db، files یا all باشد.');
        }

        $upload = (bool) ($options['upload'] ?? true);
        $dryRun = (bool) ($options['dry_run'] ?? false);

        // اول مقصد سنجیده می‌شود تا خطای پیکربندی پیش از یک دامپ سنگین دیده شود.
        $diskName = (string) config('backup.disk', 'local');
        $this->ensureDiskAvailable($diskName);
        $this->assertDiskConfigured($diskName);

        $key = trim((string) config('backup.encryption_key'));

        // پیش‌فرض همیشه رمزنگاری است: بدون کلید، نسخهٔ خام داده روی مقصد نمی‌نشیند.
        $encrypt = array_key_exists('encrypt', $options) && $options['encrypt'] !== null
            ? (bool) $options['encrypt']
            : true;

        if ($encrypt && $key === '') {
            throw new RuntimeException(
                'بدون BACKUP_ENCRYPTION_KEY بکاپ ساخته نمی‌شود؛ نسخهٔ خام داده روی دیسک مقصد می‌ماند. '
                . 'با «php artisan backup:key» کلید بسازید و در env بگذارید '
                . '(فقط برای آزمون محلی می‌توانید --no-encrypt بدهید).'
            );
        }

        $directory = trim((string) config('backup.path', 'backups'), '/');
        $directory = $directory === '' ? 'backups' : $directory;

        $disk = Storage::disk($diskName);
        $stamp = now()->format('Ymd-His');

        $items = [];
        $planned = [];
        $work = null;

        $this->preserved = [];

        if (! $dryRun) {
            $work = $this->prepareWorkDirectory((string) config('backup.work_path'));
        }

        try {
            if (in_array($only, ['all', 'db'], true)) {
                if ($dryRun) {
                    $planned[] = $directory . '/db-' . $stamp . '.sql.gz' . ($encrypt ? '.enc' : '');
                } else {
                    $items[] = $this->backupDatabase($disk, $directory, $stamp, (string) $work, $encrypt, $upload);
                }
            }

            if (in_array($only, ['all', 'files'], true)) {
                foreach ($this->filesPaths() as $relative) {
                    if ($dryRun) {
                        $planned[] = $directory . '/files-' . $this->label($relative) . '-' . $stamp
                            . '.tar.gz' . ($encrypt ? '.enc' : '');

                        continue;
                    }

                    $items[] = $this->backupFiles($disk, $directory, $stamp, (string) $work, $relative, $encrypt, $upload);
                }
            }

            if (! $dryRun) {
                $items[] = $this->writeManifest($disk, $directory, $stamp, $items, $upload, $encrypt);
            }

            // چرخش فقط بعد از آپلود موفق معنا دارد؛ با --no-upload نسخه‌های مقصد لمس نمی‌شوند.
            $pruned = $upload ? $this->prune($disk, $directory, $options['keep'] ?? null, $dryRun) : [];
        } finally {
            if ($work !== null) {
                $this->cleanup($work, $this->preserved);
            }
        }

        return [
            'items' => $dryRun ? array_map(fn (string $path): array => ['planned' => $path], $planned) : $items,
            'pruned' => $pruned,
            'directory' => $directory,
            'disk' => $diskName,
            'dry_run' => $dryRun,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function backupDatabase(
        Filesystem $disk,
        string $directory,
        string $stamp,
        string $work,
        bool $encrypt,
        bool $upload
    ): array {
        $sql = $work . DIRECTORY_SEPARATOR . 'db-' . $stamp . '.sql';

        $meta = $this->dumper->dumpTo($sql);
        $path = $this->gzip($sql);
        $path = $this->maybeEncrypt($path, $encrypt);

        return $this->finishItem($disk, $directory, $path, 'db', $upload, [
            'driver' => $meta['driver'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function backupFiles(
        Filesystem $disk,
        string $directory,
        string $stamp,
        string $work,
        string $relative,
        bool $encrypt,
        bool $upload
    ): array {
        $source = storage_path('app/' . trim($relative, '/'));

        if (! is_dir($source)) {
            throw new RuntimeException('پوشهٔ فایل‌های آپلودی پیدا نشد: ' . $source);
        }

        $base = $work . DIRECTORY_SEPARATOR . 'files-' . $this->label($relative) . '-' . $stamp;
        $path = $this->archiver->createTarGz($source, $base);
        $path = $this->maybeEncrypt($path, $encrypt);

        return $this->finishItem($disk, $directory, $path, 'files', $upload, [
            'source' => trim($relative, '/'),
        ]);
    }

    /**
     * محاسبهٔ اثر انگشت، آپلود به مقصد و حذف نسخهٔ موقت.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function finishItem(
        Filesystem $disk,
        string $directory,
        string $path,
        string $type,
        bool $upload,
        array $extra = []
    ): array {
        $size = (int) (filesize($path) ?: 0);
        $hash = (string) hash_file('sha256', $path);
        $remote = $directory . '/' . basename($path);

        if ($upload) {
            $this->uploadOrFail($disk, $directory, $remote, $path);
        }

        $item = array_merge([
            'type' => $type,
            'file' => basename($path),
            'remote' => $upload ? $remote : null,
            'local' => $upload ? null : $path,
            'bytes' => $size,
            'sha256' => $hash,
            'encrypted' => str_ends_with($path, '.enc'),
        ], $extra);

        if ($upload) {
            // نسخهٔ موقت (و نسخهٔ رمزنگاری‌نشده) روی دیسک سرور نمی‌ماند.
            @unlink($path);
        } else {
            // با --no-upload تنها خروجی همین فایل است؛ پاک نمی‌شود.
            $this->preserved[] = $path;
        }

        return $item;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function writeManifest(
        Filesystem $disk,
        string $directory,
        string $stamp,
        array $items,
        bool $upload,
        bool $encrypted
    ): array {
        $manifest = [
            'format' => 'behrang-shop-backup/v1',
            'created_at' => now()->toIso8601String(),
            'environment' => (string) config('app.env'),
            'encrypted' => $encrypted,
            'items' => $items,
            'restore_hint' => 'php artisan backup:decrypt <file> --output=<file>، سپس gunzip و mysql < dump.sql',
        ];

        $json = (string) json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'manifest-' . $stamp . '.json';
        file_put_contents($path, $json);

        return $this->finishItem($disk, $directory, $path, 'manifest', $upload, [
            'bytes' => strlen($json),
        ]);
    }

    /**
     * حذف نسخه‌های قدیمی‌تر از سقف نگه‌داری.
     *
     * @return array<int, string>
     */
    private function prune(Filesystem $disk, string $directory, ?int $keepOverride, bool $dryRun): array
    {
        $limits = [
            'db' => $keepOverride !== null ? max(1, $keepOverride) : max(1, (int) config('backup.retention.database', 14)),
            'files' => $keepOverride !== null ? max(1, $keepOverride) : max(1, (int) config('backup.retention.files', 14)),
        ];

        try {
            $files = collect($disk->files($directory))
                ->sort()
                ->reverse()
                ->values();
        } catch (Throwable) {
            // اگر مقصد خواندنی نیست، بکاپِ تازه نباید به‌خاطر چرخش شکست بخورد.
            return [];
        }

        $deleted = [];

        foreach ($limits as $prefix => $limit) {
            $candidates = $files
                ->filter(fn (string $path): bool => str_starts_with(basename($path), $prefix . '-'))
                ->values();

            foreach ($candidates->slice($limit) as $old) {
                if ($dryRun) {
                    $deleted[] = $old;

                    continue;
                }

                try {
                    if ($disk->delete($old)) {
                        $deleted[] = $old;
                    }
                } catch (Throwable) {
                    // پاک‌نشدن نسخهٔ قدیمی نباید نتیجهٔ بکاپ را خراب کند.
                }
            }
        }

        return $deleted;
    }

    /**
     * @return array<int, string>
     */
    private function filesPaths(): array
    {
        $paths = array_filter(array_map(
            static fn (mixed $path): string => trim((string) $path, '/'),
            (array) config('backup.files_paths', ['public'])
        ));

        if ($paths === []) {
            throw new RuntimeException('هیچ مسیری در config/backup.php (files_paths) تعریف نشده است.');
        }

        return array_values($paths);
    }

    private function label(string $relative): string
    {
        $label = preg_replace('/[^a-z0-9]+/i', '-', trim($relative, '/'));

        return $label === null || $label === '' ? 'files' : strtolower($label);
    }

    private function maybeEncrypt(string $path, bool $encrypt): string
    {
        if (! $encrypt) {
            return $path;
        }

        $target = $path . '.enc';

        $this->cipher->encryptFile($path, $target, (string) config('backup.encryption_key'));

        // متن خام (دامپ/آرشیو بدون رمز) روی دیسک سرور نمی‌ماند.
        @unlink($path);

        return $target;
    }

    private function gzip(string $path): string
    {
        $target = $path . '.gz';
        $input = fopen($path, 'rb');
        $output = gzopen($target, 'wb9');

        if ($input === false || $output === false) {
            throw new RuntimeException('فشرده‌سازی دامپ دیتابیس ناموفق بود.');
        }

        try {
            while (! feof($input)) {
                $chunk = fread($input, 1048576);

                if ($chunk === false) {
                    throw new RuntimeException('خواندن دامپ برای فشرده‌سازی ناموفق بود.');
                }

                if ($chunk === '') {
                    break;
                }

                gzwrite($output, $chunk);
            }
        } finally {
            fclose($input);
            gzclose($output);
        }

        @unlink($path);

        return $target;
    }

    /**
     * اگر مقصد باکت (s3) انتخاب شده ولی درایور آن نصب نیست، پیام روشن بده؛
     * خطای مبهم «Class not found» تجربهٔ بدی در شب بکاپ است.
     */
    private function ensureDiskAvailable(string $diskName): void
    {
        $driver = (string) config("filesystems.disks.{$diskName}.driver", '');

        if ($driver !== 's3' || class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)) {
            return;
        }

        throw new RuntimeException(
            'دیسک «' . $diskName . '» درایور s3 دارد ولی پکیج‌های آن نصب نیست؛ داخل پوشهٔ backend اجرا کنید: '
            . 'composer require league/flysystem-aws-s3-v3'
        );
    }

    /**
     * پیش از دامپ سنگین، خالی‌بودن تنظیمات باکت را بگیر و پیام روشن بده.
     * برای S3 واقعی، نیازی به AWS_ENDPOINT نیست (AWS خودش endpoint پیش‌فرض دارد).
     */
    private function assertDiskConfigured(string $diskName): void
    {
        if ((string) config("filesystems.disks.{$diskName}.driver") !== 's3') {
            return;
        }

        $missing = [];

        foreach ([
            'key' => 'AWS_ACCESS_KEY_ID',
            'secret' => 'AWS_SECRET_ACCESS_KEY',
            'bucket' => 'AWS_BUCKET',
            'region' => 'AWS_DEFAULT_REGION',
        ] as $field => $env) {
            if (trim((string) config("filesystems.disks.{$diskName}.{$field}")) === '') {
                $missing[] = $env;
            }
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'دیسک «' . $diskName . '» برای بکاپ کامل تنظیم نشده است؛ این متغیرها خالی‌اند: '
                . implode(', ', $missing)
            );
        }
    }

    /**
     * آپلود فایل بکاپ به مقصد با خطای قابل پیگیری.
     *
     * در صورت شکست، فایل محلی (رمزنگاری‌شده) از پوشهٔ موقت حذف نمی‌شود تا بتوان
     * آن را دستی آپلود/بررسی کرد؛ چون استثنا پیش از prune پرتاب می‌شود، نسخه‌های
     * قبلی مقصد هم دست‌نخورده می‌مانند.
     */
    private function uploadOrFail(Filesystem $disk, string $directory, string $remote, string $path): void
    {
        $size = (int) (filesize($path) ?: 0);

        try {
            $disk->makeDirectory($directory);

            $stream = fopen($path, 'rb');

            if ($stream === false) {
                throw new RuntimeException('باز کردن فایل بکاپ برای آپلود ناموفق بود.');
            }

            try {
                $uploaded = (bool) $disk->put($remote, $stream);
            } finally {
                @fclose($stream);
            }
        } catch (Throwable $exception) {
            $this->preserved[] = $path;

            throw new RuntimeException(
                $this->uploadErrorMessage($remote, $path, $size, $exception),
                0,
                $exception
            );
        }

        if (! $uploaded) {
            $this->preserved[] = $path;

            throw new RuntimeException($this->uploadErrorMessage($remote, $path, $size, null));
        }
    }

    private function uploadErrorMessage(string $remote, string $localPath, int $size, ?Throwable $previous): string
    {
        $diskName = (string) config('backup.disk', 'local');
        $driver = (string) config("filesystems.disks.{$diskName}.driver", '');

        $lines = [
            'آپلود بکاپ (' . basename($remote) . ') به دیسک «' . $diskName . '» ناموفق بود.',
            'مسیر مقصد: ' . $remote . ' | اندازه: ' . number_format($size) . ' بایت',
            'فایل محلی برای آپلود دستی نگه داشته شد: ' . $localPath,
        ];

        if ($previous !== null && trim($previous->getMessage()) !== '') {
            $lines[] = 'خطای دیسک: ' . mb_substr($previous->getMessage(), 0, 500);
        }

        $lines[] = $driver === 's3'
            ? 'بررسی کنید: AWS_ENDPOINT، AWS_BUCKET، AWS_ACCESS_KEY_ID، AWS_SECRET_ACCESS_KEY، AWS_DEFAULT_REGION '
                . '(برای R2: auto)، AWS_USE_PATH_STYLE_ENDPOINT=true، مجوز s3:PutObject روی باکت و درست‌بودن ساعت سرور.'
            : 'بررسی کنید: فضای آزاد دیسک، مجوز نوشتن در مسیر مقصد و درست‌بودن نام دیسک در config/filesystems.php.';

        return implode("\n", $lines);
    }

    private function prepareWorkDirectory(string $path): string
    {
        if (! is_dir($path) && ! @mkdir($path, 0775, true) && ! is_dir($path)) {
            throw new RuntimeException('ساخت پوشهٔ موقت بکاپ ناموفق بود: ' . $path);
        }

        return $path;
    }

    /**
     * @param  array<int, string>  $preserve  فایل‌هایی که آپلودشان شکست خورده یا با --no-upload ساخته شده‌اند
     */
    private function cleanup(string $work, array $preserve = []): void
    {
        $keep = array_map('basename', $preserve);

        foreach (glob($work . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (in_array(basename($file), $keep, true)) {
                continue;
            }

            @unlink($file);
        }
    }
}
