<?php

namespace App\Services\Backups;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * آزمون بازیابی بکاپ: فایل بکاپ را رمزگشایی/باز می‌کند، در یک پایگاه‌دادهٔ
 * دورریز import می‌کند و نتیجه را با دادهٔ فعلی مقایسه می‌کند.
 *
 * چرا لازم است: بکاپی که یک‌بار بازیابی نشده، بکاپ نیست. این سرویس همان مسیری
 * را می‌رود که در روز حادثه طی می‌شود (decrypt → gunzip → import) تا خرابی
 * کلید، فشرده‌سازی یا دامپ ناقص پیش از حادثه دیده شود.
 *
 * مقایسه: فهرست جدول‌ها + تعداد رکورد جدول‌های کلیدی (`backup.verify.tables`).
 * اگر sha256 فایل با manifest کنارش نخواند، آزمون شکست می‌خورد (انتقال ناقص).
 *
 * پایگاه‌دادهٔ دورریز `{db}_restore_YYYYmmddHHMMSS` است و در پایان حذف می‌شود
 * (مگر با `--keep`). روی SQLite چیزی ساخته نمی‌شود؛ فقط فایل بازیابی‌شده مقایسه شد.
 */
class RestoreVerifier
{
    public function __construct(private readonly BackupCipher $cipher) {}

    /**
     * @return array<string, mixed>
     */
    public function verify(string $file, bool $keepScratch = false, ?string $scratchName = null): array
    {
        $disk = Storage::disk((string) config('backup.disk', 'local'));
        $driver = $this->driver();
        $work = $this->makeWorkDirectory();

        try {
            [$local, $remote] = $this->fetch($disk, $file, $work);
            $sha = (string) hash_file('sha256', $local);
            $manifest = $remote === null ? null : $this->manifestSha($disk, $remote);

            if ($manifest !== null && ! hash_equals($manifest, $sha)) {
                throw new RuntimeException(
                    'فایل بکاپ با manifest نمی‌خواند (sha256 متفاوت)؛ نسخهٔ منتقل‌شده سالم نیست.'
                );
            }

            $dump = $this->unpack($local, $work, $driver === 'sqlite');

            $report = $driver === 'sqlite'
                ? $this->verifySqlite($dump)
                : $this->verifyMysql($dump, $scratchName, $keepScratch);

            return $report + [
                'file' => $file,
                'driver' => $driver,
                'sha256' => $sha,
                'manifest_checked' => $manifest !== null,
            ];
        } finally {
            $this->cleanup($work);
        }
    }

    /**
     * نسخهٔ محلی فایل بکاپ (از مسیر مستقیم یا از دیسک مقصد) + مسیر نسبی روی دیسک.
     *
     * @return array{0: string, 1: string|null}
     */
    private function fetch(Filesystem $disk, string $file, string $work): array
    {
        if (is_file($file)) {
            return [$file, null];
        }

        $relative = ltrim(str_replace('\\', '/', $file), '/');
        $prefix = (string) config('backup.disk', 'local') . '/';

        if (str_starts_with($relative, $prefix)) {
            $relative = substr($relative, strlen($prefix));
        }

        if (! $disk->exists($relative)) {
            throw new RuntimeException('فایل بکاپ پیدا نشد: ' . $file);
        }

        $local = $work . DIRECTORY_SEPARATOR . basename($relative);
        $stream = $disk->readStream($relative);

        if ($stream === null) {
            throw new RuntimeException('دریافت فایل بکاپ از مقصد ناموفق بود: ' . $file);
        }

        $target = fopen($local, 'wb');

        if ($target === false) {
            throw new RuntimeException('ساخت فایل موقت بکاپ ناموفق بود.');
        }

        try {
            stream_copy_to_stream($stream, $target);
        } finally {
            @fclose($stream);
            @fclose($target);
        }

        return [$local, $relative];
    }

    /**
     * sha256 ثبت‌شده در manifest همان نسخه (اگر باشد).
     */
    private function manifestSha(Filesystem $disk, string $relative): ?string
    {
        if (! preg_match('#^(db|files)-.+?(\d{8}-\d{6})#', basename($relative), $matches)) {
            return null;
        }

        $directory = dirname($relative);
        $manifestPath = ltrim(
            ($directory === '.' ? '' : $directory . '/') . 'manifest-' . $matches[2] . '.json',
            '/'
        );

        try {
            if (! $disk->exists($manifestPath)) {
                return null;
            }

            $data = json_decode((string) $disk->get($manifestPath), true);

            foreach ((array) ($data['items'] ?? []) as $item) {
                if (($item['file'] ?? null) === basename($relative) && ! empty($item['sha256'])) {
                    return (string) $item['sha256'];
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * رمزگشایی و باز‌کردن gzip تا رسیدن به فایل دامپ قابل import.
     */
    private function unpack(string $local, string $work, bool $sqlite): string
    {
        $current = $local;

        if (str_ends_with($current, '.enc')) {
            $key = trim((string) config('backup.encryption_key'));

            if ($key === '') {
                throw new RuntimeException(
                    'این بکاپ رمزنگاری‌شده است ولی BACKUP_ENCRYPTION_KEY تنظیم نشده؛ بازیابی ممکن نیست.'
                );
            }

            $target = $work . DIRECTORY_SEPARATOR . 'payload.gz';
            $this->cipher->decryptFile($current, $target, $key);
            $current = $target;
        }

        if (str_ends_with($current, '.gz')) {
            $target = $work . DIRECTORY_SEPARATOR . 'payload.' . ($sqlite ? 'sqlite' : 'sql');
            $this->gunzip($current, $target);
            $current = $target;
        }

        if (! is_file($current) || (int) filesize($current) === 0) {
            throw new RuntimeException('محتوای بکاپ پس از رمزگشایی/بازکردن خالی است.');
        }

        return $current;
    }

    private function gunzip(string $source, string $target): void
    {
        $input = gzopen($source, 'rb');
        $output = fopen($target, 'wb');

        if ($input === false || $output === false) {
            throw new RuntimeException('باز کردن فایل gzip بکاپ ناموفق بود.');
        }

        try {
            while (! gzeof($input)) {
                $chunk = gzread($input, 1048576);

                if ($chunk === false) {
                    throw new RuntimeException('خواندن gzip بکاپ ناموفق بود.');
                }

                if ($chunk === '') {
                    break;
                }

                fwrite($output, $chunk);
            }
        } finally {
            gzclose($input);
            fclose($output);
        }
    }

    /**
     * بازیابی در دیتابیس دورریز MySQL و مقایسه با دیتابیس فعلی.
     *
     * @return array<string, mixed>
     */
    private function verifyMysql(string $sqlPath, ?string $scratchName, bool $keepScratch): array
    {
        $name = (string) config('database.default');
        $config = (array) config("database.connections.{$name}", []);
        $source = DB::connection($name);
        $database = (string) ($config['database'] ?? 'shop');
        $scratch = $this->scratchName($scratchName, $database);
        $quoted = '`' . str_replace('`', '', $scratch) . '`';

        $source->getPdo()->exec('CREATE DATABASE ' . $quoted);

        $credentials = MysqlCredentialsFile::write($config);

        try {
            $this->importMysql($sqlPath, $scratch, $credentials);

            config([
                'database.connections.backup_verify' => array_merge($config, ['database' => $scratch]),
            ]);
            DB::purge('backup_verify');

            $restored = DB::connection('backup_verify');

            $report = $this->compare(
                $source,
                $this->mysqlTables($source, $database),
                $restored,
                $this->mysqlTables($restored, $scratch),
                ['scratch' => $keepScratch ? $scratch : null]
            );
        } finally {
            @unlink($credentials);
            DB::purge('backup_verify');
            config(['database.connections.backup_verify' => null]);

            if (! $keepScratch) {
                try {
                    $source->getPdo()->exec('DROP DATABASE ' . $quoted);
                } catch (Throwable) {
                    // پاک‌نشدن دیتابیس دورریز نتیجهٔ آزمون را باطل نمی‌کند.
                }
            }
        }

        return $report;
    }

    private function importMysql(string $sqlPath, string $database, string $credentials): void
    {
        $binary = (string) config('backup.mysql.client_binary', 'mysql');
        $input = fopen($sqlPath, 'rb');

        if ($input === false) {
            throw new RuntimeException('باز کردن دامپ برای بازیابی ناموفق بود.');
        }

        // گزینه‌های اتصال (مثلاً `--ssl-verify-server-cert=OFF` برای MySQL ابری)
        // باید به کلاینت بازیابی هم داده شوند؛ وگرنه verify همان خطای TLS را می‌دهد.
        $command = [$binary, '--defaults-extra-file=' . $credentials];

        foreach ((array) config('backup.mysql.connection_options', []) as $option) {
            $command[] = (string) $option;
        }

        $command[] = $database;

        try {
            $process = new Process($command);
            $process->setTimeout(max(60, (int) config('backup.mysql.timeout', 1800)));
            $process->setInput($input);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException(
                    'بازیابی دامپ در دیتابیس دورریز ناموفق بود: '
                    . trim($process->getErrorOutput() ?: $process->getOutput())
                );
            }
        } catch (RuntimeException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'اجرای mysql برای بازیابی ناموفق بود (نصب‌بودن آن و BACKUP_MYSQL_CLIENT را بررسی کنید): '
                . $exception->getMessage(),
                0,
                $exception
            );
        } finally {
            @fclose($input);
        }
    }

    /**
     * روی SQLite چیزی ساخته یا پاک نمی‌شود؛ فایل باز‌شدهٔ بکاپ مقایسه می‌شود.
     *
     * @return array<string, mixed>
     */
    private function verifySqlite(string $file): array
    {
        config(['database.connections.backup_verify_sqlite' => [
            'driver' => 'sqlite',
            'database' => $file,
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);

        DB::purge('backup_verify_sqlite');

        $query = "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name";

        try {
            $source = DB::connection();
            $restored = DB::connection('backup_verify_sqlite');

            return $this->compare(
                $source,
                $this->sqliteTables($source, $query),
                $restored,
                $this->sqliteTables($restored, $query)
            );
        } finally {
            DB::purge('backup_verify_sqlite');
            config(['database.connections.backup_verify_sqlite' => null]);
        }
    }

    /**
     * مقایسهٔ فهرست جدول‌ها و تعداد رکورد جدول‌های کلیدی بین تولید و بازیابی.
     *
     * @param  array<int, string>  $sourceTables
     * @param  array<int, string>  $restoredTables
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function compare(
        ConnectionInterface $source,
        array $sourceTables,
        ConnectionInterface $restored,
        array $restoredTables,
        array $extra = []
    ): array {
        $missing = array_values(array_diff($sourceTables, $restoredTables));
        $extraTables = array_values(array_diff($restoredTables, $sourceTables));

        $watched = array_values(array_intersect(
            (array) config('backup.verify.tables', []),
            $restoredTables
        ));

        $rows = [];

        foreach ($watched as $table) {
            $rows[$table] = [
                'source' => $this->rowCount($source, $table),
                'restored' => $this->rowCount($restored, $table),
            ];
        }

        $mismatched = array_keys(array_filter(
            $rows,
            static fn (array $counts): bool => $counts['source'] !== $counts['restored']
        ));

        return array_merge([
            'ok' => $missing === [] && $extraTables === [] && $mismatched === [],
            'tables' => count($restoredTables),
            'missing_tables' => $missing,
            'extra_tables' => $extraTables,
            'rows' => $rows,
            'mismatched_tables' => array_values($mismatched),
        ], $extra);
    }

    private function rowCount(ConnectionInterface $connection, string $table): int
    {
        $row = $connection->selectOne(
            'SELECT COUNT(*) AS aggregate FROM ' . $connection->getQueryGrammar()->wrap($table)
        );

        return (int) ($row->aggregate ?? 0);
    }

    /**
     * @return array<int, string>
     */
    private function mysqlTables(ConnectionInterface $connection, string $database): array
    {
        $rows = $connection->select(
            'SELECT table_name AS name FROM information_schema.tables
             WHERE table_schema = ? AND table_type <> ? ORDER BY table_name',
            [$database, 'VIEW']
        );

        return array_map(static fn (object $row): string => (string) $row->name, $rows);
    }

    /**
     * @return array<int, string>
     */
    private function sqliteTables(ConnectionInterface $connection, string $query): array
    {
        $rows = $connection->select($query);

        return array_map(static fn (object $row): string => (string) $row->name, $rows);
    }

    private function driver(): string
    {
        return (string) config(
            'database.connections.' . config('database.default') . '.driver',
            'mysql'
        );
    }

    private function scratchName(?string $given, string $database): string
    {
        $name = $given !== null && trim($given) !== ''
            ? trim($given)
            : $database . '_restore_' . now()->format('YmdHis');

        return substr((string) preg_replace('/[^A-Za-z0-9_]/', '_', $name), 0, 60);
    }

    private function makeWorkDirectory(): string
    {
        $path = rtrim((string) config('backup.work_path'), '/\\')
            . DIRECTORY_SEPARATOR . 'verify-' . bin2hex(random_bytes(4));

        if (! is_dir($path) && ! @mkdir($path, 0775, true) && ! is_dir($path)) {
            throw new RuntimeException('ساخت پوشهٔ موقت آزمون بازیابی ناموفق بود: ' . $path);
        }

        return $path;
    }

    private function cleanup(string $path): void
    {
        foreach (glob($path . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($path);
    }
}
