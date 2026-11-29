<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureAdminPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
   ->withMiddleware(function (Middleware $middleware): void {
    /*
    |--------------------------------------------------------------------------
    | پروکسی معکوس (استقرار ابری)
    |--------------------------------------------------------------------------
    |
    | روی Railway/Heroku/Docker پشت پروکسی، درخواست با اسکیم `http` به اپ
    | می‌رسد و IP همهٔ کلاینت‌ها آدرس پروکسی دیده می‌شود. بدون اعتماد به
    | هدرهای `X-Forwarded-*`، آدرس‌های مطلق با http ساخته می‌شوند، کوکی
    | secure تشخیص داده نمی‌شود و محدودیت نرخ ورود (rate limit) همهٔ کاربران
    | را یک IP حساب می‌کند. این پلتفرم‌ها IP پروکسی ثابت ندارند و اپ هرگز
    | مستقیم روی اینترنت نیست؛ پس همهٔ پروکسی‌های داخلی مورد اعتمادند.
    |
    */
    $middleware->trustProxies(at: '*');

    $middleware->alias([
        'admin' => AdminMiddleware::class,
        'admin.permission' => EnsureAdminPermission::class,
    ]);

    $middleware->redirectGuestsTo(
        fn (Request $request) => $request->is('api/*')
            ? null
            : '/'
    );
})
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();