#!/usr/bin/env bash
#
# نصب یک‌بارهٔ «بهرنگ شاپ» روی سرور تازهٔ Ubuntu 24.04
#
#   sudo bash scripts/vps-install.sh             نصب تازه
#   sudo bash scripts/vps-install.sh --force     بازپیکربندی نصب موجود (APP_KEY حفظ می‌شود)
#   sudo bash scripts/vps-install.sh --help
#
# چه کاری می‌کند:
#   ۱) Nginx + PHP 8.4-FPM (PPA) + MySQL 8 + Composer + certbot
#   ۲) تنظیم php.ini (آپلود ۱۲MB) و PHP-FPM/MySQL بر اساس رم سرور
#   ۳) ساخت دیتابیس و کاربر (برای 127.0.0.1 و localhost) + تست اتصال واقعی
#   ۴) دو کانفیگ Nginx: سایت (SPA) و API (Laravel با alias /storage/)
#   ۵) کران هر دقیقه + logrotate + فایروال (با تشخیص پورت واقعی SSH) + fail2ban
#   ۶) .env تولید (کلید فقط‌لازم)، composer با PHP 8.4، migrate، حساب مدیر، کش
#   ۷) SSL اختیاری + خودآزمایی امنیتی
#
# چه کاری نمی‌کند: خرید دامنه/DNS و بیلد فرانت (روی کامپیوتر خودت).
#
# Queue Worker لازم نیست: در کد پروژه هیچ Job صفی (ShouldQueue/dispatch) وجود
# ندارد و QUEUE_CONNECTION روی database مانده تا در آینده استفاده شود.
#
# ایمنی: رمزها با read -s پرسیده می‌شوند و فقط در .env سرور (root:www-data 640)
# می‌مانند؛ APP_KEY موجود هرگز بازتولید نمی‌شود.

set -euo pipefail

APP_DIR="/var/www/behrang"
BACKEND_DIR="$APP_DIR/backend"
FRONTEND_DIR="$APP_DIR/frontend-dist"
PHP_VER="8.4"
PHP_BIN="/usr/bin/php${PHP_VER}"
FORCE=0

log()  { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m[!] %s\033[0m\n' "$*"; }
die()  { printf '\033[1;31m[x] %s\033[0m\n' "$*" >&2; exit 1; }

usage() {
  cat <<'USAGE'
استفاده: sudo bash scripts/vps-install.sh [--force | --help]

  (بدون گزینه)  نصب روی سرور تازه؛ اگر .env موجود باشد متوقف می‌شود
  --force       اجرای دوباره روی نصب موجود؛ مقادیر .env به‌روز می‌شوند
                ولی APP_KEY فعلی هرگز تغییر نمی‌کند
  --help        همین راهنما
USAGE
}

for arg in "$@"; do
  case "$arg" in
    -f|--force) FORCE=1 ;;
    -h|--help)  usage; exit 0 ;;
    *) die "گزینهٔ ناشناخته: ${arg} (برای راهنما: --help)" ;;
  esac
done

ask() { # ask "پرسش" "پیش‌فرض"
  local prompt="$1" def="${2:-}" reply=""
  if [ -n "$def" ]; then
    read -rp "$prompt [$def]: " reply || true
  else
    read -rp "$prompt: " reply || true
  fi
  printf '%s' "${reply:-$def}"
}

valid_domain() { printf '%s' "$1" | grep -qE '^([A-Za-z0-9]([A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,63}$'; }
valid_ident()  { printf '%s' "$1" | grep -qE '^[A-Za-z0-9_]{1,60}$'; }
valid_email()  { printf '%s' "$1" | grep -qE '^[^@[:space:]]+@[^@[:space:]]+\.[A-Za-z]{2,}$'; }

ask_valid() { # ask_valid "پرسش" "پیش‌فرض" تابع‌اعتبارسنجی
  local val=""
  while :; do
    val=$(ask "$1" "${2:-}")
    if "$3" "$val"; then
      printf '%s' "$val"
      return 0
    fi
    warn "مقدار «${val}» معتبر نیست؛ دوباره وارد کن."
  done
}

[ "$(id -u)" -eq 0 ] || die "با sudo اجرا کن: sudo bash scripts/vps-install.sh"
[ -r /etc/os-release ] || die "این اسکریپت برای Ubuntu نوشته شده است."
# shellcheck disable=SC1091
. /etc/os-release
if [ "${ID:-}" != "ubuntu" ]; then
  warn "سیستم‌عامل شناسایی‌شده: ${ID:-?} — این اسکریپت برای Ubuntu 22.04/24.04 است."
fi

log "اطلاعات لازم (چیزی جز .env سرور ذخیره نمی‌شود)"
SHOP_DOMAIN=$(ask_valid "دامنهٔ سایت بدون https (SPA)" "shop.example.ir" valid_domain)
API_DOMAIN=$(ask_valid "دامنهٔ API بدون https" "api.example.ir" valid_domain)
[ "$SHOP_DOMAIN" != "$API_DOMAIN" ] || die "دامنهٔ سایت و API نباید یکی باشند."
LE_EMAIL=$(ask_valid "ایمیل برای گواهی SSL" "admin@example.ir" valid_email)
DB_NAME=$(ask_valid "نام دیتابیس (فقط حروف/عدد/_)" "behrang" valid_ident)
DB_USER=$(ask_valid "کاربر دیتابیس (فقط حروف/عدد/_)" "behrang" valid_ident)
case "$DB_NAME" in
  mysql|sys|information_schema|performance_schema) die "«${DB_NAME}» نام رزروشدهٔ MySQL است." ;;
esac
read -rsp "رمز دیتابیس (خالی = ساخت خودکار، لااقل ۱۲ کاراکتر): " DB_PASS; echo
if [ -z "${DB_PASS:-}" ]; then
  DB_PASS=$(openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | cut -c1-24)
  warn "رمز دیتابیس خودکار ساخته شد و فقط در .env سرور نوشته می‌شود."
fi
# کاراکترهایی که .env یا دستور SQL را خراب می‌کنند حذف می‌شوند
DB_PASS=${DB_PASS//\"/}
DB_PASS=${DB_PASS//\\/}
DB_PASS=${DB_PASS//\'/}
[ "${#DB_PASS}" -ge 12 ] || die "رمز دیتابیس باید لااقل ۱۲ کاراکتر باشد."
ADMIN_NAME=$(ask "نام مدیر فروشگاه" "مدیر فروشگاه")
[ -n "$ADMIN_NAME" ] || die "نام مدیر خالی است."
ADMIN_EMAIL=$(ask_valid "ایمیل مدیر فروشگاه" "admin@${SHOP_DOMAIN}" valid_email)
read -rsp "رمز مدیر فروشگاه (لااقل ۸ کاراکتر): " ADMIN_PASS; echo
ADMIN_PASS=${ADMIN_PASS//\"/}
ADMIN_PASS=${ADMIN_PASS//\\/}
ADMIN_PASS=${ADMIN_PASS//\'/}
[ "${#ADMIN_PASS}" -ge 8 ] || die "رمز مدیر باید لااقل ۸ کاراکتر باشد."
REPO_URL=$(ask "آدرس مخزن گیت (خالی = کد را خودم آپلود کرده‌ام)" "")
SSL_NOW=$(ask "DNS آماده است و SSL همین حالا نصب شود؟ (y/n)" "n")

if [ -f "${BACKEND_DIR}/.env" ] && [ "$FORCE" -ne 1 ]; then
  warn "روی این سرور نصب قبلی دیده می‌شود: ${BACKEND_DIR}/.env"
  die "برای بازپیکربندی صریح: sudo bash scripts/vps-install.sh --force (APP_KEY حفظ می‌شود)"
fi

log "نصب بسته‌های پایه"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq software-properties-common curl unzip git ufw fail2ban logrotate
add-apt-repository -y ppa:ondrej/php >/dev/null 2>&1 \
  || die "افزودن مخزن ondrej/php ناموفق بود (اینترنت سرور را بررسی کن)."
apt-get update -qq
apt-get install -y -qq \
  "php${PHP_VER}-fpm" "php${PHP_VER}-cli" "php${PHP_VER}-mysql" "php${PHP_VER}-mbstring" \
  "php${PHP_VER}-xml" "php${PHP_VER}-curl" "php${PHP_VER}-zip" "php${PHP_VER}-bcmath" \
  "php${PHP_VER}-intl" "php${PHP_VER}-gd"
apt-get install -y -qq nginx mysql-server composer certbot python3-certbot-nginx

[ -x "$PHP_BIN" ] || die "${PHP_BIN} نصب نشد؛ خروجی نصب PHP را ببین."
"$PHP_BIN" -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || die "نسخهٔ ${PHP_BIN} 8.4 نیست."

log "اطمینان از اینکه Composer با PHP ${PHP_VER} اجرا می‌شود"
# اگر php پیش‌فرض سیستم نسخهٔ دیگری باشد، /usr/local/bin زودتر از /usr/bin در PATH است
if ! command -v php >/dev/null 2>&1 || ! php -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' 2>/dev/null; then
  ln -sf "$PHP_BIN" /usr/local/bin/php
  hash -r
fi
"$PHP_BIN" -r 'printf("PHP فعال برای CLI: %s\n", PHP_VERSION);' \
  || die "PHP CLI آماده نیست."

log "تنظیم php.ini (آپلود ۱۲MB و OPcache)"
PHP_INI_DIR="/etc/php/${PHP_VER}"
for SAPI in fpm cli; do
  cat > "${PHP_INI_DIR}/${SAPI}/conf.d/99-behrang.ini" <<'INI'
upload_max_filesize = 12M
post_max_size = 13M
memory_limit = 256M
max_execution_time = 60
expose_php = Off
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
INI
done

log "تیون PHP-FPM و MySQL بر اساس رم سرور"
TOTAL_MEM_MB=$(awk '/MemTotal/{printf "%d", $2/1024}' /proc/meminfo)
if [ "$TOTAL_MEM_MB" -ge 3500 ]; then
  FPM_CHILDREN=10; MYSQL_BUFFER="1G"
else
  FPM_CHILDREN=5;  MYSQL_BUFFER="512M"
fi
cat > "${PHP_INI_DIR}/fpm/pool.d/zz-behrang.conf" <<POOL
; تنظیم‌های اختصاصی بهرنگ شاپ (روی www.conf اعمال می‌شود)
pm = dynamic
pm.max_children = ${FPM_CHILDREN}
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
pm.max_requests = 500
POOL

# پایداری دادهٔ سفارش/تراکنش بر سرعت: هر commit روی دیسک fsync می‌شود.
cat > /etc/mysql/mysql.conf.d/zz-behrang.cnf <<CNF
[mysqld]
bind-address = 127.0.0.1
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
max_connections = 60
innodb_buffer_pool_size = ${MYSQL_BUFFER}
innodb_flush_log_at_trx_commit = 1
innodb_file_per_table = 1
innodb_flush_method = O_DIRECT
innodb_doublewrite = 1
binlog_expire_logs_seconds = 604800
max_binlog_size = 128M
sync_binlog = 1
slow_query_log = 1
long_query_time = 2
CNF

systemctl enable --now "php${PHP_VER}-fpm" nginx mysql
systemctl restart "php${PHP_VER}-fpm" mysql
for i in $(seq 1 30); do
  mysqladmin ping >/dev/null 2>&1 && break
  sleep 1
done
mysqladmin ping >/dev/null 2>&1 || die "MySQL بالا نیامد؛ journalctl -u mysql را ببین."

log "ساخت دیتابیس و کاربر"
# اتصال روت بدون رمز از طریق auth_socket انجام می‌شود؛ اگر نبود سریع مشخص شود
mysql -e 'SELECT 1' >/dev/null 2>&1 \
  || die "اتصال روت به MySQL برقرار نشد (root باید با auth_socket وصل شود)."
# کاربر برای هر دو مسیر ساخته می‌شود تا DB_HOST=127.0.0.1 و localhost یکسان کار کنند
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES, LOCK TABLES, CREATE TEMPORARY TABLES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES, LOCK TABLES, CREATE TEMPORARY TABLES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\\_restore\\_%\`.* TO '${DB_USER}'@'localhost';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\\_restore\\_%\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

# تست اتصال با همان مشخصات .env؛ رمز از فایل موقت 600 خوانده می‌شود نه از خط فرمان
db_check() {
  local cnf rc
  cnf=$(mktemp)
  chmod 600 "$cnf"
  printf '[client]\nhost=127.0.0.1\nuser=%s\npassword="%s"\n' "$DB_USER" "$DB_PASS" > "$cnf"
  rc=0
  mysql --defaults-extra-file="$cnf" --database="$DB_NAME" -e 'SELECT 1' >/dev/null 2>&1 || rc=$?
  rm -f "$cnf"
  return $rc
}
db_check || die "اتصال به MySQL با ${DB_USER}@127.0.0.1 برقرار نشد (کاربر/رمز/DB_HOST ناهمخوان است)."
log "اتصال دیتابیس بررسی شد."

log "دریافت کد پروژه"
mkdir -p "$APP_DIR"
if [ -d "${APP_DIR}/.git" ]; then
  warn "مخزن گیت هست؛ کد به‌روزرسانی نمی‌شود (از scripts/vps-update.sh استفاده کن)."
elif [ -n "$REPO_URL" ]; then
  git clone "$REPO_URL" "$APP_DIR"
else
  warn "کد را با WinSCP/scp در ${APP_DIR} بریز (پوشهٔ backend لازم است)."
fi
[ -f "${BACKEND_DIR}/artisan" ] || die "${BACKEND_DIR}/artisan پیدا نشد؛ کد پروژه را آپلود کن."

log "ساخت/به‌روزرسانی فایل .env"
cd "$BACKEND_DIR"
[ -f .env.example ] || die ".env.example پیدا نشد؛ فایل‌های پروژه کامل نیست."
if [ -f .env ]; then
  cp .env ".env.bak-$(date +%Y%m%d-%H%M%S)"
  warn ".env موجود بود؛ پشتیبان گرفته شد و فقط کلیدهای زیر به‌روزرسانی می‌شوند."
else
  cp .env.example .env
fi

# جایگزینی مقدار بدون sed تا کاراکترهای ویژه (& | / ' ) فایل را خراب نکنند
set_env() {
  local key="$1" value="$2" tmp
  tmp=$(mktemp)
  grep -v "^${key}=" .env > "$tmp" || true
  printf '%s="%s"\n' "$key" "$value" >> "$tmp"
  cat "$tmp" > .env
  rm -f "$tmp"
}

set_env APP_NAME "بهرنگ شاپ"
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "https://${API_DOMAIN}"
set_env FRONTEND_URL "https://${SHOP_DOMAIN}"
set_env CORS_ALLOWED_ORIGINS "https://${SHOP_DOMAIN}"
set_env DB_CONNECTION mysql
set_env DB_HOST 127.0.0.1
set_env DB_PORT 3306
set_env DB_DATABASE "$DB_NAME"
set_env DB_USERNAME "$DB_USER"
set_env DB_PASSWORD "$DB_PASS"
set_env SESSION_DRIVER database
set_env SESSION_SECURE_COOKIE true
# هیچ Job صفی در کد نیست؛ با database می‌ماند تا در آینده worker اضافه شود
set_env QUEUE_CONNECTION database
set_env LOG_CHANNEL stack
set_env LOG_STACK daily
set_env LOG_LEVEL warning
set_env LOG_DAILY_DAYS 14
set_env ADMIN_NAME "$ADMIN_NAME"
set_env ADMIN_EMAIL "$ADMIN_EMAIL"
set_env ADMIN_PASSWORD "$ADMIN_PASS"
set_env MEDIA_WEBP true

log "نصب وابستگی‌های PHP با PHP ${PHP_VER}"
php -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' \
  || die "php در PATH نسخهٔ 8.4 نیست؛ Composer با PHP اشتباه اجرا می‌شد."
COMPOSER_BIN=$(command -v composer || true)
[ -n "$COMPOSER_BIN" ] || die "Composer پیدا نشد."
export COMPOSER_ALLOW_SUPERUSER=1
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction

log "آماده‌سازی برنامه (artisan اکنون در دسترس است)"
"$PHP_BIN" artisan optimize:clear
if grep -qE '^APP_KEY=.+' .env; then
  log "APP_KEY از قبل موجود است؛ بازتولید نمی‌شود."
else
  "$PHP_BIN" artisan key:generate --force
fi

log "ساخت کلید رمزنگاری بکاپ"
if grep -qE '^BACKUP_ENCRYPTION_KEY=[^[:space:]]' .env; then
  warn "BACKUP_ENCRYPTION_KEY از قبل هست؛ نسخهٔ امن آن را بیرون سرور نگه دار."
else
  BK=$("$PHP_BIN" artisan backup:key 2>/dev/null | grep -E '^[A-Za-z0-9+/]{43}=$' | head -n1 || true)
  if [ -n "$BK" ]; then
    set_env BACKUP_ENCRYPTION_KEY "$BK"
    warn "کلید بکاپ ساخته شد؛ همین حالا کپی امن بگیر: grep BACKUP_ENCRYPTION_KEY .env"
  else
    warn "backup:key خروجی نداد؛ دستی اجرا کن: php artisan backup:key"
  fi
fi

log "مهاجرت دیتابیس، لینک storage، صفحات رسمی و حساب مدیر"
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan storage:link || warn "لینک storage از قبل وجود دارد."
"$PHP_BIN" artisan pages:legal || warn "نصب صفحات رسمی انجام نشد."
"$PHP_BIN" artisan db:seed --class=AdminUserSeeder --force \
  || warn "ساخت/به‌روزرسانی حساب مدیر ناموفق بود؛ لاگ را ببین."

log "محدودکردن دسترسی .env"
# مالک root، گروه www-data: فقط PHP-FPM می‌خواند، بقیهٔ کاربران نه
chown root:www-data .env
chmod 640 .env
chown root:root .env.example
chmod 644 .env.example
find . -maxdepth 1 -name '.env.bak-*' -type f -exec chmod 600 {} +

log "کانفیگ Nginx (سایت SPA و API)"
cat > /etc/nginx/sites-available/behrang-shop <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name ${SHOP_DOMAIN};

    root ${FRONTEND_DIR};
    index index.html;
    client_max_body_size 16m;

    location = /sw.js      { add_header Cache-Control "no-cache"; }
    location = /index.html { add_header Cache-Control "no-cache"; }
    location /assets/      { expires 1y; add_header Cache-Control "public, immutable"; access_log off; }

    location / {
        try_files \$uri \$uri/ /index.html;
    }
}
NGINX

cat > /etc/nginx/sites-available/behrang-api <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name ${API_DOMAIN};

    root ${BACKEND_DIR}/public;
    index index.php;
    client_max_body_size 16m;

    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options SAMEORIGIN;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php${PHP_VER}-fpm.sock;
        fastcgi_read_timeout 60s;
    }

    location /storage/ {
        alias ${BACKEND_DIR}/storage/app/public/;
        expires 30d;
        add_header Cache-Control "public";
        access_log off;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
NGINX

ln -sf /etc/nginx/sites-available/behrang-shop /etc/nginx/sites-enabled/behrang-shop
ln -sf /etc/nginx/sites-available/behrang-api /etc/nginx/sites-enabled/behrang-api
rm -f /etc/nginx/sites-enabled/default
nginx -t || die "کانفیگ Nginx ایراد دارد (خروجی بالا را ببین)."
systemctl reload nginx

log "آماده‌سازی پوشهٔ فرانت‌اند"
mkdir -p "$FRONTEND_DIR"
if [ ! -f "$FRONTEND_DIR/index.html" ]; then
  cat > "$FRONTEND_DIR/index.html" <<HTML
<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><title>در حال آماده‌سازی</title></head>
<body style="font-family:sans-serif;padding:2rem;line-height:2">
<h1>سرور آماده است</h1>
<p>فرانت‌اند هنوز بارگذاری نشده است. محتوای پوشهٔ <code>dist</code> (حاصل
<code>npm run build</code> روی کامپیوتر خودت) را در این مسیر بگذار:</p>
<p><code>${FRONTEND_DIR}</code></p>
</body></html>
HTML
fi
chown -R www-data:www-data "$FRONTEND_DIR"

log "مجوزها، کران، چرخش لاگ"
chown -R www-data:www-data "$BACKEND_DIR/storage" "$BACKEND_DIR/bootstrap/cache"
find "$BACKEND_DIR/storage" "$BACKEND_DIR/bootstrap/cache" -type d -exec chmod 775 {} \;
find "$BACKEND_DIR/storage" "$BACKEND_DIR/bootstrap/cache" -type f -exec chmod 664 {} \;

cat > /etc/cron.d/behrang <<CRON
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
* * * * * www-data cd ${BACKEND_DIR} && ${PHP_BIN} artisan schedule:run >> /var/log/behrang-cron.log 2>&1
CRON
chmod 644 /etc/cron.d/behrang
touch /var/log/behrang-cron.log
chown www-data:www-data /var/log/behrang-cron.log
chmod 640 /var/log/behrang-cron.log
systemctl enable --now cron >/dev/null 2>&1 || true

# لاگ کران می‌تواند در چند هفته بزرگ شود؛ هفتگی چرخش با فشرده‌سازی
cat > /etc/logrotate.d/behrang <<'ROTATE'
/var/log/behrang-cron.log {
    weekly
    rotate 8
    missingok
    notifempty
    compress
    delaycompress
    copytruncate
    su www-data www-data
    create 0640 www-data www-data
}
ROTATE
chmod 644 /etc/logrotate.d/behrang
logrotate -d /etc/logrotate.d/behrang >/dev/null 2>&1 || warn "کانفیگ logrotate را دستی چک کن."

log "فایروال: تشخیص پورت واقعی SSH قبل از فعال‌سازی"
# پورت‌ها از کانفیگ مؤثر sshd، فایل‌های sshd_config* و اتصال فعلی خوانده می‌شوند
SSH_PORTS=$(
  set +e   # شکست sshd/grep نباید به‌خاطر pipefail کل نصب را متوقف کند
  {
    sshd -T 2>/dev/null | awk '/^port /{print $2}'
    grep -rhsE '^[[:space:]]*Port[[:space:]]+[0-9]+' \
      /etc/ssh/sshd_config /etc/ssh/sshd_config.d/*.conf 2>/dev/null | awk '{print $2}'
    if [ -n "${SSH_CONNECTION:-}" ]; then printf '%s\n' "$SSH_CONNECTION" | awk '{print $NF}'; fi
  } | grep -E '^[0-9]{1,5}$' | sort -un
)
[ -n "$SSH_PORTS" ] || SSH_PORTS=22
for p in $SSH_PORTS; do
  ufw allow "${p}/tcp" comment 'SSH' >/dev/null 2>&1 || true
done
warn "پورت(های) SSH که باز می‌شوند: $(printf '%s' "$SSH_PORTS" | tr '\n' ' ')"
ufw allow 'Nginx Full' >/dev/null 2>&1 || true
ufw --force enable >/dev/null 2>&1 || warn "فایروال فعال نشد؛ دستی بررسی کن."
for p in $SSH_PORTS; do
  # بدون این پورت، فعال‌کردن فایروال اتصال مدیر را قطع می‌کرد
  ufw status | grep -qE "^${p}/tcp[[:space:]]+ALLOW" \
    || die "پورت SSH ${p} در UFW باز نیست؛ پیش از بستن نشست، «ufw allow ${p}/tcp» را بزن."
done
systemctl enable --now fail2ban >/dev/null 2>&1 || warn "fail2ban فعال نشد."

log "ساخت کش تولید"
cd "$BACKEND_DIR"
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
systemctl reload "php${PHP_VER}-fpm" nginx

if [ "$SSL_NOW" = "y" ] || [ "$SSL_NOW" = "Y" ]; then
  log "نصب گواهی SSL"
  certbot --nginx -d "$SHOP_DOMAIN" -d "$API_DOMAIN" --agree-tos -m "$LE_EMAIL" \
    --redirect --non-interactive \
    || warn "SSL نصب نشد. بعد از آماده‌شدن DNS این را دستی بزن: certbot --nginx -d ${SHOP_DOMAIN} -d ${API_DOMAIN}"
fi

log "خودآزمایی امنیتی"
"$PHP_BIN" artisan security:check || warn "security:check هشدار داد؛ خروجی بالا را بخوان و رفع کن."

# رمزها تا اینجا در متغیرهای همین نشست بودند؛ حالا پاک می‌شوند
unset DB_PASS ADMIN_PASS BK

cat <<DONE

================= پایان نصب =================
سایت (SPA) : https://${SHOP_DOMAIN}   →  ${FRONTEND_DIR}
API        : https://${API_DOMAIN}    →  ${BACKEND_DIR}/public
پنل مدیریت : https://${SHOP_DOMAIN}/admin   با ${ADMIN_EMAIL}
لاگ کران   : /var/log/behrang-cron.log (چرخش هفتگی، ۸ نسخه)

قدم‌های باقی‌مانده روی کامپیوتر خودت:
  1) cd frontend
     VITE_API_URL=https://${API_DOMAIN}/api/v1 npm run build
  2) محتوای dist را در ${FRONTEND_DIR} بگذار
  3) از پنل یک محصول با عکس بساز و مطمئن شو عکس از
     https://${API_DOMAIN}/storage/... باز می‌شود
  4) ایمیل: در .env سرور MAIL_MAILER=smtp و MAIL_HOST/PORT/USERNAME/PASSWORD
     و MAIL_FROM_ADDRESS را پر کن (پیش‌فرض log است و ایمیلی ارسال نمی‌شود؛
     ایمیل بازیابی رمز و هشدار موجودی به همین وابسته است).

آپدیت بعدی: sudo bash scripts/vps-update.sh
=============================================
DONE





