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

        $key = trim((string) config('backup.encryption_key'));
        $encrypt = array_key_exists('encrypt', $options) && $options['encrypt'] !== null
            ? (bool) $options['encrypt']
            : $key !== '';

        if ($encrypt && $key === '') {
            throw new RuntimeException(
                'رمزنگاری بکاپ خواسته شده ولی BACKUP_ENCRYPTION_KEY تنظیم نشده است؛ با «php artisan backup:key» کلید بسازید.'
            );
        }

        $diskName = (string) config('backup.disk', 'local');
        $this->ensureDiskAvailable($diskName);

        $directory = trim((string) config('backup.path', 'backups'), '/');
        $directory = $directory === '' ? 'backups' : $directory;

        $disk = Storage::disk($diskName);
        $stamp = now()->format('Ymd-His');

        $items = [];
        $planned = [];
        $work = null;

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

            $pruned = $this->prune($disk, $directory, $options['keep'] ?? null, $dryRun);
        } finally {
            if ($work !== null) {
                $this->cleanup($work);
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
            $disk->makeDirectory($directory);

            $stream = fopen($path, 'rb');

            if ($stream === false) {
                throw new RuntimeException('باز کردن فایل بکاپ برای آپلود ناموفق بود.');
            }

            try {
                if (! $disk->put($remote, $stream)) {
                    throw new RuntimeException(
                        'آپلود بکاپ به دیسک «' . config('backup.disk') . '» ناموفق بود.'
                    );
                }
            } finally {
                @fclose($stream);
            }
        }

        $item = array_merge([
            'type' => $type,
            'file' => basename($path),
            'remote' => $upload ? $remote : null,
            'bytes' => $size,
            'sha256' => $hash,
            'encrypted' => str_ends_with($path, '.enc'),
        ], $extra);

        // نسخهٔ موقت (و نسخهٔ رمزنگاری‌نشده) روی دیسک سرور نمی‌ماند.
        @unlink($path);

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

    private function prepareWorkDirectory(string $path): string
    {
        if (! is_dir($path) && ! @mkdir($path, 0775, true) && ! is_dir($path)) {
            throw new RuntimeException('ساخت پوشهٔ موقت بکاپ ناموفق بود: ' . $path);
        }

        return $path;
    }

    private function cleanup(string $work): void
    {
        @array_map('unlink', glob($work . DIRECTORY_SEPARATOR . '*') ?: []);
    }
}
