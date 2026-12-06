<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Messaging\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * ورود و ثبت‌نام با کد یک‌بارمصرف پیامکی (OTP).
 *
 * کد ارسال‌شده از متن پیامکِ ثبت‌شده در `Http::fake` خوانده می‌شود، چون کد خام
 * هیچ‌جا (نه دیتابیس، نه تاریخچهٔ پیام‌ها) ذخیره نمی‌شود.
 */
class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'messaging.timeout' => 5,
            'messaging.channels.sms.enabled' => true,
            'messaging.channels.sms.driver' => 'kavenegar',
            'messaging.channels.sms.api_key' => 'sms-test-key',
            'messaging.channels.sms.sender' => '10004346',
            'messaging.channels.sms.base_url' => 'https://api.kavenegar.com',
        ]);

        Http::fake([
            'api.kavenegar.com/*' => Http::response([
                'return' => ['status' => 200],
                'entries' => [['messageid' => 12345]],
            ], 200),
        ]);
    }

    /**
     * درخواست کد و برگرداندن کدی که در متن پیامک ارسال شده است.
     */
    private function requestCode(string $phone = '09121234567'): string
    {
        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone])
            ->assertOk()
            ->assertJson(['success' => true]);

        $message = '';

        Http::recorded(function ($request) use (&$message) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            $message .= (string) ($query['message'] ?? '');
        });

        preg_match('/(\d{6})/', $message, $matches);

        return $matches[1] ?? '';
    }

    /**
     * کدی که قطعاً با کد ارسال‌شده فرق دارد.
     */
    private function wrongCode(string $phone): string
    {
        $record = Cache::get('otp:code:'.$phone);

        for ($candidate = 100000; $candidate <= 999999; $candidate++) {
            if (! Hash::check((string) $candidate, (string) $record['hash'])) {
                return (string) $candidate;
            }
        }

        return '000000';
    }

    public function test_request_sends_six_digit_code_by_sms(): void
    {
        $phone = '09121234567';

        $code = $this->requestCode($phone);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        Http::assertSent(function ($request) use ($phone, $code) {
            $url = urldecode($request->url());

            return str_contains($url, 'api.kavenegar.com')
                && str_contains($url, $phone)
                && str_contains($url, $code);
        });

        $this->assertIsArray(Cache::get('otp:code:'.$phone));
        $this->assertNull(User::where('phone', $phone)->first());
    }

    public function test_verify_creates_account_and_returns_token(): void
    {
        $phone = '09121234567';
        $code = $this->requestCode($phone);

        $response = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => $phone,
            'code' => $code,
        ]);

        $response->assertCreated()
            ->assertJson(['registered' => true])
            ->assertJsonPath('user.phone', $phone);

        $this->assertNotEmpty($response->json('token'));

        $user = User::where('phone', $phone)->first();

        $this->assertNotNull($user);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($user->email);
        $this->assertNull($user->password);
        $this->assertSame('customer', $user->role);

        // کد یک‌بارمصرف است: استفادهٔ دوباره پذیرفته نمی‌شود.
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => $phone, 'code' => $code])
            ->assertStatus(422);
    }

    public function test_verify_logs_in_existing_user_with_same_phone(): void
    {
        $phone = '09351234567';

        $existing = User::factory()->create([
            'phone' => $phone,
            'email' => 'old@example.com',
        ]);

        $code = $this->requestCode($phone);

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => $phone, 'code' => $code])
            ->assertOk()
            ->assertJson(['registered' => false])
            ->assertJsonPath('user.id', $existing->id);

        $this->assertSame(1, User::where('phone', $phone)->count());
        $this->assertNotNull($existing->fresh()->phone_verified_at);
    }

    public function test_wrong_code_is_rejected(): void
    {
        $phone = '09121112233';

        $this->requestCode($phone);

        $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => $phone,
            'code' => $this->wrongCode($phone),
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->assertNull(User::where('phone', $phone)->first());
    }

    public function test_code_is_invalidated_after_too_many_attempts(): void
    {
        $phone = '09121119988';

        $this->requestCode($phone);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/otp/verify', [
                'phone' => $phone,
                'code' => $this->wrongCode($phone),
            ])->assertStatus(422);
        }

        $this->assertNull(Cache::get('otp:code:'.$phone));
    }

    public function test_expired_code_is_rejected(): void
    {
        $phone = '09121117766';
        $code = $this->requestCode($phone);

        $this->travel(3)->minutes();

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => $phone, 'code' => $code])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_sms_unavailable_returns_service_unavailable(): void
    {
        config(['messaging.channels.sms.enabled' => false]);

        $this->postJson('/api/v1/auth/otp/request', ['phone' => '09121234567'])
            ->assertStatus(503)
            ->assertJson(['sms_unavailable' => true]);

        Http::assertNothingSent();
    }

    public function test_second_request_within_cooldown_is_throttled(): void
    {
        $phone = '09121234567';

        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone])->assertOk();

        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone])
            ->assertStatus(429)
            ->assertJson(['success' => false]);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/otp/request', ['phone' => '12345'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');

        Http::assertNothingSent();
    }

    public function test_persian_digits_are_normalized(): void
    {
        $this->postJson('/api/v1/auth/otp/request', ['phone' => '۰۹۱۲۱۲۳۴۵۶۷'])
            ->assertOk();

        $this->assertIsArray(Cache::get('otp:code:09121234567'));
        $this->assertSame('09121234567', PhoneNumber::normalize('۰۹۱۲۱۲۳۴۵۶۷'));
    }
}
