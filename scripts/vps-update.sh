#!/usr/bin/env bash
#
# آپدیت/دیپلوی نسخهٔ جدید «بهرنگ شاپ» روی سرور
#
#   sudo bash scripts/vps-update.sh
#
# چه کاری می‌کند: git pull → composer (با PHP 8.4) → migrate → بازسازی کش →
# تنظیم مجوز (از جمله .env با 640) → reload سرویس‌ها → خودآزمایی امنیتی.
# چه کاری نمی‌کند: بیلد فرانت (روی کامپیوتر خودت) و بازتولید APP_KEY.

set -euo pipefail

APP_DIR="/var/www/behrang"
BACKEND_DIR="$APP_DIR/backend"
FRONTEND_DIR="$APP_DIR/frontend-dist"
PHP_VER="8.4"
PHP_BIN="/usr/bin/php${PHP_VER}"

log()  { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m[!] %s\033[0m\n' "$*"; }
die()  { printf '\033[1;31m[x] %s\033[0m\n' "$*" >&2; exit 1; }

case "${1:-}" in
  -h|--help) printf 'استفاده: sudo bash scripts/vps-update.sh\n'; exit 0 ;;
  "") ;;
  *) die "گزینهٔ ناشناخته: ${1} (برای راهنما: --help)" ;;
esac

[ "$(id -u)" -eq 0 ] || die "با sudo اجرا کن: sudo bash scripts/vps-update.sh"
[ -d "$BACKEND_DIR" ] || die "پوشهٔ ${BACKEND_DIR} پیدا نشد."
[ -f "$BACKEND_DIR/.env" ] || die ".env موجود نیست؛ اول scripts/vps-install.sh را اجرا کن."
[ -x "$PHP_BIN" ] || die "${PHP_BIN} نصب نیست (PHP ${PHP_VER})."

log "دریافت آخرین کد"
if [ -d "$APP_DIR/.git" ]; then
  git -C "$APP_DIR" pull --ff-only
  git -C "$APP_DIR" --no-pager log --oneline -1
else
  warn "مخزن گیت نیست؛ فرض می‌کنیم فایل‌ها را خودت آپلود کرده‌ای."
fi

cd "$BACKEND_DIR"

log "نصب وابستگی‌ها با PHP ${PHP_VER}"
php -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' \
  || die "php در PATH نسخهٔ 8.4 نیست؛ Composer با PHP اشتباه اجرا می‌شد."
COMPOSER_BIN=$(command -v composer || true)
[ -n "$COMPOSER_BIN" ] || die "Composer پیدا نشد."
export COMPOSER_ALLOW_SUPERUSER=1
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction

log "مهاجرت دیتابیس و بازسازی کش"
# APP_KEY دست نمی‌خورد: در این اسکریپت هیچ key:generate اجرا نمی‌شود
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan storage:link || warn "symlink پوشهٔ storage از قبل وجود دارد."
"$PHP_BIN" artisan pages:legal || warn "نصب صفحات رسمی انجام نشد."
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

log "مجوزها و بارگذاری سرویس‌ها"
chown root:www-data .env
chmod 640 .env
chown -R www-data:www-data "$BACKEND_DIR/storage" "$BACKEND_DIR/bootstrap/cache"
find "$BACKEND_DIR/storage" "$BACKEND_DIR/bootstrap/cache" -type d -exec chmod 775 {} \;
find "$BACKEND_DIR/storage" "$BACKEND_DIR/bootstrap/cache" -type f -exec chmod 664 {} \;
touch /var/log/behrang-cron.log
chown www-data:www-data /var/log/behrang-cron.log
chmod 640 /var/log/behrang-cron.log
if [ -d "$FRONTEND_DIR" ]; then
  chown -R www-data:www-data "$FRONTEND_DIR"
fi
systemctl reload "php${PHP_VER}-fpm"
systemctl reload nginx

log "خودآزمایی"
"$PHP_BIN" artisan security:check || warn "خروجی security:check را بخوان و رفع کن."
API_HOST=$(grep -E '^APP_URL=' .env 2>/dev/null | head -n1 \
  | sed -E 's#^APP_URL=##; s#^"##; s#"$##' | cut -d/ -f3 || true)
if [ -n "${API_HOST:-}" ]; then
  curl -fsS -o /dev/null -w "سلامت API (${API_HOST}): %{http_code}\n" \
    "https://${API_HOST}/api/v1/store-settings" \
    || warn "تست سلامت API ناموفق بود؛ لاگ Nginx/PHP را ببین."
else
  warn "APP_URL در .env خوانده نشد؛ تست سلامت API رد شد."
fi

cat <<'DONE'

پایان آپدیت.
  - اگر فرانت تغییر کرده: روی کامپیوتر خودت
      VITE_API_URL=https://<دامنهٔ API>/api/v1 npm run build
    و سپس محتوای dist را در پوشهٔ frontend-dist سرور بگذار.
  - اگر فقط بک‌اند تغییر کرده، همین کافی است.
DONE
