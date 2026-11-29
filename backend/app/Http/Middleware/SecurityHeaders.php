<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * هدرهای امنیتی پایه برای همهٔ پاسخ‌ها (وب + API).
 *
 * چرا: این هدرها جلوی حملات رایج مرورگری را می‌گیرند و هزینه‌ای ندارند:
 *   X-Content-Type-Options  از تفسیر MIME اشتباه (اجرای فایل آپلودی) جلوگیری می‌کند
 *   X-Frame-Options         از iframe شدن سایت (clickjacking) جلوگیری می‌کند
 *   Referrer-Policy         آدرس صفحات داخلی را به سایت‌های بیرونی لو نمی‌دهد
 *   Permissions-Policy      دسترسی دوربین/میکروفون/موقعیت را می‌بندد
 *   HSTS                    فقط روی https (وگرنه در توسعه گیج‌کننده است)
 *
 * CSP عمداً تنظیم نشده: فرانت SPA جداست و سیاست دقیق آن باید جداگانه و با
 * آزمون روی سایت واقعی اضافه شود (در بدهی فنی مستند شده است).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($request->isSecure() && (bool) config('app.hsts_enabled', true)) {
            $headers['Strict-Transport-Security'] = 'max-age=15552000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
