<?php

/*
|--------------------------------------------------------------------------
| هشدار فوری مدیر (خطای سرور / شکست بکاپ)
|--------------------------------------------------------------------------
|
| این هشدارها مستقل از Railway و هر سرویس لاگ پلتفرمی کار می‌کنند: پیام
| مستقیم به Bot API تلگرام (یا بله) می‌رود و نیازی به پایگاه‌داده ندارد؛
| بنابراین حتی وقتی دیتابیس یا صف خراب است هم تلاش می‌شود ارسال شود.
|
| اطلاعت اتصال همان کانال موجود در config/messaging.php است
| (TELEGRAM_ENABLED / TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID).
|
| `throttle_minutes` جلوی سیل پیام در خطای تکرارشونده را می‌گیرد: هشدار
| یکسان (بر اساس کلید یکتا) در این بازه یک‌بار ارسال می‌شود.
|
*/

return [
    'enabled' => (bool) env('ALERTS_ENABLED', true),

    // telegram | bale
    'channel' => env('ALERTS_CHANNEL', 'telegram'),

    'throttle_minutes' => max(1, (int) env('ALERTS_THROTTLE_MINUTES', 10)),

    'timeout' => max(3, (int) env('ALERTS_TIMEOUT', 8)),

    // نام محیط در متن هشدار (برای تفکیک staging از production)
    'environment' => env('APP_ENV', 'production'),
];
