<?php

namespace Tests\Feature;

use App\Services\Backups\BackupCipher;
use App\Services\Backups\BackupService;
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
        config(['backup.encryption_key' => BackupCipher::generateKey()]);

        $this->artisan('backup:run', ['--only' => 'files', '--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame([], Storage::disk(self::DISK)->files(self::DIRECTORY));
    }

    public function test_it_fails_cleanly_when_database_dump_is_not_possible(): void
    {
        // در تست، پایگاه‌داده SQLite در حافظه است و قابل دامپ نیست.
        config(['backup.encryption_key' => BackupCipher::generateKey()]);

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

    public function test_s3_disk_wires_r2_options_into_aws_adapter(): void
    {
        config([
            'filesystems.disks.r2-wiring' => [
                'driver' => 's3',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'region' => 'auto',
                'bucket' => 'test-bucket',
                'endpoint' => 'https://example.r2.cloudflarestorage.com',
                'use_path_style_endpoint' => true,
            ],
        ]);

        $adapter = Storage::disk('r2-wiring')->getAdapter();

        $this->assertInstanceOf(
            \League\Flysystem\AwsS3V3\AwsS3V3Adapter::class,
            $adapter,
            'درایور s3 باید با پکیج league/flysystem-aws-s3-v3 به AwsS3V3Adapter متصل شود.'
        );
    }

    public function test_it_refuses_to_create_unencrypted_backup_without_key(): void
    {
        config(['backup.encryption_key' => null]);

        $this->artisan('backup:run', ['--only' => 'files'])
            ->expectsOutputToContain('BACKUP_ENCRYPTION_KEY')
            ->assertExitCode(1);

        $this->assertSame([], Storage::disk(self::DISK)->files(self::DIRECTORY));
    }

    public function test_upload_failure_keeps_local_file_and_skips_pruning(): void
    {
        config([
            'backup.encryption_key' => BackupCipher::generateKey(),
            'backup.disk' => 'failing-remote',
            'filesystems.disks.failing-remote' => [
                'driver' => 'local',
                'root' => storage_path('app/failing-remote-test'),
            ],
        ]);

        $disk = \Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $disk->shouldReceive('makeDirectory')->andReturnTrue();
        $disk->shouldReceive('put')->andReturnFalse();
        $disk->shouldNotReceive('files');
        $disk->shouldNotReceive('delete');

        Storage::set('failing-remote', $disk);

        $this->artisan('backup:run', ['--only' => 'files', '--keep' => 1])
            ->expectsOutputToContain('آپلود بکاپ')
            ->assertExitCode(1);

        $kept = glob(storage_path('app/backups-work-test') . '/*') ?: [];

        $this->assertCount(1, $kept, 'فایل محلی بکاپِ ناموفق باید باقی بماند.');
        $this->assertStringEndsWith('.enc', $kept[0]);
    }

    public function test_upload_error_message_is_actionable_for_local_disk(): void
    {
        config([
            'backup.encryption_key' => BackupCipher::generateKey(),
            'backup.disk' => 'failing-remote',
            'filesystems.disks.failing-remote' => [
                'driver' => 'local',
                'root' => storage_path('app/failing-remote-test'),
            ],
        ]);

        $disk = \Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $disk->shouldReceive('makeDirectory')->andReturnTrue();
        $disk->shouldReceive('put')->andThrow(new \RuntimeException('disk full'));
        $disk->shouldNotReceive('files');

        Storage::set('failing-remote', $disk);

        try {
            app(BackupService::class)->run(['only' => 'files']);
            $this->fail('انتظار استثنا برای شکست آپلود می‌رفت.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('disk full', $exception->getMessage());
            $this->assertStringContainsString('مجوز نوشتن', $exception->getMessage());
            $this->assertStringContainsString(
                'فایل محلی برای آپلود دستی نگه داشته شد',
                $exception->getMessage()
            );
        }
    }

    public function test_no_upload_leaves_remote_versions_untouched_and_keeps_local_file(): void
    {
        config(['backup.encryption_key' => BackupCipher::generateKey()]);

        Storage::disk(self::DISK)->put(self::DIRECTORY . '/files-old-20200101-000000.tar.gz.enc', 'old');

        $this->artisan('backup:run', ['--only' => 'files', '--no-upload' => true, '--keep' => 1])
            ->expectsOutputToContain('مسیر محلی')
            ->assertExitCode(0);

        $this->assertTrue(
            Storage::disk(self::DISK)->exists(self::DIRECTORY . '/files-old-20200101-000000.tar.gz.enc'),
            'با --no-upload نباید نسخه‌ای از مقصد حذف شود.'
        );

        $this->assertNotEmpty(
            glob(storage_path('app/backups-work-test') . '/*') ?: [],
            'بکاپ ساخته‌شده با --no-upload برای آپلود دستی باید بماند.'
        );
    }

    public function test_s3_upload_failure_lists_credentials_and_path_style_hint(): void
    {
        if (! class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)) {
            $this->markTestSkipped('پکیج S3 نصب نیست؛ این آزمون پس از composer require فعال می‌شود.');
        }

        config([
            'backup.encryption_key' => BackupCipher::generateKey(),
            'backup.disk' => 'r2',
            'filesystems.disks.r2' => [
                'driver' => 's3',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'region' => 'auto',
                'bucket' => 'test-bucket',
                'endpoint' => 'https://example.r2.cloudflarestorage.com',
            ],
        ]);

        $disk = \Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $disk->shouldReceive('makeDirectory')->andReturnTrue();
        $disk->shouldReceive('put')->andThrow(new \League\Flysystem\UnableToWriteFile('Access Denied'));
        $disk->shouldNotReceive('files');

        Storage::set('r2', $disk);

        try {
            app(BackupService::class)->run(['only' => 'files']);
            $this->fail('انتظار استثنا برای شکست آپلود S3 می‌رفت.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('AWS_USE_PATH_STYLE_ENDPOINT', $exception->getMessage());
            $this->assertStringContainsString('Access Denied', $exception->getMessage());
            $this->assertStringContainsString('AWS_BUCKET', $exception->getMessage());
        }
    }

    public function test_s3_disk_without_credentials_fails_before_dumping(): void
    {
        if (! class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)) {
            $this->markTestSkipped('پکیج S3 نصب نیست؛ این آزمون پس از composer require فعال می‌شود.');
        }

        config([
            'backup.encryption_key' => BackupCipher::generateKey(),
            'backup.disk' => 'r2-empty',
            'filesystems.disks.r2-empty' => [
                'driver' => 's3',
                'key' => null,
                'secret' => null,
                'region' => 'auto',
                'bucket' => null,
            ],
        ]);

        $this->artisan('backup:run', ['--only' => 'db', '--dry-run' => true])
            ->expectsOutputToContain('AWS_BUCKET')
            ->assertExitCode(1);
    }
}
