<?php

namespace Tests\Feature;

use App\Services\Backups\BackupCipher;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;

/**
 * آزمون بازیابی (backup:verify) روی SQLite؛ همان مسیر رمزگشایی → gunzip →
 * مقایسه را می‌سنجد بدون اینکه به سرور MySQL نیاز باشد.
 */
class BackupVerifyTest extends TestCase
{
    private const DISK = 'backup-verify-disk';

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmp = storage_path('app/backup-verify-test');
        File::deleteDirectory($this->tmp);
        File::ensureDirectoryExists($this->tmp);

        Storage::fake(self::DISK);

        config([
            'backup.disk' => self::DISK,
            'backup.path' => 'daily',
            'backup.work_path' => $this->tmp . '/work',
            'backup.encryption_key' => null,
            'backup.verify.tables' => ['orders', 'products'],
            'alerts.enabled' => false,
            'alerts.channels.telegram.enabled' => false,
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        File::deleteDirectory($this->tmp);

        parent::tearDown();
    }

    public function test_valid_backup_is_restorable_and_matches_current_data(): void
    {
        $database = $this->makeDatabase('source');
        $this->useDatabase($database);
        $backup = $this->backupFile($database, 'db-20260101-000000');

        $this->artisan('backup:verify', ['--file' => $backup])
            ->expectsOutputToContain('orders: تولید 2 / بازیابی‌شده 2')
            ->expectsOutputToContain('products: تولید 3 / بازیابی‌شده 3')
            ->assertExitCode(0);
    }

    public function test_encrypted_backup_is_restorable_with_the_same_key(): void
    {
        $key = BackupCipher::generateKey();
        config(['backup.encryption_key' => $key]);

        $database = $this->makeDatabase('source');
        $this->useDatabase($database);
        $backup = $this->backupFile($database, 'db-20260101-010000', $key);

        $this->assertStringEndsWith('.enc', $backup);

        $this->artisan('backup:verify', ['--file' => $backup])
            ->expectsOutputToContain('آزمون بازیابی با موفقیت تمام شد.')
            ->assertExitCode(0);
    }

    public function test_backup_missing_a_table_is_reported_as_failure(): void
    {
        $source = $this->makeDatabase('source');
        $incomplete = $this->makeDatabase('incomplete', withProducts: false);
        $backup = $this->backupFile($incomplete, 'db-20260101-020000');

        $this->useDatabase($source);

        $this->artisan('backup:verify', ['--file' => $backup])
            ->expectsOutputToContain('جدول‌های غایب در بکاپ: products')
            ->assertExitCode(1);
    }

    public function test_encrypted_backup_fails_with_wrong_key(): void
    {
        $database = $this->makeDatabase('source');
        $this->useDatabase($database);
        $backup = $this->backupFile($database, 'db-20260101-030000', BackupCipher::generateKey());

        config(['backup.encryption_key' => BackupCipher::generateKey()]);

        $this->artisan('backup:verify', ['--file' => $backup])
            ->expectsOutputToContain('آزمون بازیابی ناموفق بود')
            ->assertExitCode(1);
    }

    public function test_latest_backup_on_the_destination_disk_is_used_by_default(): void
    {
        $database = $this->makeDatabase('source');
        $this->useDatabase($database);

        // نسخهٔ قدیمی سالم و نسخهٔ تازهٔ خراب: اگر «آخرین» انتخاب شود، آزمون شکست می‌خورد.
        $valid = $this->backupFile($database, 'db-20260101-000000');
        Storage::disk(self::DISK)->put('daily/db-20260101-000000.sql.gz', (string) file_get_contents($valid));
        Storage::disk(self::DISK)->put('daily/db-20260201-000000.sql.gz', 'not-a-gzip-file');

        $this->artisan('backup:verify')
            ->expectsOutputToContain('آزمون بازیابی ناموفق بود')
            ->assertExitCode(1);
    }

    public function test_missing_file_is_reported_clearly(): void
    {
        $database = $this->makeDatabase('source');
        $this->useDatabase($database);

        $this->artisan('backup:verify', ['--file' => 'daily/db-20200101-000000.sql.gz'])
            ->expectsOutputToContain('فایل بکاپ پیدا نشد')
            ->assertExitCode(1);
    }

    private function makeDatabase(string $name, bool $withProducts = true): string
    {
        $file = $this->tmp . '/' . $name . '.sqlite';
        @unlink($file);

        $pdo = new PDO('sqlite:' . $file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, note TEXT)');
        $pdo->exec("INSERT INTO orders (note) VALUES ('a'), ('b')");

        if ($withProducts) {
            $pdo->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT)');
            $pdo->exec("INSERT INTO products (name) VALUES ('x'), ('y'), ('z')");
        }

        $pdo = null;

        return $file;
    }

    private function useDatabase(string $file): void
    {
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $file);
        DB::purge('sqlite');
    }

    private function backupFile(string $database, string $name, ?string $key = null): string
    {
        $gz = $this->tmp . '/' . $name . '.sql.gz';
        file_put_contents($gz, gzencode((string) file_get_contents($database)));

        if ($key === null) {
            return $gz;
        }

        $encrypted = $gz . '.enc';
        (new BackupCipher)->encryptFile($gz, $encrypted, $key);
        @unlink($gz);

        return $encrypted;
    }
}
