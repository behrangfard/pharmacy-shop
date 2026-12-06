<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Messaging\MessagingManager;
use App\Services\Messaging\Support\PhoneNumber;
use App\Support\PresentsAuthUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * ورود و ثبت‌نام با کد یک‌بارمصرف پیامکی (OTP).
 *
 * - `POST /auth/otp/request`: کد ۶ رقمی می‌سازد، هش آن را در کش نگه می‌دارد و
 *   با همان درایور پیامکِ پنل (`MessagingManager`) می‌فرستد؛ کد خام هیچ‌جا ذخیره
 *   نمی‌شود.
 * - `POST /auth/otp/verify`: کد را می‌سنجد، کاربر را با شماره پیدا (یا می‌سازد)
 *   و مثل ورود با رمز، توکن Sanctum برمی‌گرداند.
 */
class OtpAuthController extends Controller
{
    use PresentsAuthUser;

    /** مدت اعتبار کد (ثانیه). */
    private const CODE_TTL_SECONDS = 120;

    /** فاصلهٔ مجاز بین دو ارسال برای یک شماره (ثانیه). */
    private const RESEND_COOLDOWN_SECONDS = 60;

    /** حداکثر تلاش برای هر کد پیش از باطل‌شدن. */
    private const MAX_VERIFY_ATTEMPTS = 5;

    /** سقف ارسال کد در شبانه‌روز برای هر شماره (کنترل هزینهٔ پیامک). */
    private const MAX_SENDS_PER_DAY = 10;

    public function request(Request $request, MessagingManager $messaging): JsonResponse
    {
        $phone = $this->validatedPhone($request);

        if (! $messaging->isAvailable('sms')) {
            return response()->json([
                'success' => false,
                'message' => 'سرویس پیامک فروشگاه فعال نیست؛ فعلاً با رمز عبور وارد شوید.',
                'sms_unavailable' => true,
            ], 503);
        }

        $cooldownKey = 'otp:cooldown:'.$phone;

        if (Cache::has($cooldownKey)) {
            return response()->json([
                'success' => false,
                'message' => 'کد قبلی همین چند لحظه پیش ارسال شده است. لطفاً کمی صبر کنید.',
                'retry_after' => self::RESEND_COOLDOWN_SECONDS,
            ], 429);
        }

        $dailyKey = 'otp:daily:'.$phone;

        if ((int) Cache::get($dailyKey, 0) >= self::MAX_SENDS_PER_DAY) {
            return response()->json([
                'success' => false,
                'message' => 'سقف ارسال کد برای این شماره در امروز پر شده است. فردا دوباره تلاش کنید.',
            ], 429);
        }

        $code = (string) random_int(100000, 999999);

        Cache::put('otp:code:'.$phone, [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addSeconds(self::CODE_TTL_SECONDS)->timestamp,
        ], self::CODE_TTL_SECONDS);

        Cache::put($cooldownKey, true, self::RESEND_COOLDOWN_SECONDS);
        Cache::put($dailyKey, (int) Cache::get($dailyKey, 0) + 1, now()->endOfDay());

        $body = "کد ورود شما به بهرنگ شاپ: {$code}\n"
            .'این کد را در اختیار دیگران نگذارید.';

        $result = $messaging->driver('sms')->send($phone, $body);

        if (! $result->success) {
            Cache::forget('otp:code:'.$phone);

            Log::warning('OTP SMS failed', ['phone' => $phone, 'error' => $result->error]);

            return response()->json([
                'success' => false,
                'message' => 'ارسال پیامک انجام نشد. چند لحظه بعد دوباره تلاش کنید.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'کد تایید به شمارهٔ شما پیامک شد.',
            'expires_in' => self::CODE_TTL_SECONDS,
            'resend_in' => self::RESEND_COOLDOWN_SECONDS,
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $phone = $this->validatedPhone($request);

        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ], [
            'code.required' => 'کد تایید را وارد کنید.',
            'code.digits' => 'کد تایید باید ۶ رقم باشد.',
        ]);

        $cacheKey = 'otp:code:'.$phone;
        $record = Cache::get($cacheKey);

        if (! is_array($record) || ($record['expires_at'] ?? 0) < now()->timestamp) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'message' => 'کد تایید منقضی شده است. کد جدید بگیرید.',
            ], 422);
        }

        $attempts = (int) ($record['attempts'] ?? 0);

        if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'message' => 'تعداد تلاش‌های اشتباه زیاد شد. کد جدید بگیرید.',
            ], 422);
        }

        if (! Hash::check($validated['code'], (string) $record['hash'])) {
            $record['attempts'] = $attempts + 1;

            if ($record['attempts'] >= self::MAX_VERIFY_ATTEMPTS) {
                Cache::forget($cacheKey);

                return response()->json([
                    'success' => false,
                    'message' => 'تعداد تلاش‌های اشتباه زیاد شد. کد جدید بگیرید.',
                ], 422);
            }

            $remaining = max(1, (int) $record['expires_at'] - now()->timestamp);

            Cache::put($cacheKey, $record, $remaining);

            return response()->json([
                'success' => false,
                'message' => 'کد تایید صحیح نیست.',
                'attempts_left' => self::MAX_VERIFY_ATTEMPTS - $record['attempts'],
            ], 422);
        }

        Cache::forget($cacheKey);
        Cache::forget('otp:cooldown:'.$phone);

        [$user, $registered] = $this->resolveUser($phone);

        $token = $user->createToken('behrang-shop')->plainTextToken;

        return response()->json([
            'message' => $registered
                ? 'حساب شما ساخته شد و با موفقیت وارد شدید.'
                : 'ورود با موفقیت انجام شد.',
            'user' => $this->presentUser($user),
            'token' => $token,
            'registered' => $registered,
        ], $registered ? 201 : 200);
    }

    /**
     * شمارهٔ موبایل را نرمال (ارقام فارسی، +۹۸ و ۰۰۹۸ یکسان) و اعتبارسنجی می‌کند
     * و همان را روی درخواست می‌گذارد تا قواعد بعدی روی مقدار نرمال کار کنند.
     */
    private function validatedPhone(Request $request): string
    {
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => PhoneNumber::normalize((string) $request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/'],
        ], [
            'phone.required' => 'شمارهٔ موبایل را وارد کنید.',
            'phone.regex' => 'شمارهٔ موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
        ]);

        return $validated['phone'];
    }

    /**
     * کاربرِ همان شماره را برمی‌گرداند؛ اگر نبود حساب پیامکی می‌سازد.
     *
     * @return array{0: User, 1: bool}
     */
    private function resolveUser(string $phone): array
    {
        $user = User::where('phone', $phone)->orderBy('id')->first();

        if (! $user) {
            $user = User::create([
                'name' => 'کاربر بهرنگ شاپ',
                'phone' => $phone,
                'phone_verified_at' => now(),
            ]);

            return [$user, true];
        }

        if (! $user->phone_verified_at) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        return [$user, false];
    }
}
