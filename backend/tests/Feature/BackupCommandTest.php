<?php

namespace Tests\Feature;

use App\Services\Backups\BackupCipher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    use RefreshDatabase;

    private const SOURCE = 'testing-backup/public';

    private const DISK = 'backup-test';

    private const DIRECTORY = 'daily';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(self::DISK);

        $source = storage_path('app/' . self::SOURCE);
        File::ensureDirectoryExists($source . '/products');
        file_put_contents($source . '/products/p1.webp', 'image-bytes');
        file_put_contents($source . '/banner.webp', str_repeat('b', 2048));

        config([
            'backup.disk' => self::DISK,
            'backup.path' => self::DIRECTORY,
            'backup.files_paths' => [self::SOURCE],
            'backup.work_path' => storage_path('app/backups-work-test'),
            'backup.encryption_key' => null,
            'alerts.enabled' => false,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/' . self::SOURCE));
        File::deleteDirectory(storage_path('app/backups-work-test'));

        parent::tearDown();
    }

    public function test_it_archives_files_uploads_them_and_writes_manifest(): void
    {
        $this->artisan('backup:run', ['--only' => 'files', '--no-encrypt' => true])
            ->assertExitCode(0);

        $files = Storage::disk(self::DISK)->files(self::DIRECTORY);
        $archive = $this->findByPrefix($files, 'files-');
        $manifest = $this->findByPrefix($files, 'manifest-');

        $this->assertNotNull($archive, 'آرشیو فایل‌ها ساخته نشد.');
        $this->assertNotNull($manifest, 'manifest ساخته نشد.');
        $this->assertGreaterThan(0, Storage::disk(self::DISK)->size($archive));

        $payload = json_decode((string) Storage::disk(self::DISK)->get($manifest), true);

        $this->assertSame('behrang-shop-backup/v1', $payload['format']);
        $this->assertFalse($payload['encrypted']);
        $this->assertNotEmpty($payload['items']);
        $this->assertSame(self::SOURCE, $payload['items'][0]['source'] ?? null);

        // پوشهٔ موقت بعد از اجرا خالی می‌ماند.
        $this->assertSame([], glob(storage_path('app/backups-work-test') . '/*') ?: []);
    }

    public function test_it_encrypts_archives_when_key_is_configured(): void
    {
        $key = BackupCipher::generateKey();
        config(['backup.encryption_key' => $key]);

        $this->artisan('backup:run', ['--only' => 'files'])->assertExitCode(0);

        $files = Storage::disk(self::DISK)->files(self::DIRECTORY);
        $archive = $this->findByPrefix($files, 'files-');

        $this->assertNotNull($archive);
        $this->assertStringEndsWith('.enc', $archive);

        $local = (string) tempnam(sys_get_temp_dir(), 'bsh-backup-');
        $decrypted = $local . '.tar.gz';

        file_put_contents($local, (string) Storage::disk(self::DISK)->get($archive));
        (new BackupCipher())->decryptFile($local, $decrypted, $key);

        $tar = gzdecode((string) file_get_contents($decrypted));

        $this->assertIsString($tar);
        $this->assertStringContainsString('image-bytes', $tar);

        @unlink($local);
        @unlink($decrypted);
    }

    public function test_it_prunes_older_versions_after_upload(): void
    {
        foreach ([0, 1, 2] as $run) {
            if ($run > 0) {
                $this->travel(1)->minutes();
            }

            $this->artisan('backup:run', [
                '--only' => 'files',
                '--no-encrypt' => true,
                '--keep' => 1,
            ])->assertExitCode(0);
        }

        $archives = array_values(array_filter(
            Storage::disk(self::DISK)->files(self::DIRECTORY),
            fn (string $path): bool => str_starts_with(basename($path), 'files-')
        ));

        $this->assertCount(1, $archives, 'نسخه‌های قدیمی چرخش نشدند.');
    }

    public function test_dry_run_creates_nothing(): void
    {
        $this->artisan('backup:run', ['--only' => 'files', '--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame([], Storage::disk(self::DISK)->files(self::DIRECTORY));
    }

    public function test_it_fails_cleanly_when_database_dump_is_not_possible(): void
    {
        // در تست، پایگاه‌داده SQLite در حافظه است و قابل دامپ نیست.
        $this->artisan('backup:run', ['--only' => 'db'])
            ->expectsOutputToContain('بکاپ ناموفق بود')
            ->assertExitCode(1);
    }

    /**
     * @param  array<int, string>  $files
     */
    private function findByPrefix(array $files, string $prefix): ?string
    {
        foreach ($files as $path) {
            if (str_starts_with(basename($path), $prefix)) {
                return $path;
            }
        }

        return null;
    }

    public function test_s3_destination_without_package_reports_clear_error(): void
    {
        if (class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)) {
            $this->markTestSkipped('پکیج S3 نصب است؛ این آزمون فقط حالت نصب‌نبودن را می‌سنجد.');
        }

        config([
            'backup.disk' => 'fake-s3',
            'filesystems.disks.fake-s3' => [
                'driver' => 's3',
                'key' => 'test',
                'secret' => 'test',
                'region' => 'test',
                'bucket' => 'test',
            ],
        ]);

        $this->artisan('backup:run', ['--only' => 'files', '--dry-run' => true])
            ->expectsOutputToContain('league/flysystem-aws-s3-v3')
            ->assertExitCode(1);
    }
}
