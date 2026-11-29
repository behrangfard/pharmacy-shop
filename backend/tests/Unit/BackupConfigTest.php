<?php

namespace Tests\Unit;

use Tests\TestCase;

class BackupConfigTest extends TestCase
{
    private const KEY = 'BACKUP_MYSQL_CONNECTION_OPTIONS';

    public function test_connection_options_are_parsed_from_env(): void
    {
        $_SERVER[self::KEY] = '--ssl-verify-server-cert=OFF   --ssl';

        try {
            $config = require $this->configPath();
        } finally {
            unset($_SERVER[self::KEY]);
        }

        $this->assertSame(
            ['--ssl-verify-server-cert=OFF', '--ssl'],
            $config['mysql']['connection_options'],
            'گزینه‌های اتصال باید با فاصله (و فاصلهٔ تکراری) تفکیک شوند.'
        );

        // گزینه‌های اتصال نباید با گزینه‌های مخصوص دامپ قاطی شوند؛ `--single-transaction`
        // برای کلاینت `mysql` در backup:verify نامعتبر است.
        $this->assertContains('--single-transaction', $config['mysql']['extra_options']);
        $this->assertNotContains('--single-transaction', $config['mysql']['connection_options']);
    }

    public function test_connection_options_are_empty_without_env(): void
    {
        unset($_SERVER[self::KEY]);

        $config = require $this->configPath();

        $this->assertSame([], $config['mysql']['connection_options']);
        $this->assertContains('--no-tablespaces', $config['mysql']['extra_options']);
    }

    private function configPath(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'backup.php';
    }
}
