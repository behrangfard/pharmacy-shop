<?php

namespace App\Services\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * هشدار فوری مدیر (خطای سرور، شکست بکاپ) بدون وابستگی به دیتابیس یا پلتفرم.
 *
 * چرا مستقیم و نه MessagingManager: هشدار باید حتی وقتی دیتابیس در دسترس
 * نیست یا خطا داده ارسال شود؛ ثبت پیام در جدول outbound_messages در آن
 * لحظه می‌تواند خودش شکست بخورد. پس فقط یک HTTP به Bot API تلگرام/بله است.
 *
 * برای جلوگیری از سیل پیام، هر هشدار یکتا در بازهٔ `alerts.throttle_minutes`
 * فقط یک‌بار ارسال می‌شود.
 */
class AdminAlertService
{
    /**
     * ارسال متن دلخواه به مدیر؛ خروجی: ارسال شد یا نه (هرگز خطا پرتاب نمی‌کند).
     */
    public function send(string $text, string $dedupeKey = ''): bool
    {
        try {
            if (! config('alerts.enabled', true) || app()->runningUnitTests()) {
                return false;
            }

            $channel = (string) config('alerts.channel', 'telegram');
            $token = trim((string) config("messaging.channels.{$channel}.bot_token"));
            $chatId = trim((string) config("messaging.channels.{$channel}.chat_id"));

            if (! config("messaging.channels.{$channel}.enabled") || $token === '' || $chatId === '') {
                return false;
            }

            $key = 'admin-alert:' . sha1($dedupeKey !== '' ? $dedupeKey : $text);

            if (! Cache::add($key, 1, now()->addMinutes(max(1, (int) config('alerts.throttle_minutes', 10))))) {
                return false;
            }

            $baseUrl = rtrim(
                (string) (config("messaging.channels.{$channel}.api_url") ?: 'https://api.telegram.org'),
                '/'
            );

            $response = Http::timeout(max(3, (int) config('alerts.timeout', 8)))
                ->acceptJson()
                ->asJson()
                ->post($baseUrl . '/bot' . $token . '/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => mb_substr($text, 0, 3800),
                    'disable_web_page_preview' => true,
                ]);

            if (! $response->successful() || $response->json('ok') !== true) {
                Log::warning('ارسال هشدار مدیر ناموفق بود.', ['channel' => $channel, 'status' => $response->status()]);

                return false;
            }

            return true;
        } catch (Throwable $exception) {
            Log::warning('خطا در ارسال هشدار مدیر: ' . $exception->getMessage());

            return false;
        }
    }

    /**
     * هشدار خطای غیرمنتظره (خطاهای ۵xx و خطاهای محیط اجرا).
     */
    public function reportException(Throwable $exception): bool
    {
        if (! $this->shouldReport($exception)) {
            return false;
        }

        $message = trim((string) $exception->getMessage());
        $context = app()->runningInConsole()
            ? 'اجرای کنسول'
            : request()->method() . ' /' . ltrim(request()->path(), '/');

        return $this->send(implode("\n", [
            '🚨 خطای سرور (' . config('alerts.environment') . ')',
            'نوع: ' . $exception::class,
            'پیام: ' . mb_substr($message !== '' ? $message : '—', 0, 400),
            'محل: ' . $context,
            'فایل: ' . basename($exception->getFile()) . ':' . $exception->getLine(),
        ]), 'exception:' . $exception::class . ':' . $exception->getLine() . ':' . mb_substr($message, 0, 120));
    }

    /**
     * خطاهای عادی کاربر (اعتبارسنجی، ۴۰۴، احراز هویت) هشدار نمی‌خواهند.
     */
    private function shouldReport(Throwable $exception): bool
    {
        if (app()->runningUnitTests() || ! config('alerts.enabled', true)) {
            return false;
        }

        foreach ([
            ValidationException::class,
            AuthenticationException::class,
            AuthorizationException::class,
            ModelNotFoundException::class,
            NotFoundHttpException::class,
            MethodNotAllowedHttpException::class,
            TooManyRequestsHttpException::class,
        ] as $ignored) {
            if ($exception instanceof $ignored) {
                return false;
            }
        }

        return ! ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500);
    }
}
