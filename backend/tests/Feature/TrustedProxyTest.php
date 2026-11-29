<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * تنظیم `trustProxies` در `bootstrap/app.php` را قفل می‌کند.
 *
 * روی میزبان‌های ابری (Railway/Heroku/Docker) اپ پشت پروکسی است و درخواست با
 * اسکیم `http` می‌رسد. اگر پروکسی مورد اعتماد نباشد، لینک‌های مطلق با http
 * ساخته می‌شوند، `secure` بودن درخواست تشخیص داده نمی‌شود و rate limit همهٔ
 * کاربران را یک IP می‌بیند. اگر این تست شکست، یعنی آن تنظیم حذف شده است.
 */
class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/__proxy-probe', fn (Request $request) => [
            'secure' => $request->isSecure(),
            'url' => $request->url(),
            'ip' => $request->ip(),
        ]);
    }

    public function test_forwarded_proto_makes_request_secure(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-For' => '203.0.113.7',
            ])
            ->getJson('/__proxy-probe')
            ->assertOk()
            ->assertJsonPath('secure', true)
            ->assertJsonPath('ip', '203.0.113.7');

        $this->assertStringStartsWith('https://', (string) $response->json('url'));
    }

    public function test_request_without_forwarded_headers_stays_http(): void
    {
        $this->getJson('/__proxy-probe')
            ->assertOk()
            ->assertJsonPath('secure', false);
    }
}
