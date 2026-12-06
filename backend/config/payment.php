<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payment Configuration
    |--------------------------------------------------------------------------
    |
    | Demo payments are enabled by default only in the local environment.
    | Real payment gateways will be configured separately in the future.
    |
    */

    /*
    | در محیط production پرداخت آزمایشی به‌صورت سخت‌گیرانه غیرفعال
    | می‌شود؛ حتی اگر PAYMENT_DEMO_ENABLED=true تنظیم شده باشد.
    */
    'mode' => env('APP_ENV') === 'production'
        ? 'disabled'
        : env(
            'PAYMENT_MODE',
            env('APP_ENV') === 'local' ? 'demo' : 'disabled'
        ),

    'demo_enabled' => env('APP_ENV') === 'production'
        ? false
        : (bool) env(
            'PAYMENT_DEMO_ENABLED',
            env('APP_ENV') === 'local'
        ),

    /*
    |--------------------------------------------------------------------------
    | سقف سفارش «پرداخت در محل» (تومان)
    |--------------------------------------------------------------------------
    |
    | صفر یعنی بدون سقف. سفارش COD هیچ پرداخت اولیه‌ای ندارد؛ برای جلوگیری از
    | ثبت سفارش‌های بسیار بزرگ بدون تضمین پرداخت، مبلغ نهایی از این سقف بیشتر
    | باشد با خطای 422 رد می‌شود. همین عدد در GET /store-settings هم برگردانده
    | می‌شود تا چک‌اوت گزینهٔ COD را غیرفعال و علت را نشان دهد.
    */
    'cod_max_total' => (int) env('COD_MAX_TOTAL', 0),

    /*
    |--------------------------------------------------------------------------
    | کارمزد سفارش «پرداخت در محل» (تومان)
    |--------------------------------------------------------------------------
    |
    | صفر یعنی بدون کارمزد. این مبلغ فقط به سفارش‌های COD اضافه می‌شود، در
    | لحظهٔ ثبت سفارش سمت سرور محاسبه و در ستون `orders.cod_fee` ذخیره می‌شود؛
    | همین عدد در GET /store-settings هم برگردانده می‌شود تا چک‌اوت آن را پیش
    | از ثبت نشان دهد. بررسی سقف COD شامل کارمزد هم هست.
    */
    'cod_fee' => max(0, (int) env('COD_FEE', 0)),

    /*
    |--------------------------------------------------------------------------
    | درگاه‌های پرداخت آنلاین (قابل تعویض)
    |--------------------------------------------------------------------------
    |
    | `gateway` کلید درایور پیش‌فرض است. هر درایور یک کلاس با قرارداد
    | `App\Services\Payments\PaymentGateway` است و در `gateways` ثبت می‌شود.
    |
    | - `manual` (کارت به کارت): تا `PAYMENT_CARD_NUMBER` تنظیم نشود خاموش است.
    | - `fake` (آزمایشی): فقط خارج از production و با `PAYMENT_FAKE_ENABLED=true`.
    |
    | برای افزودن درگاه واقعی (زرین‌پال/آیدی‌پی/…) یک کلاس جدید بنویسید و
    | همین‌جا ردیف `driver` + کلیدهای env آن را اضافه کنید؛ مسیرها، جدول
    | `payments` و رابط کاربری تغییری لازم ندارند.
    |
    */
    'gateway' => env('PAYMENT_GATEWAY', 'manual'),

    'gateways' => [
        'manual' => [
            'driver' => \App\Services\Payments\ManualGateway::class,
            'enabled' => (bool) env('PAYMENT_MANUAL_ENABLED', true),
            'card_number' => env('PAYMENT_CARD_NUMBER', ''),
            'card_holder' => env('PAYMENT_CARD_HOLDER', ''),
            'deadline_minutes' => max(1, (int) env('PAYMENT_MANUAL_DEADLINE_MINUTES', 120)),
        ],

        'fake' => [
            'driver' => \App\Services\Payments\FakeGateway::class,
            /*
             * در production هرگز فعال نمی‌شود؛ حتی اگر این کلید true باشد
             * (بررسی دوم داخل FakeGateway و کنترلر callback انجام می‌شود).
             */
            'enabled' => env('APP_ENV') !== 'production'
                && (bool) env('PAYMENT_FAKE_ENABLED', false),
        ],
    ],
];
