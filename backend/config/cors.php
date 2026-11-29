<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    /*
    | در محیط تولید باید دامنه‌ی واقعی فرانت‌اند در متغیر
    | CORS_ALLOWED_ORIGINS (با کاما جدا شده) تنظیم شود؛
    | در غیر این صورت فقط دامنه‌های توسعه محلی مجاز هستند.
    */
    'allowed_origins' => array_values(array_unique(array_filter(array_merge(
        array_map(
            'trim',
            explode(',', (string) env(
                'CORS_ALLOWED_ORIGINS',
                'http://localhost:5173,http://localhost:4173'
            ))
        ),
        // دامنهٔ فرانت همیشه مجاز است تا یک env فراموش‌شده سایت را از کار نیندازد.
        [rtrim((string) env('FRONTEND_URL', ''), '/')]
    )))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 86400,

    'supports_credentials' => false,

];
