# راهنمای استقرار روی Railway (تولید)

> این فایل فقط برای محیط واقعی است. تفاوتش با محیط توسعه: دیسک موقتی، پشت
> پروکسی بودن، نیاز به Cron و Healthcheck، و اجباراً `APP_ENV=production`.
> قاعدهٔ ۱ `AGENTS.md`: در این سند فقط **نام** متغیرها می‌آید، هرگز مقدار.

## ۰) معماری: دو سرویس روی Railway

| سرویس | Root Directory | نوع | خروجی |
|---|---|---|---|
| API | `backend` | PHP (Railpack) | `https://<api-domain>` با پیشوند `/api/v1` |
| سایت | `frontend` | Static / Node | `dist/` با fallback اسپا |

> `railpack.json` در ریشهٔ ریپو فقط `provider: php` را اعلام می‌کند؛ چون اپ
> PHP داخل `backend/` است، **Root Directory هر سرویس باید درست تنظیم شود**
> وگرنه بیلد از ریشه شکست می‌خورد. یک سرویس با ریشهٔ `backend` و یکی با
> ریشهٔ `frontend` بسازید (این همان «دو فایل/دو سرویس» باز در `Start.txt`).

پایگاه داده: پلاگین **MySQL** Railway. متغیرهای پلاگین (`MYSQLHOST`,
`MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`) را در سرویس API
روی `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` نگاشت
کنید و `DB_CONNECTION=mysql` بگذارید.

## ۱) سرویس API — تنظیمات داشبورد

| تنظیم | مقدار |
|---|---|
| Root Directory | `backend` |
| Build | `composer install --no-dev --optimize-autoloader` (پیش‌فرض Railpack) |
| Start Command | `php artisan serve --host 0.0.0.0 --port $PORT` |
| **Pre-Deploy Command** | `php artisan migrate --force && (php artisan storage:link \|\| true) && php artisan optimize` |
| **Healthcheck Path** | `/up` |
| Volume (اجباری) | روی `backend/storage/app/public` — بدون آن با هر دیپلوی همهٔ تصاویر آپلودی می‌پرند |
| Volume (اختیاری) | `backend/storage/logs` |

`storage:link` در Pre-Deploy هر بار تکرار می‌شود چون symlink روی دیسک موقتی
کانتینر است. اگر Volume نبسته‌اید، مسیر جایگزین `GET /storage/{path}` در
`routes/web.php` تصویر را سرو می‌کند (کندتر ولی کار می‌کند).

### متغیرهای محیطی الزامی (فقط نام)

`APP_NAME` · `APP_ENV=production` · `APP_KEY` · `APP_DEBUG=false` ·
`APP_URL` (دامنهٔ API) · `FRONTEND_URL` (دامنهٔ سایت، برای لینک بازیابی رمز) ·
`APP_LOCALE=fa` · `DB_CONNECTION` · `DB_HOST` · `DB_PORT` · `DB_DATABASE` ·
`DB_USERNAME` · `DB_PASSWORD` · `CACHE_STORE=database` · `SESSION_DRIVER=database` ·
`SESSION_SECURE_COOKIE=true` · `FILESYSTEM_DISK=public` ·
`CORS_ALLOWED_ORIGINS=https://<site-domain>` · `LOG_CHANNEL=stderr` ·
`ADMIN_NAME` · `ADMIN_EMAIL` · `ADMIN_PASSWORD` (فقط تا اولین سید؛ بعد پاک شود)

اختیاری بر اساس قابلیت: `COD_MAX_TOTAL` · `COD_FEE` ·
`SANCTUM_EXPIRATION` · `MEDIA_WEBP` · `MEDIA_WEBP_QUALITY` ·
`INVENTORY_LOW_STOCK_THRESHOLD` · `SUPPORT_WEBHOOK_SECRET` · `SMS_*` ·
`TELEGRAM_*` · `BALE_*` · `WHATSAPP_*` · `MAIL_*`

> `trustProxies(at: '*')` در `bootstrap/app.php` اضافه شده تا پشت پروکسی
> Railway، `https` و IP واقعی کلاینت درست تشخیص داده شود (تست:
> `TrustedProxyTest`). آن را حذف نکنید.

### اولین دیپلوی — دستورهای یک‌باره

```bash
php artisan db:seed                 # مدیر + تنظیمات فروشگاه + صفحات رسمی
php artisan products:sync-sales-count --dry-run   # فقط گزارش
php -m | grep -iE 'gd|imagick'      # برای تبدیل WebP لازم است
```

⚠️ بعد از اولین دیپلوی دیگر `db:seed` را اجرا نکنید: `StoreSeeder` محصولات و
دسته‌های نمونه را با `updateOrCreate` **بازنویسی** می‌کند و `AdminUserSeeder`
رمز مدیر را به مقدار `ADMIN_PASSWORD` برمی‌گرداند. برای صفحات رسمی از
`php artisan pages:legal` و برای رمز از پنل استفاده کنید.

## ۲) سرویس سایت — تنظیمات داشبورد

| تنظیم | مقدار |
|---|---|
| Root Directory | `frontend` |
| Build | `npm ci && npm run build` |
| Start Command | `npx serve -s dist -l $PORT` (کلید `-s` = fallback اسپا) |

متغیرهای **زمان build** (Vite مقدارها را در باندل inline می‌کند؛ بعد از تغییر
حتماً Redeploy):

`VITE_API_URL=https://<api-domain>/api/v1` ·
`VITE_SITE_URL=https://<site-domain>` ·
`VITE_GA4_ID` **یا** `VITE_GTM_ID` (فقط یکی)

- بدون `VITE_SITE_URL` فایل `sitemap.xml` ساخته نمی‌شود؛ `robots.txt` و
  `_redirects` همیشه ساخته می‌شوند.
- بدون fallback اسپا، رفرش روی `/products/...` یا `/account` خطای ۴۰۴
  می‌دهد. اگر هاست شما `_redirects` را نمی‌خواند، rewrite «همه مسیرها →
  `/index.html`» را در تنظیمات همان سرویس ثبت کنید.


## ۳) زمان‌بندی (Cron) — اجباری

سه تسک در `routes/console.php` ثبت است: تبریک تولد (هر ۱۵ دقیقه)، آزادسازی
سفارش‌های پرداخت‌نشده (هر ۱۰ دقیقه) و هشدار موجودی کم (روزانه ۰۸:۳۰).

- در Railway یک سرویس از نوع **Cron** با همان ریشهٔ `backend` بسازید،
  زمان‌بندی `* * * * *` و دستور `php artisan schedule:run`.
- بدون این سرویس، **موجودی کالا پس از هر سبد رهاشده قفل می‌ماند** (سفارش
  آنلاین `pending/unpaid` هرگز لغو نمی‌شود).

## ۴) صف

در کد فعلی هیچ Job صفی وجود ندارد (پیام‌ها همگام ارسال می‌شوند)؛ پس
`queue:work` لازم نیست. اگر بعداً ارسال پیام‌ها به صف سپرده شد، یک سرویس
Worker با `php artisan queue:work --tries=3` اضافه کنید.

## ۵) دامنه و امنیت

۱. دامنه را به سرویس سایت (و `api.` را به سرویس API) وصل کنید.
۲. `APP_URL`، `FRONTEND_URL` و `CORS_ALLOWED_ORIGINS` باید **دقیقاً** همان
   دامنه‌های HTTPS باشند (بدون `/` انتهایی).
۳. `SESSION_SECURE_COOKIE=true` و `APP_DEBUG=false`.
۴. `SUPPORT_WEBHOOK_SECRET` تصادفی و طولانی؛ مسیر webhook فقط با HTTPS ثبت شود.
۵. رمز مدیر را بعد از اولین ورود از پنل عوض کنید و `ADMIN_PASSWORD` را از
   متغیرها حذف کنید.
۶. پرداخت آنلاین در production به‌صورت کد بسته است (`config/payment.php`)؛
   تا اتصال درگاه واقعی فقط «پرداخت در محل» کار می‌کند.

## ۶) چک‌لیست تأیید بعد از هر دیپلوی

| # | بررسی | انتظار |
|---|---|---|
| ۱ | `GET https://<api>/up` | `200` |
| ۲ | `GET https://<api>/api/v1/store-settings` | JSON با `payment_online_enabled` |
| ۳ | `php artisan migrate:status` | همهٔ مایگریشن‌ها Ran |
| ۴ | ورود مدیر از پنل | بدون خطا |
| ۵ | آپلود یک تصویر (محصول/بنر) | نمایش از `/storage/...` |
| ۶ | **یک‌بار Redeploy** | تصویر مرحلهٔ ۵ هنوز باز می‌شود (یعنی Volume کار می‌کند) |
| ۷ | `php artisan orders:release-abandoned --dry-run` | فهرست سفارش‌های قدیمی/خالی |
| ۸ | ثبت سفارش COD از موبایل | موفق + موجودی کم می‌شود |
| ۹ | رفرش مستقیم روی `/products` و `/account` | بدون ۴۰۴ |
| ۱۰ | `https://<site>/robots.txt` و (با `VITE_SITE_URL`) `sitemap.xml` | موجود |

## ۷) عیب‌یابی سریع

| نشانه | علت احتمالی | راه‌حل |
|---|---|---|
| تصویرها بعد از هر دیپلوی ۴۰۴ | نبود Volume یا نبود symlink | Volume روی `backend/storage/app/public` + `storage:link` در Pre-Deploy |
| رفرش صفحهٔ عمیق ۴۰۴ | نبود fallback اسپا | `serve -s` یا rewrite به `/index.html` |
| خطای CORS در مرورگر | `CORS_ALLOWED_ORIGINS` ناهم‌تراز | دامنهٔ فرانت را دقیق اضافه کنید و `php artisan config:clear` بزنید |
| همهٔ ورودها «تلاش زیاد» (۴۲۹) | پروکسی تشخیص داده نمی‌شود | `trustProxies` حذف شده؟ (تست `TrustedProxyTest`) |
| موجودی قفل مانده | Cron سرویس نیست | سرویس Cron با `schedule:run` |
| آپلود تصویر خطا/بدون WebP | `gd`/`imagick` نصب نیست | افزونه را فعال کنید یا موقتاً `MEDIA_WEBP=false` |
| ایمیل بازیابی رمز نمی‌آید | SMTP تنظیم نشده (`MAIL_MAILER=log`) | `MAIL_*` را تنظیم کنید |
| رمز مدیر برگشت به قبلی | `db:seed` دوباره اجرا شده | رمز را از پنل عوض کنید؛ سید را تکرار نکنید |
