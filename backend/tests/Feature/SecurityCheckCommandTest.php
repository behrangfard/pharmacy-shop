<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityCheckCommandTest extends TestCase
{
    public function test_local_environment_reports_no_failures(): void
    {
        $this->artisan('security:check')
            ->expectsOutputToContain('خلاصه:')
            ->assertExitCode(0);
    }

    public function test_fully_configured_production_passes_even_in_strict_mode(): void
    {
        $this->asProduction($this->safeConfig());

        $this->artisan('security:check', ['--strict' => true])
            ->expectsOutputToContain('بررسی امنیتی بدون ایراد')
            ->assertExitCode(0);
    }

    public function test_production_with_debug_enabled_fails(): void
    {
        $this->asProduction(array_merge($this->safeConfig(), ['app.debug' => true]));

        $this->artisan('security:check')
            ->expectsOutputToContain('APP_DEBUG')
            ->assertExitCode(1);
    }

    public function test_wildcard_cors_origin_fails(): void
    {
        $this->asProduction(array_merge($this->safeConfig(), ['cors.allowed_origins' => ['*']]));

        $this->artisan('security:check')
            ->expectsOutputToContain('CORS_ALLOWED_ORIGINS')
            ->assertExitCode(1);
    }

    public function test_unlimited_sanctum_token_expiration_fails(): void
    {
        $this->asProduction(array_merge($this->safeConfig(), ['sanctum.expiration' => 0]));

        $this->artisan('security:check')->assertExitCode(1);
    }

    public function test_missing_backup_key_fails_in_production(): void
    {
        $this->asProduction(array_merge($this->safeConfig(), ['backup.encryption_key' => null]));

        $this->artisan('security:check')
            ->expectsOutputToContain('BACKUP_ENCRYPTION_KEY')
            ->assertExitCode(1);
    }

    public function test_strict_mode_treats_warnings_as_failure(): void
    {
        $this->asProduction(array_merge($this->safeConfig(), ['backup.disk' => 'local']));

        $this->artisan('security:check')->assertExitCode(0);
        $this->artisan('security:check', ['--strict' => true])->assertExitCode(1);
    }

    public function test_json_output_contains_checks_and_summary(): void
    {
        $this->asProduction(array_merge($this->safeConfig(), ['app.debug' => true]));

        $this->artisan('security:check', ['--json' => true])
            ->expectsOutputToContain('"summary"')
            ->assertExitCode(1);
    }

    /**
     * پیکربندی production که هیچ خطا و هشداری ندارد.
     *
     * @return array<string, mixed>
     */
    private function safeConfig(): array
    {
        return [
            'app.debug' => false,
            'app.key' => 'base64:' . base64_encode(str_repeat('k', 32)),
            'app.url' => 'https://api.example.com',
            'session.driver' => 'file',
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.encrypt' => true,
            'sanctum.expiration' => 43200,
            'cors.allowed_origins' => ['https://shop.example.com'],
            'cors.supports_credentials' => false,
            'admin.password' => null,
            'admin.email' => 'admin@example.com',
            'backup.encryption_key' => base64_encode(str_repeat('b', 32)),
            'backup.disk' => 'backups-bucket',
            'backup.enabled' => true,
            'filesystems.disks.backups-bucket' => [
                'driver' => 'local',
                'root' => storage_path('app/test-bucket'),
            ],
            'alerts.enabled' => true,
            'alerts.channel' => 'telegram',
            'messaging.channels.telegram' => [
                'enabled' => true,
                'bot_token' => 'test-token',
                'chat_id' => 'test-chat',
            ],
            'payment.mode' => 'disabled',
            'payment.cod_max_total' => 50000000,
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function asProduction(array $config = []): void
    {
        $this->app['env'] = 'production';

        config(array_merge(['app.env' => 'production'], $config));
    }
}
