# استقرار روی هاست ایرانی — توصیهٔ نهایی

> پاسخ کوتاه: **VPS ایرانی (مجازی‌سازی KVM)، ۲ هستهٔ CPU / ۴ گیگ رم /
> ۸۰ گیگ NVMe، Ubuntu 24.04، Nginx + PHP 8.4-FPM + MySQL 8، SSL رایگان،
> کران و بکاپ روزانه.** هاست اشتراکی (cPanel) فقط برای «راه‌اندازی موقت و
> تست» با محدودیت‌های بخش ۱۱ قابل قبول است، نه برای فروشگاه واقعی.

---

> **دنبال «چه بخرم و با چه عددی» هستید؟** سند `HOSTING_PURCHASE_GUIDE.md`
> برگهٔ خرید است (رم/CPU/دیسک با محاسبه، سه پلن، امکانات اجباری قرارداد،
> ذخیرهٔ عکس و ویدیو، پهنای باند و سؤال‌های فروشنده). این سند برای «بعد از
> خرید و نصب» است.

## ۱) چرا VPS و نه هاست اشتراکی؟ (با شاهد از کد خودِ پروژه)

| نیاز پروژه | شاهد در کد | هاست اشتراکی | VPS |
|---|---|---|---|
| بکاپ خودکار دیتابیس | `DatabaseDumper.php:67` از **`mysqldump`** استفاده می‌کند | ❌ `exec`/`proc_open` معمولاً بسته است | ✅ |
| آزمون بازیابی بکاپ | `RestoreVerifier.php:224` دستور `CREATE DATABASE` می‌زند | ❌ کاربر اشتراکی این مجوز را ندارد | ✅ |
| آپلود ویدیو تا **۱۰MB** (نوار اطلاع‌رسانی) و بنر تا ۵MB | `AdminAnnouncementBarController.php:156`، `AdminBannerController.php:397` | ⚠️ سقف‌های پایین و متغیر | ✅ |
| تبدیل خودکار تصاویر به WebP (CPU + GD/Imagick) | `App\Support\WebpConverter` | ⚠️ کند/محدود | ✅ |
| OPcache، کش HTTP، هدرهای امنیتی | — | ⚠️ محدود | ✅ |
| کرانِ هر دقیقه (`schedule:run`) | `routes/console.php` | ✅ (معمولاً هست) | ✅ |
| SSH، Composer، `artisan`، رول‌بک سریع | — | ❌ معمولاً نه | ✅ |
| صف آینده (پیامک انبوه/خبرنامه) | فعلاً Job ندارد | ❌ | ✅ (supervisor) |

**نتیجه:** تنها چیزی که هاست اشتراکی را غیرممکن می‌کند «بکاپ واقعی» و
«آزادی اجرای دستور» است؛ بقیه فقط کندتر می‌شود.

---

## ۲) مشخصات سرور (چه بگیریم)

| مشخصه | حداقل | **پیشنهاد** | چرا |
|---|---|---|---|
| CPU | ۱ هسته | **۲ هسته** | PHP-FPM + MySQL + تبدیل WebP هم‌زمان |
| RAM | ۲GB (+۲GB swap) | **۴GB** | `innodb_buffer_pool` ۱G + ۵ وورکر PHP + بیلد |
| دیسک | ۴۰GB SSD | **۸۰GB NVMe** | تصاویر/ویدیو + ۷ نسخه بکاپ (بخش ۹) |
| مجازی‌سازی | — | **KVM** | OpenVZ برای MySQL/IO مشکل‌ساز است |
| شبکه | IPv4 اختصاصی | IPv4 + IPv6 | SSL و HTTPS پایدار |
| موقعیت | — | **ایران (تهران)** | تأخیر ۱۰–۳۰ms برای مشتری ایرانی؛ SMS و بانک‌های داخلی در دسترس |
| بکاپ سرویس‌دهنده | — | Snapshot روزانه | لایهٔ دوم ایمنی |
| پهنای باند | ۱ ترابایت/ماه | نامحدود یا ≥۲TB | تصاویر محصول + ویدیو |

> اگر مشتری خارج از ایران هم مهم است: **ArvanCloud CDN** جلوی سرور بگذارید
> (نه Cloudflare؛ از ایران کند/مشکل‌دار است) تا فایل‌های `assets/` و تصاویر
> از لبه سرو شوند.

**تخمین منابع برای این پروژه:** ۵۰۰ محصول × ۳ تصویر × ۲۵۰KB ≈ ۳۷۵MB، بنرها
و ویدیوها ≈ ۱–۲GB، دیتابیس < ۲۰۰MB. یعنی ۸۰GB برای یک سال بسیار راحت است.

---

## ۳) نرم‌افزارها (نسخه‌های دقیق)

```bash
# Ubuntu 24.04 LTS
apt install -y nginx mysql-server \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-gd php8.4-zip php8.4-bcmath php8.4-intl \
  certbot python3-certbot-nginx git unzip rsync ufw fail2ban
```

- **Composer 2** (نصب‌شده روی سرور) و **Node 22** فقط اگر بیلد فرانت را روی
  سرور می‌خواهید؛ در غیر این صورت **بیلد محلی + آپلود `dist`** (کم‌مصرف‌تر).
- `gd` لازم است (تبدیل WebP)؛ اگر `imagick` هم نصب شد، کیفیت بهتری می‌دهد.
- Redis **لازم نیست** (`CACHE_STORE`/`SESSION_DRIVER`/`QUEUE_CONNECTION` =
  `database`) و هیچ Job صفی در کد نیست.
- `storage:link` **اجباری نیست** (`routes/web.php:29` مسیر `/storage/{path}`
  را خودش سرو می‌کند) ولی برای سرعت، symlink بزنید تا Nginx فایل را مستقیم
  بدهد.

---

## ۴) معماری توصیه‌شده: دو ساب‌دامین روی یک سرور (بدون تغییر کد)

```
shop.example.ir   →  فایل‌های استاتیک SPA  (frontend/dist)
api.example.ir    →  Laravel (backend/public)
```

- بیلد فرانت با: `VITE_API_URL=https://api.example.ir/api/v1`
  (بدون این، پیش‌فرض `127.0.0.1:8000` می‌ماند و سایت در پروداکشن به API
  نمی‌رسد — `utils/apiOrigin.ts:12`).
- env بک‌اند: `APP_URL=https://api.example.ir`،
  `FRONTEND_URL=https://shop.example.ir`،
  `CORS_ALLOWED_ORIGINS=https://shop.example.ir`.
- تصاویر از `https://api.example.ir/storage/...` می‌آیند؛ کد همین را از
  `API_ORIGIN` می‌سازد و نیازی به تغییر ندارد.
- چرا این گزینه؟ **صفر تغییر کد**، کانفیگ استاندارد لاراول، دیپلوی مستقل
  فرانت و بک‌اند، و عیب‌یابی ساده‌تر (`curl` روی هر دامنه جدا).

> گزینهٔ جایگزین «یک دامنه» (`/api` و `/storage` با `fastcgi` سفارشی) هم ممکن
> است ولی کانفیگ حساس‌تری دارد و اگر لازم شد، جداگانه اضافه می‌کنم.

---

## ۵) کانفیگ آمادهٔ Nginx

مسیرها را با مسیر واقعی خودتان عوض کنید (اینجا `/var/www/behrang`).

```nginx
# /etc/nginx/sites-available/shop  →  سایت (SPA)
server {
    listen 80;
    server_name shop.example.ir;
    root /var/www/behrang/frontend-dist;
    index index.html;
    client_max_body_size 16m;

    add_header X-Content-Type-Options nosniff always;
    add_header X-Frame-Options SAMEORIGIN always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    # سرویس‌ورکر و manifest هرگز کش طولانی نشوند
    location = /sw.js                { add_header Cache-Control "no-cache"; }
    location = /manifest.webmanifest { add_header Cache-Control "no-cache"; }

    location ~* \.(js|css|woff2|png|jpg|jpeg|webp|svg|ico)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    location / { try_files $uri $uri/ /index.html; }
}

# /etc/nginx/sites-available/api  →  بک‌اند (Laravel)
server {
    listen 80;
    server_name api.example.ir;
    root /var/www/behrang/backend/public;
    index index.php;
    client_max_body_size 16m;

    add_header X-Content-Type-Options nosniff always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_read_timeout 60s;
    }

    # فایل‌های آپلودی مستقیم توسط Nginx (سریع‌تر از مسیر PHP)
    location /storage/ {
        alias /var/www/behrang/backend/storage/app/public/;
        expires 30d;
        add_header Cache-Control "public";
        access_log off;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

سپس:

```bash
ln -s /etc/nginx/sites-available/shop /etc/nginx/sites-enabled/
ln -s /etc/nginx/sites-available/api  /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
certbot --nginx -d shop.example.ir -d api.example.ir   # SSL رایگان + ریدایرکت HTTPS
```

---

## ۶) تنظیمات PHP (این‌ها را حتماً عوض کنید)

`/etc/php/8.4/fpm/php.ini`:

```ini
upload_max_filesize = 12M
post_max_size = 16M
memory_limit = 256M
max_execution_time = 60
max_input_vars = 3000
expose_php = Off
opcache.enable = 1
opcache.memory_consumption = 128
opcache.validate_timestamps = 1
opcache.revalidate_freq = 2
```

`/etc/php/8.4/fpm/pool.d/www.conf` (با ۴GB رم):

```ini
pm = dynamic
pm.max_children = 10
pm.start_servers = 3
pm.min_spare_servers = 2
pm.max_spare_servers = 5
```

بعد از هر تغییر: `systemctl restart php8.4-fpm`.

---

## ۷) MySQL

```sql
CREATE DATABASE behrang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'behrang'@'localhost' IDENTIFIED BY '<رمز-قوی>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES,
      LOCK TABLES ON behrang.* TO 'behrang'@'localhost';
FLUSH PRIVILEGES;
```

> آزمون بازیابی بکاپ (`backup:verify`) نیاز به مجوز ساخت/حذف دیتابیس موقت
> دارد؛ روی VPS با `sudo` اجرا کنید یا کاربر را در گروه دسترسی‌های لازم
> بگذارید. روی هاست اشتراکی همین یک مورد ممکن نیست.

`/etc/mysql/mysql.conf.d/mysqld.cnf`:

```ini
innodb_buffer_pool_size = 1G
innodb_flush_log_at_trx_commit = 2
max_connections = 60
```

---

## ۸) کران (اجباری — بدون این موجودی سفارش‌های رهاشده قفل می‌ماند)

```cron
* * * * * cd /var/www/behrang/backend && /usr/bin/php8.4 artisan schedule:run >> /var/log/behrang-cron.log 2>&1
```

کارهایی که این یک خط اجرا می‌کند (`routes/console.php`): `birthday:greetings`
(هر ۱۵ دقیقه)، `orders:release-abandoned` (هر ۱۰ دقیقه)،
`inventory:notify-low-stock` (روزانه ۸:۳۰)، `backup:run` (روزانه ۴:۰۰ تهران)،
`backup:verify` (ماهی یک‌بار).

---

## ۹) مراحل استقرار (Runbook)

### الف) روی کامپیوتر خودتان — بیلد فرانت

```powershell
cd frontend
$env:VITE_API_URL="https://api.example.ir/api/v1"; npm run build
# پوشهٔ dist را با rsync/scp به /var/www/behrang/frontend-dist منتقل کنید
```

> **نکتهٔ SEO:** اگر `VITE_SITE_URL=https://shop.example.ir` را هم قبل از
> بیلد ست کنید، `robots.txt` و `sitemap.xml` با دامنهٔ درست ساخته می‌شوند
> (اسکریپت `scripts/generate-sitemap.mjs`). فایل `dist/_redirects` که تولید
> می‌شود مخصوص Netlify است و روی Nginx نادیده گرفته می‌شود — ضرری ندارد.

### ب) روی سرور — بک‌اند

```bash
cd /var/www/behrang
git clone <repo> .                 # یا آپلود با rsync/scp
cd backend
composer install --no-dev --optimize-autoloader
cp .env.example .env
php8.4 artisan key:generate
php8.4 artisan migrate --force
php8.4 artisan storage:link                       # اختیاری ولی توصیه‌شده
php8.4 artisan pages:legal                        # صفحات رسمی فروشگاه
php8.4 artisan db:seed --class=AdminUserSeeder    # با ADMIN_NAME/EMAIL/PASSWORD
php8.4 artisan products:fill-missing --dry-run    # مرور فیلدهای خالی محصولات؛ بعد بدون --dry-run
php8.4 artisan config:cache && php8.4 artisan route:cache && php8.4 artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
php8.4 artisan security:check                     # بررسی تنظیمات امنیتی تولید
```

### ج) بعد از هر دیپلوی

```bash
cd /var/www/behrang/backend && git pull && composer install --no-dev \
  && php8.4 artisan migrate --force && php8.4 artisan optimize:clear \
  && php8.4 artisan config:cache && php8.4 artisan route:cache \
  && systemctl reload php8.4-fpm && systemctl reload nginx
```

---

## ۹.۵) نصب و آپدیت خودکار (اسکریپت آماده)

اگر نمی‌خواهید دستورهای بخش‌های ۳ تا ۹ را تک‌تک بزنید:

```bash
# روی سرور تازهٔ Ubuntu 24.04 — اول Snapshot بگیر
git clone <repo> /tmp/behrang && sudo bash /tmp/behrang/scripts/vps-install.sh
```

یا اگر کد را در `/var/www/behrang` گذاشته‌اید:

```bash
cd /var/www/behrang && sudo bash scripts/vps-install.sh
```

**چه می‌کند:** نصب بسته‌ها (Nginx، PHP 8.4 از PPA، MySQL 8، Composer، certbot)،
تنظیم `php.ini` (آپلود ۱۲MB) و PHP-FPM/MySQL بر اساس رم سرور، ساخت دیتابیس و
کاربر (برای `localhost` و `127.0.0.1` + تست اتصال واقعی با همان مشخصات `.env`)،
دو کانفیگ Nginx (`shop.` = SPA و `api.` = Laravel با `alias /storage/`)،
کران هر دقیقه + **logrotate** برای لاگ کران، فایروال (با **تشخیص پورت واقعی SSH**
پیش از فعال‌سازی) + fail2ban، ساخت `.env` تولید، `composer install` (اجباری با
`php8.4`)، `key:generate` فقط اگر `APP_KEY` خالی باشد، `backup:key`،
`migrate --force`، `storage:link`، `pages:legal`، ساخت حساب مدیر، کش تولید و در
صورت آماده‌بودن DNS نصب SSL.

**ایمنی و ورودی‌ها:** دامنه‌ها/ایمیل/نام دیتابیس/کاربر با الگوی دقیق اعتبارسنجی
می‌شوند (جلوگیری از تزریق SQL و خرابی کانفیگ) و از نام‌های رزرو MySQL مثل `mysql`
رد می‌شوند؛ رمزها کوتیشن/بک‌اسلش‌شان حذف و طولشان بررسی می‌شود. `.env` با
`root:www-data` و مود `640` ذخیره می‌شود تا فقط PHP-FPM بخواند؛ نسخه‌های پشتیبان
`.env.bak-*` مود `600` می‌گیرند.

**اجرای دوباره:** اگر `.env` وجود داشته باشد اسکریپت **متوقف می‌شود**؛ برای
بازپیکربندی باید صریحاً `--force` بدهید. در این حالت `.env` پشتیبان‌گیری می‌شود،
مقادیرش به‌روز می‌شوند ولی **`APP_KEY` هرگز بازتولید نمی‌شود** (وگرنه نشست‌ها و
داده‌های رمزنگاری‌شده از دست می‌روند). `--help` راهنما را نشان می‌دهد.

**چه نمی‌کند:** خرید دامنه/DNS و بیلد فرانت. رمزها **هنگام اجرا** پرسیده می‌شوند و
فقط در `.env` سرور می‌مانند (طبق قاعدهٔ ۱، در سند/چت نوشته نمی‌شوند). ارسال ایمیل
هم نیاز به پر کردن `MAIL_*` دارد (پیش‌فرض `MAIL_MAILER=log` است و ایمیلی
نمی‌فرستد؛ بازیابی رمز و هشدار موجودی به آن وابسته‌اند).

**Queue:** کد پروژه هیچ Job صفی ندارد (`ShouldQueue`/`dispatch` وجود ندارد)، پس
سرویس worker لازم نیست و `QUEUE_CONNECTION=database` فقط برای آینده مانده است.

**آپدیت بعدی:**

```bash
sudo bash scripts/vps-update.sh
```

اسکریپت آپدیت هم composer را با `php8.4` اجرا می‌کند، `APP_KEY` را دست نمی‌زند و
پس از migrate مجوز `.env` را دوباره `640` می‌کند. هر دو اسکریپت idempotent هستند و
پایان‌خط‌شان با `.gitattributes` روی `lf` قفل شده است؛ اگر «bad interpreter» دیدید
یعنی فایل با CRLF منتقل شده: `sed -i 's/\r$//' scripts/*.sh`.


---

## ۱۰) env پروداکشن (فقط نام کلیدها — مقادیر را در چت/سند نگذارید)

| کلید | مقدار لازم |
|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | `https://api.example.ir` |
| `FRONTEND_URL` | `https://shop.example.ir` (لینک بازیابی رمز از همین ساخته می‌شود) |
| `CORS_ALLOWED_ORIGINS` | `https://shop.example.ir` |
| `DB_CONNECTION`/`DB_HOST`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` | `mysql` / `127.0.0.1` / `behrang` / … |
| `SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION` | `database` (پیش‌فرض، بدون Redis) |
| `SANCTUM_EXPIRATION` | مثلاً `43200` (۳۰ روز) |
| `COD_MAX_TOTAL` | سقف مبلغ پرداخت در محل (۰ = بی‌سقف) |
| `SMS_DRIVER`/`SMS_API_KEY`/`SMS_SENDER` | `kavenegar` یا `smsir` (داخلی) |
| `TELEGRAM_*` یا `BALE_*` | هشدار خطا/بکاپ (بله گزینهٔ ایرانی است) |
| `MAIL_*` | SMTP هاست یا سرویس ایمیل ایرانی (برای بازیابی رمز) |
| `BACKUP_ENABLED`/`BACKUP_DISK`/`BACKUP_KEEP_DB`/`BACKUP_KEEP_FILES`/`BACKUP_ENCRYPTION_KEY` | بکاپ (بخش ۱۱) |
| `ALERTS_ENABLED`/`ALERTS_CHANNEL` | هشدار شکست بکاپ |
| `MEDIA_WEBP`/`MEDIA_WEBP_QUALITY` | تبدیل تصاویر (با `gd` فعال) |
| `INVENTORY_LOW_STOCK_THRESHOLD` | آستانهٔ هشدار موجودی |

---

## ۱۱) بکاپ واقعی (مزیت اصلی VPS)

```bash
# لایهٔ اول: روی خود سرور
BACKUP_ENABLED=true
BACKUP_DISK=local
BACKUP_KEEP_DB=7
BACKUP_KEEP_FILES=3
BACKUP_ENCRYPTION_KEY=        # با «php8.4 artisan backup:key» بسازید

# لایهٔ دوم: offsite روی فضای ابری S3-سازگار ایرانی
BACKUP_DISK=s3
AWS_ENDPOINT=<endpoint سرویس>
AWS_BUCKET=<نام باکت>
AWS_ACCESS_KEY_ID= / AWS_SECRET_ACCESS_KEY=
```

- `backup:run` روزانه ۴:۰۰ تهران دیتابیس + `storage/app/public` را
  رمزنگاری‌شده می‌سازد (`DatabaseDumper` + `FileArchiver`) و نسخه‌های قدیمی
  را می‌چرخاند (`BACKUP_KEEP_*`).
- `backup:verify` ماهی یک‌بار (یا دستی) بکاپ را import و با دادهٔ زنده مقایسه
  می‌کند — **فقط روی VPS کار می‌کند** (`CREATE DATABASE` لازم دارد).
- اگر S3 ندارید، لایهٔ دوم را با `rsync` شبانه به سرور/کامپیوتر دیگری بزنید.
- هشدار شکست را با `ALERTS_ENABLED=true` روشن کنید (تلگرام یا بله).
- بازیابی اضطراری: `php8.4 artisan backup:decrypt` + import دستی (بخش ۸ سند
  `DEPLOY.md`).

---

## ۱۲) امنیت و نگهداری

```bash
ufw allow OpenSSH && ufw allow 'Nginx Full' && ufw enable
# ورود با کلید SSH و غیرفعال‌کردن ورود با رمز در /etc/ssh/sshd_config
systemctl enable --now fail2ban
```

- ماهی یک‌بار: `apt update && apt upgrade`، `composer audit` و
  `php8.4 artisan security:check`.
- لاگ: `LOG_CHANNEL=stack` و `LOG_DAILY_DAYS=14`؛ لاگ‌های Nginx را با
  `logrotate` بچرخانید تا دیسک پر نشود.
- مانیتورینگ ساده: هر ۵ دقیقه
  `curl -fsS https://api.example.ir/api/v1/store-settings > /dev/null`
  با `systemd timer`؛ خطا → هشدار تلگرام/بله.
- بعد از هر تغییر در env حتماً `php8.4 artisan config:cache` را دوباره بزنید.

---

## ۱۳) اگر مجبور شدید هاست اشتراکی بگیرید

حداقل‌های قابل قبول (وگرنه سایت نصفه کار می‌کند):

1. **PHP 8.4** + افزونه‌های بخش ۳ (اگر ۸.۳ بود، اول سازگاری سنجیده شود).
2. `upload_max_filesize=12M` و `post_max_size=16M` (سقف ویدیو ۱۰MB است).
3. تعریف کران `schedule:run` از پنل cPanel.
4. `exec`/`proc_open` باز باشد؛ وگرنه `BACKUP_ENABLED=false` و بکاپ دستی از
   پنل هاست/phpMyAdmin (و `backup:verify` فراموش شود).
5. SSH/ترمینال برای `composer install` و `artisan migrate` (مهاجرت دستی با
   phpMyAdmin ریسک بالاست).
6. چیدمان: `api.` برای بک‌اند و `dist` در ریشهٔ دامنهٔ اصلی + `.htaccess` با
   `RewriteRule . /index.html [L]` برای مسیرهای SPA.
7. HTTPS فعال (PWA و کوکی امن بدون آن کار نمی‌کند).

---

## ۱۴) چه چیزی از فروشنده بپرسید (چک‌لیست خرید)

- مجازی‌سازی **KVM** است یا OpenVZ؟
- IPv4 اختصاصی + امکان Snapshot روزانه؟
- دسترسی **root/SSH** کامل و امکان نصب PHP 8.4؟
- اجازهٔ **کران هر دقیقه** و ترافیک خروجی (outbound) به
  `api.kavenegar.com` / `api.telegram.org` / سرویس بله؟
- SSL رایگان (Let's Encrypt) و ریدایرکت HTTPS؟
- سیاست مصرف منابع (CPU steal)، SLA و پشتیبانی فارسی؟
- فضای ابری S3-سازگار برای `BACKUP_DISK=s3` (یا بکاپ خارج از سرور)؟

---

## ۱۵) مقیاس و هزینه

| مرحله | ترافیک تخمینی | منابع |
|---|---|---|
| راه‌اندازی | تا ۵۰۰ بازدید/روز، ۵۰۰ محصول | ۲ هسته / ۴GB / ۸۰GB |
| رشد | تا ~۵٬۰۰۰ بازدید/روز | همان سرور + CDN (ArvanCloud) |
| پرفروش | بیشتر | ۴ هسته / ۸GB + MySQL جداگانه یا Redis/صف |

- دامنهٔ **`.ir`** به مدارک هویتی نیاز دارد (حقیقی/حقوقی) و ثبتش چند روز
  کاری است → زودتر شروع کنید.
- هزینهٔ VPS ایرانی با این مشخصات معمولاً کمتر از سرویس ابری خارجی معادل
  است و تأخیر برای مشتری ایرانی بهتر.

---

## ۱۶) خلاصهٔ تصمیم

| سؤال | جواب |
|---|---|
| هاست اشتراکی کافی است؟ | برای تست بله؛ برای فروشگاه واقعی نه (بکاپ، آپلود، اجرای دستور) |
| بهترین انتخاب | **VPS ایرانی KVM: ۲ هسته / ۴GB / ۸۰GB NVMe** |
| سیستم‌عامل و نسخه‌ها | Ubuntu 24.04 + Nginx + PHP 8.4-FPM + MySQL 8 |
| چیدمان | دو ساب‌دامین: `shop.` (SPA) + `api.` (Laravel) |
| تغییر کد لازم؟ | **هیچ** — فقط بیلد با `VITE_API_URL` درست |
| Redis / صف / worker؟ | لازم نیست |
| بکاپ | روزانه رمزنگاری‌شده + offsite S3 ایرانی + آزمون ماهانه |
| کارهای یک‌باره | `migrate --force`، `pages:legal`، `AdminUserSeeder`، `security:check` |
| کران | `* * * * * php8.4 artisan schedule:run` (اجباری) |



