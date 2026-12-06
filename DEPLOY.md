# راهنمای استقرار روی Railway (تولید)

> این فایل فقط برای محیط واقعی است. تفاوتش با محیط توسعه: دیسک موقتی، پشت
> پروکسی بودن، نیاز به Cron و Healthcheck، و اجباراً `APP_ENV=production`.
> قاعدهٔ ۱ `AGENTS.md`: در این سند فقط **نام** متغیرها می‌آید، هرگز مقدار.

## ۰) معماری: دو سرویس روی Railway

| سرویس | Root Directory | نوع | خروجی |
|---|---|---|---|
| API | `backend` | PHP (Railpack) | `https://<api-domain>` با پیشوند `/api/v1` |
| سایت | `frontend` | Static / Node | `dist/` با fallback اسپا |

> `railpack.json` (در ریشهٔ ریپو و در `backend/`) علاوه بر `provider: php`،
> پکیج‌های apt لازم برای بکاپ (`mariadb-client` و `mariadb-client-compat`) را
> هم اعلام می‌کند (جزئیات در §۸). چون اپ PHP داخل `backend/` است،
> **Root Directory هر سرویس باید درست تنظیم شود** وگرنه بیلد از ریشه شکست
> می‌خورد. یک سرویس با ریشهٔ `backend` و یکی با ریشهٔ `frontend` بسازید
> (این همان «دو فایل/دو سرویس» باز در `Start.txt`).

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

> **ورود با پیامک (OTP):** تب پیش‌فرض صفحهٔ ورود پیامک است و بدون تنظیمات پیامک
> کار نمی‌کند. برای فعال‌شدن `SMS_ENABLED=true` + `SMS_API_KEY` + `SMS_SENDER`
> (خط خدماتی/OTP کاوهنگار یا SMS.ir با الگوی تأییدشده) لازم است؛ تا آن زمان
> `POST /auth/otp/request` پاسخ `503` می‌دهد و ورود با رمز عبور مسیر جایگزین است.
> پس از تغییر env حتماً `php artisan config:cache` را اجرا کنید.

> `trustProxies(at: '*')` در `bootstrap/app.php` اضافه شده تا پشت پروکسی
> Railway، `https` و IP واقعی کلاینت درست تشخیص داده شود (تست:
> `TrustedProxyTest`). آن را حذف نکنید.

### اولین دیپلوی — دستورهای یک‌باره

```bash
php artisan db:seed                 # مدیر + تنظیمات فروشگاه + صفحات رسمی
php artisan products:fill-missing --dry-run   # مرور فیلدهای خالی محصولات، بعد بدون --dry-run اجرا کنید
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
سفارش‌های پرداخت‌نشده (هر ۱۰ دقیقه)، هشدار موجودی کم (روزانه ۰۸:۳۰) و بکاپ
خودکار (روزانه ۰۰:۳۰ UTC — بخش ۸).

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
۶. پرداخت آنلاین با لایهٔ درگاه کار می‌کند (`config/payment.php`). بدون درگاه
   بانکی، «کارت به کارت» را با `PAYMENT_CARD_NUMBER` و `PAYMENT_CARD_HOLDER`
   روشن کنید (`PAYMENT_GATEWAY=manual`، مهلت با `PAYMENT_MANUAL_DEADLINE_MINUTES`)
   و بعد از تغییر env یک‌بار `php artisan config:cache` بزنید. بدون شمارهٔ کارت،
   گزینهٔ پرداخت آنلاین در چک‌اوت پنهان می‌ماند و فقط «پرداخت در محل» کار می‌کند.
   درایور آزمایشی (`PAYMENT_FAKE_ENABLED`) در production هرگز فعال نمی‌شود.
۷. پیش از اولین انتشار عمومی و بعد از هر تغییر env:
   `php artisan security:check --strict` — خروجی `0` یعنی چکلیست امنیتی
   (debug، کوکی امن، CORS، کلید بکاپ، کانال هشدار و ...) کامل است.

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
| ۱۱ | `php artisan security:check` | بدون خطا (۰ خطا) |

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

## ۸) بکاپ و بازیابی (مستقل از هاست)

بکاپ‌ها با کامند `backup:run` ساخته می‌شوند و به دیسک مقصد (`config/backup.php`)
می‌روند؛ همین مکانیزم روی Railway و روی هاست لینوکسی بدون تغییر اجرا می‌شود و
خروجی‌ها فایل‌های استاندارد (دامپ SQL + `tar.gz` + `manifest` JSON) هستند.

### راه‌اندازی یک‌باره

۱. `php artisan backup:key` → مقدار را در `BACKUP_ENCRYPTION_KEY` بگذارید (فقط
   env؛ نسخهٔ امن کلید را جدا از سرور نگه دارید — بدون کلید بکاپ رمزگذاری‌شده
   بازیابی نمی‌شود).
۲. مقصد:
   - `BACKUP_DISK=local` (پیش‌فرض): `storage/app/private/backups` — روی دیسک
     موقت کانتینر و **خارج از Volume** است؛ با هر Redeploy پاک می‌شود و فقط
     برای آزمون مناسب است.
   - باکت بیرونی (Cloudflare R2 / B2 / MinIO / AWS S3): `BACKUP_DISK=s3` و
     `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`
     (برای R2: `auto`), `AWS_BUCKET`, `AWS_ENDPOINT`
     (`https://<account-id>.r2.cloudflarestorage.com`) و
     `AWS_USE_PATH_STYLE_ENDPOINT=true`. درایور S3 لاراول به
     `composer require league/flysystem-aws-s3-v3` در `backend/` نیاز دارد؛
     بعد از نصب `composer.json` و `composer.lock` را کامیت و دیپلوی کنید.
   - رمزنگاری اجباری است: بدون `BACKUP_ENCRYPTION_KEY` کامند `backup:run`
     عمداً متوقف می‌شود و هیچ نسخهٔ خامی روی مقصد نمی‌نشیند.
۳. `ALERTS_ENABLED=true` + `TELEGRAM_ENABLED`, `TELEGRAM_BOT_TOKEN`,
   `TELEGRAM_CHAT_ID` تا شکست بکاپ و خطاهای ۵xx هشدار بدهند.
۴. پیش‌نیاز باینری‌های بکاپ روی سرور: `mysqldump`، `mysql` و `tar`. در
   Debian 13 (Trixie) این باینری‌ها در ایمیج پیش‌فرض نیستند؛ در
   `railpack.json` سرویس API پکیج‌های `mariadb-client` (شامل
   `mysqldump`/`mariadb-dump`) و `mariadb-client-compat` (لینک سازگاری
   `mysql`) به `buildAptPackages` و `deploy.aptPackages` اضافه شده‌اند. در
   Railpack برای PHP، ایمیج FrankenPHP هم برای build و هم برای deploy یکی
   است، پس این پکیج‌ها در زمان build نصب می‌شوند و داخل ایمیج نهایی هم
   هستند (نصب دائمی و داخل فرایند build، نه دستی روی کانتینر اجرایی).
   `tar` در پایهٔ Trixie موجود است.
   نکتهٔ TLS (خطای `2026: self-signed certificate in certificate chain`): از
   کلاینت MariaDB 11.4 به بعد اعتبارسنجی گواهی سرور پیش‌فرض روشن است و MySQL
   داخلی Railway گواهی self-signed دارد. روی **هر دو** سرویس API و Cron مقدار
   `BACKUP_MYSQL_CONNECTION_OPTIONS=--ssl-verify-server-cert=OFF` را بگذارید
   (اتصال رمزنگاری‌شده می‌ماند، فقط تأیید گواهی خاموش می‌شود). خالی‌بودن این
   متغیر رفتار قبلی (MySQL محلی با گواهی معتبر) را حفظ می‌کند.

### اجرا و بررسی

- راستی‌آزمایی ابزارها پس از دیپلوی (Railway Shell):
  `mysqldump --version` و `mysql --version` — هر دو باید از `/usr/bin` اجرا
  شوند. اگر «not found» دیدید، یعنی دیپلوی با `railpack.json` جدید انجام
  نشده است (کش بیلد را پاک کنید یا Redeploy بزنید).
- `php artisan backup:run --dry-run` → فقط نمایش فایل‌هایی که ساخته می‌شوند.
- `php artisan backup:run --only=db` یا `--only=files`.
- `php artisan schedule:list` → دیدن تسک روزانهٔ ۰۰:۳۰ UTC.
- خروجی‌ها: `db-*.sql.gz[.enc]`, `files-public-*.tar.gz[.enc]`,
  `manifest-*.json` (شامل `sha256` و اندازهٔ هر فایل).
- اگر آپلود شکست بخورد، فایل رمزنگاری‌شده در `BACKUP_WORK_PATH` می‌ماند و
  نسخه‌های قبلی مقصد چرخش نمی‌شوند؛ پیام خطا مسیر محلی و راهنمای اصلاح
  (متغیرها، مجوز `s3:PutObject`، ساعت سرور، path-style برای R2) را چاپ می‌کند.
- با `--no-upload` نسخه‌های مقصد دست‌نخورده می‌مانند و فایل ساخته‌شده برای
  آپلود دستی باقی می‌ماند.

### بازیابی (روی همین یا سرور جدید)

۱. `php artisan backup:decrypt backups/db-....sql.gz.enc --output=storage/app/restore/db.sql.gz`
۲. `gunzip -c storage/app/restore/db.sql.gz | mysql -u USER -p DBNAME`
۳. `tar -xzf files-public-....tar.gz -C storage/app` (ساختار `public/...` حفظ می‌شود)
۴. `php artisan storage:link` و `php artisan optimize`
۵. اسموک تست: ورود مدیر، یک تصویر محصول، یک سفارش COD و
   `products:sync-sales-count --dry-run`.

### آزمون بازیابی (ماهی یک‌بار یا بعد از هر تغییر مهم)

```
php artisan backup:verify                                        # آخرین db-* روی دیسک مقصد
php artisan backup:verify --file=backups/db-20261129-144311.sql.gz.enc
```

کامند نسخه را رمزگشایی می‌کند، در دیتابیس دورریز `{db}_restore_*` import می‌کند،
فهرست جدول‌ها و تعداد رکورد جدول‌های کلیدی (`orders`, `order_items`, `products`,
`users`, `coupons`) را با تولید مقایسه و دیتابیس موقت را پاک می‌کند. خروجی `0`
یعنی «این بکاپ واقعاً بازیابی می‌شود». با `BACKUP_VERIFY_ENABLED=true` همین آزمون
ماهی یک‌بار (اول هر ماه، ۰۳:۳۰ UTC) اجرا می‌شود و شکستش هشدار تلگرام می‌دهد.

> **آزمون بازیابی ماهانه:** بکاپ آزمایش‌نشده بکاپ نیست. حداقل ماهی یک‌بار دامپ را
> در یک دیتابیس دورریز import کنید و تعداد جدول‌ها/سفارش‌ها را با تولید مقایسه کنید.

