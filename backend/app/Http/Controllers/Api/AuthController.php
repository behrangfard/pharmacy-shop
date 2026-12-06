<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Messaging\Support\PhoneNumber;
use App\Support\PresentsAuthUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use PresentsAuthUser;

    /** حداکثر تلاش ناموفق ورود پیش از قفل موقت حساب. */
    private const MAX_LOGIN_ATTEMPTS = 5;

    /** مدت قفل حساب پس از تلاش‌های ناموفق (ثانیه). */
    private const LOGIN_LOCKOUT_SECONDS = 900;
    public function register(Request $request)
    {
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => PhoneNumber::normalize((string) $request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^09\d{9}$/', 'unique:users,phone'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        $token = $user->createToken('behrang-shop')->plainTextToken;

        return response()->json([
            'message' => 'ثبت‌نام با موفقیت انجام شد.',
            'user' => $this->presentUser($user),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->loginThrottleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            return response()->json([
                'success' => false,
                'message' => 'تعداد تلاش‌های ناموفق زیاد است. لطفاً ۱۵ دقیقه بعد دوباره تلاش کنید.',
                'retry_after' => RateLimiter::availableIn($throttleKey),
            ], 429);
        }

        $user = User::where('email', $validated['email'])->first();

        if (
            ! $user ||
            ! Hash::check(
                $validated['password'],
                $user->password
            )
        ) {
            RateLimiter::hit($throttleKey, self::LOGIN_LOCKOUT_SECONDS);

            throw ValidationException::withMessages([
                'email' => ['ایمیل یا رمز عبور صحیح نیست.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        $token = $user->createToken('behrang-shop')->plainTextToken;

        return response()->json([
            'message' => 'ورود با موفقیت انجام شد.',
            'user' => $this->presentUser($user),
            'token' => $token,
        ]);
    }

    /**
     * کلید شمارش تلاش‌های ناموفق ورود (ایمیل + IP).
     */
    private function loginThrottleKey(Request $request): string
    {
        return 'login:'.Str::lower((string) $request->input('email')).'|'.$request->ip();
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->presentUser($request->user()),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        if ($request->filled('phone')) {
            $request->merge([
                'phone' => PhoneNumber::normalize((string) $request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email,'.$user->id,
            ],
            // شمارهٔ موبایل شناسهٔ ورود پیامکی است، پس باید یکتا بماند.
            'phone' => [
                'nullable',
                'string',
                'regex:/^09\d{9}$/',
                'unique:users,phone,'.$user->id,
            ],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'birthday_greeting_opt_out' => ['nullable', 'boolean'],
        ]);

        $data = ['name' => $validated['name']];

        // حساب ساخته‌شده با پیامک لازم نیست ایمیل داشته باشد.
        if (array_key_exists('email', $validated)) {
            $data['email'] = $validated['email'];
        }

        foreach (['phone', 'birth_date'] as $field) {
            if (array_key_exists($field, $validated)) {
                $data[$field] = $validated[$field];
            }
        }

        if (array_key_exists('birthday_greeting_opt_out', $validated)) {
            $data['birthday_greeting_opt_out'] = (bool) $validated['birthday_greeting_opt_out'];
        }

        $user->update($data);

        return response()->json([
            'success' => true,
            'message' => 'اطلاعات حساب با موفقیت به‌روزرسانی شد.',
            'user' => $this->presentUser($user->fresh()),
        ]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();

        // حساب ساخته‌شده با پیامک رمز ندارد؛ اولین رمز بدون «رمز فعلی» ثبت می‌شود.
        $hasPassword = $user->password !== null;

        $validated = $request->validate([
            'current_password' => [$hasPassword ? 'required' : 'nullable', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($hasPassword && ! Hash::check(
            (string) ($validated['current_password'] ?? ''),
            $user->password
        )) {
            throw ValidationException::withMessages([
                'current_password' => [
                    'رمز عبور فعلی صحیح نیست.',
                ],
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'رمز عبور با موفقیت تغییر کرد.',
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'با موفقیت خارج شدید.',
        ]);
    }

}
