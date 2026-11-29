<?php

namespace Tests\Unit;

use App\Services\Backups\BackupCipher;
use RuntimeException;
use Tests\TestCase;

class BackupCipherTest extends TestCase
{
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    public function test_encrypt_and_decrypt_restore_original_bytes_across_chunks(): void
    {
        $payload = random_bytes(2_600_000); // بیش از دو تکهٔ ۱ مگابایتی
        $source = $this->tempFile($payload);
        $encrypted = $this->tempPath();
        $restored = $this->tempPath();

        $cipher = new BackupCipher();
        $key = BackupCipher::generateKey();

        $cipher->encryptFile($source, $encrypted, $key);

        $this->assertFileExists($encrypted);
        $this->assertNotSame(hash('sha256', $payload), hash_file('sha256', $encrypted));

        $cipher->decryptFile($encrypted, $restored, $key);

        $this->assertSame(hash('sha256', $payload), hash_file('sha256', $restored));
    }

    public function test_decrypt_fails_with_wrong_key(): void
    {
        $source = $this->tempFile('shop-backup-content');
        $encrypted = $this->tempPath();
        $restored = $this->tempPath();

        $cipher = new BackupCipher();
        $cipher->encryptFile($source, $encrypted, BackupCipher::generateKey());

        $this->expectException(RuntimeException::class);

        $cipher->decryptFile($encrypted, $restored, BackupCipher::generateKey());
    }

    public function test_decrypt_detects_tampered_file(): void
    {
        $source = $this->tempFile(str_repeat('orders-', 5000));
        $encrypted = $this->tempPath();
        $restored = $this->tempPath();

        $cipher = new BackupCipher();
        $key = BackupCipher::generateKey();
        $cipher->encryptFile($source, $encrypted, $key);

        $bytes = (string) file_get_contents($encrypted);
        $bytes[200] = $bytes[200] === 'a' ? 'b' : 'a';
        file_put_contents($encrypted, $bytes);

        $this->expectException(RuntimeException::class);

        $cipher->decryptFile($encrypted, $restored, $key);
    }

    public function test_invalid_key_is_rejected(): void
    {
        $source = $this->tempFile('x');

        $this->expectException(RuntimeException::class);

        (new BackupCipher())->encryptFile($source, $this->tempPath(), 'not-a-valid-key');
    }

    private function tempFile(string $contents): string
    {
        $path = $this->tempPath();
        file_put_contents($path, $contents);

        return $path;
    }

    private function tempPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'bsh-cipher-');

        $this->assertNotFalse($path);
        $this->files[] = $path;

        return $path;
    }
}
