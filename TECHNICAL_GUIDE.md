# راهنمای فنی جامع پروژه «بهرنگ شاپ»

> **نسخهٔ سند:** 1.74
> **تاریخ:** ۱۲ آذر ۱۴۰۵ / 2026-12-03
> **مخاطب:** توسعه‌دهندهٔ جدید، بازبین خارجی، دستیار هوش مصنوعی
> **دامنه:** کل مونوریپو (`backend/` + `frontend/`)

این سند تصویر فنیِ *واقعیِ* کد در تاریخ بالا است و از روی خودِ کد استخراج شده است
(فهرست مسیرها، مایگریشن‌ها، مدل‌ها، پیکربندی‌ها و ساختار پوشه‌ها).

> ⚠️ **این فایل هیچ رمز، توکن، کلید API یا مقدار `.env` واقعی ندارد.**
> فقط *نام* متغیرها آمده است. برای اشتراک‌گذاری با ابزارهای هوش مصنوعی یا
> افراد بیرونی، همین فایل + کد پروژه کافی است و نیازی به ارسال `.env` نیست.

> 🔁 **قانون نگهداری (اجباری):** این سند باید *هم‌زمان با کد* به‌روز بماند، نه
> بعداً. در پایان هر تغییری که در جدول زیر آمده، همان بخش و آمار مربوطه را
> اصلاح کن و نسخه/تاریخ بالای فایل و ردیف تاریخچهٔ پایان سند را بالا ببر:
>
> | اگر این تغییر کرد | این بخش‌ها به‌روز شوند |
> |---|---|
> | مسیر، پیشوند، میدلویر یا گروه ادمین در `routes/api.php` | ۸ (API) + ۱۲ (نقشهٔ تغییر) |
> | مایگریشن، جدول، ستون یا مدل | ۷ (مدل داده) + آمار بخش ۲ |
> | نسخهٔ Laravel/React/Vite/Tailwind یا پکیج اصلی | ۲ (شناسنامهٔ فنی) + تاریخ نسخه |
> | نقش، مجوز یا مدل احراز هویت | ۶ (ماتریس مجوزها) + ۱۲ |
> | متغیر/درایور env یا پیکربندی (`config/*`) | ۵ (جدول env) + ۱۱ (یکپارچگی‌ها) |
> | قاعدهٔ کسب‌وکار (سفارش، ارسال، تخفیف، پاپ‌آپ، پیام‌رسانی) | ۹ (قواعد دامنه) |
> | فایل، پوشه، Context یا سرویس جدید فرانت | ۴ (نقشهٔ پوشه‌ها) + ۱۰ (فرانت‌اند) |
> | دستور artisan/npm جدید یا تغییر جریان build | ۵ (دستورات) + ۱۶ |
> | بدهی فنی عمدی/موکول‌شده | ۱۴ (بدهی فنی) |
>
> اگر تغییری در کد انجام نشد و فقط تصمیم گرفته شد، در `Start.txt` ثبت کن.
> شمارهٔ نسخه و آمار بخش ۲ را با دستورهای انتهای بخش ۱۶ بازتولید کن.

---

## فهرست

۱. خلاصهٔ یک‌صفحه‌ای
۲. شناسنامهٔ فنی
۳. معماری کلی
۴. نقشهٔ پوشه‌ها
۵. راه‌اندازی محیط توسعه و دستورات
۶. احراز هویت و مجوزها
۷. مدل داده
۸. API
۹. قواعد دامنه (منطق کسب‌وکار)
۱۰. فرانت‌اند
۱۱. یکپارچگی‌های بیرونی، صف و زمان‌بندی
۱۲. نقشهٔ «کجا چه چیزی را عوض کنم»
۱۳. قراردادها و قواعد تغییر
۱۴. بدهی فنی و ریسک‌ها
۱۵. چک‌لیست تحویل به هوش مصنوعی دیگر
۱۶. نگهداری سند

---

## ۱) خلاصهٔ یک‌صفحه‌ای

«بهرنگ شاپ» یک فروشگاه اینترنتی پوشاک زیر است با معماری **جدا‌شدهٔ SPA + API**:

- **بک‌اند:** Laravel 13 (PHP 8.4 در محیط توسعه) با احراز هویت **Sanctum Bearer Token**
  و ۲۵۱ مسیر API؛ ۱۹۰ مسیر آن مخصوص پنل مدیریت است.
- **فرانت‌اند:** React 19 + TypeScript + Vite + Tailwind CSS 4 (بدون Next.js)،
  راست‌به‌چپ و فارسی، شامل فروشگاه عمومی و پنل مدیریت در همان SPA.
- **داده:** MySQL در محیط توسعه (`.env.example` هم روی MySQL است)،
  ۷۲ مایگریشن، ۴۳ مدل، ۶۰ کنترلر.
- **پرداخت:** دو روش: **پرداخت آزمایشی (demo)** در محیط local (در `production`
  به‌صورت سخت‌گیرانه غیرفعال می‌شود) و **پرداخت در محل (COD)** که مستقل از
  درگاه است و وجه هنگام تحویل دریافت/ثبت می‌شود.
- **پنل مدیریت:** ۴ نقش (`super_admin`, `product_manager`, `order_manager`, `support`)
  و ۱۹ مجوز صفحه‌محور؛ هم API و هم منو/مسیرهای فرانت با همان مجوزها محدود می‌شوند.
- **قابلیت‌های فروشگاه:** دسته‌بندی/برند/سایز/رنگ/پک، فیلتر فست‌محور، سبد خرید
  مهمان (localStorage)، علاقه‌مندی (مهمان + انتقال به حساب)، سفارش با
  Idempotency-Key، کد تخفیف، مرجوعی، حمل‌ونقل چندلایه، مقالات، صفحات ثابت،
  بنر/اسلایدر، نوار اطلاع‌رسانی، استوری، پاپ‌آپ کمپینی، نشان اعتماد،
  کانال‌های ارتباطی (عضویت/پیام در تلگرام، واتس‌اپ، بله، ایتا، اینستاگرام)،
  پیام‌رسانی (پیامک/تلگرام/بله/واتساپ)، چت پشتیبانی، حسابداری و انبار.
- **PWA:** manifest + service worker دستی (`public/sw.js`) با نسخهٔ کش
  خودکار در هر build + صفحهٔ آفلاین.
- **تست و لینت:** بک‌اند ۵۰۴ تست PHPUnit (۲۵۲۴ assertion) در ۶۹ فایل Feature و
  ۱ فایل Unit؛ فرانت‌اند ۷۷ تست Vitest + Testing Library در ۱۳ فایل
  (`npm run test`) و لینت با **oxlint** (`npm run lint`، ۰ خطا). ESLint نصب نشد
  چون TypeScript 7 API کامپایلر جاوااسکریپت ندارد و `typescript-eslint` با آن
  سازگار نیست.
- **مستندات موجود:** `AGENTS.md` (قواعد اجباری کار برای هر دستیار/توسعه‌دهنده)،
  `SITE_GUIDE.md` (راهنمای فارسی خودِ سایت برای کاربر/مدیر) و `Start.txt`
  (تاریخچهٔ کارها). این فایل، سند فنی برای تحویل به توسعه‌دهنده یا هوش مصنوعی است.

---

## ۲) شناسنامهٔ فنی

| مورد | مقدار |
|---|---|
| نوع پروژه | مونوریپو: `backend` (Laravel API) + `frontend` (React SPA) |
| فریم‌ورک بک‌اند | Laravel Framework **13.31.0** (`composer.json`: `^13.17`) |
| نسخهٔ PHP | ۸.۴.۲۵ در محیط فعلی؛ نیازمندی پروژه `^8.4` (از استقرار Railway؛ قبلاً `^8.3` بود) |
| بسته‌های اصلی بک‌اند | `laravel/sanctum ^4.0`، `laravel/tinker ^3.0` |
| بسته‌های dev بک‌اند | PHPUnit `^12.5`، Pint، Pail، Collision، Faker، Mockery، `laravel/pao` |
| فریم‌ورک فرانت | React **19.3**، React DOM 19.3 |
| مسیریابی فرانت | `react-router-dom` **7.18** (BrowserRouter + lazy routes) |
| بیلد فرانت | Vite **8.3** + `@vitejs/plugin-react` 6.1 |
| زبان فرانت | TypeScript **7.0** (`tsc --noEmit` در script `typecheck`) |
| تست و لینت فرانت | Vitest **5.1** + Testing Library 16 + `user-event` + jsdom 31؛ لینت با oxlint **1.93** (ESLint با TypeScript 7 نصب نمی‌شود) |
| استایل | Tailwind CSS **4.3** با پلاگین رسمی Vite (بدون config کلاسیک) |
| کتابخانه‌های UI | `lucide-react` (آیکون)، `leaflet` 1.9 (نقشهٔ انتخاب آدرس)، فونت `@fontsource/vazirmatn` |
| کلاینت HTTP | Axios 1.20 با دو نمونهٔ جدا (`api` و `adminApi`) |
| پایگاه داده | MySQL (`behrang_shop`) در `.env` و `.env.example` |
| درایورهای پیش‌فرض | `CACHE_STORE=database`، `QUEUE_CONNECTION=database`، `SESSION_DRIVER=database`، `FILESYSTEM_DISK=local` |
| احراز هویت | Sanctum Personal Access Token (Bearer)؛ بین‌دامنه‌ای با کوکی نیست (`supports_credentials=false`) |
| پورت‌ها | API: `8000`، توسعهٔ فرانت: `5173`، پیش‌نمایش build: `4173` |
| زبان رابط کاربری | فارسی و RTL؛ هیچ لایهٔ i18n وجود ندارد (متن‌ها inline هستند) |
| تاریخ شمسی | `backend/app/Support/JalaliDate.php` و `frontend/src/utils/jalali.ts` |
| تعداد مسیرها | ۲۵۳ (۲۷ گروه) — ۱۹۰ مسیر زیر `/api/v1/admin` |
| تعداد مایگریشن‌ها | ۷۷ |
| تعداد مدل‌ها | ۴۴ |
| تعداد کنترلرها (پوشهٔ Api) | ۵۹ |
| تست‌ها | بک‌اند: ۷۰ فایل Feature (+۱ Unit)، ۶۷۰ تست و ۳۳۳۲ assertion — فرانت: ۲۴ فایل Vitest، ۱۵۲ تست |
| حجم کد فرانت | `frontend/src`: ۱۸۸ فایل `.ts/.tsx`، حدود ۸۴٬۷۵۰ خط + ۱۶ فایل CSS با ۶٬۴۳۴ خط (`index.css` ۱۰۵ خط + `styles/` ۱۵ فایل) |
| حجم کد بک‌اند | `backend/app`: ۱۴۵ فایل، حدود ۲۱٬۹۰۰ خط |

> نسخه‌های بالا از `composer.json` / `package.json` و `php artisan --version`
> گرفته شده‌اند؛ اگر این سند قدیمی شد، همان دو فایل منبع حقیقت هستند.

---

## ۳) معماری کلی

```text
┌──────────────────────────────────────────────────────────────────────┐
│                          مرورگر کاربر / مدیر                          │
│  React SPA (Vite build) — RTL, فارسی, PWA                            │
│  Contexts: Auth / AdminAuth / Cart / Wishlist                        │
│  localStorage: token, cart, wishlist, کش محتوا, تم, وضعیت popup      │
└───────────────┬──────────────────────────────────────────────────────┘
                │ HTTPS + JSON (Axios)
                │ Authorization: Bearer <sanctum token>
                ▼
┌──────────────────────────────────────────────────────────────────────┐
│                        Laravel 13 — API                              │
│  routes/api.php  (prefix: /api/v1)                                   │
│  middleware: auth:sanctum → admin → admin.permission:<key>           │
│  Controllers (Api/*)  →  Models (Eloquent)  →  MySQL                 │
│  Services: Messaging / Shipping / Accounting / Products / Orders / Support    │
│  Support: AdminRole، OrderStatus، JalaliDate، BannerText، Spreadsheet│
│  Cache: database (فست فیلتر ۶۰ ثانیه، تنظیمات فروشگاه ۱۰ دقیقه)       │
│  Observers: StorefrontCacheObserver (پاک‌سازی خودکار کش ویترین)       │
└──────┬───────────────┬────────────────┬───────────────┬──────────────┘
       │               │                │               │
       ▼               ▼                ▼               ▼
  storage/app/    Queue (database)   Scheduler      پیام‌رسان‌ها
  public/*        jobs table        birthday:…      SMS / Telegram /
  (تصاویر)        (ارسال پیام)      orders:release  Bale / WhatsApp
```

**جریان‌های کلیدی**

- **خرید:** سبد مهمان در `localStorage` → Checkout (نیازمند ورود) →
  `POST /api/v1/orders` با هدر `Idempotency-Key` (UUID) و `payment_method`
  (`online`/`cod`) → سفارش آنلاین `pending/unpaid` → `POST /api/v1/orders/{orderNumber}/pay`
  (demo) → `processing/paid`؛ سفارش COD همان ابتدا `processing/unpaid` است و
  ادمین بعد از دریافت وجه آن را `paid` می‌کند.
- **محتوا:** مدیر از پنل → API ادمین → دیتابیس + پاک‌سازی کش مربوطه →
  فرانت با کش کوتاه‌مدت localStorage/حافظه محتوا را تازه می‌کند.
- **پشتیبانی:** ویجت چت عمومی → `support_conversations` با توکن مهمان →
  پنل ادمین (`/admin/support`) با polling؛ پیام‌های پیام‌رسان از webhook
  امضاشده وارد همان گفتگو می‌شوند.

---

## ۴) نقشهٔ پوشه‌ها

### بک‌اند (`backend/`)

| مسیر | محتوا |
|---|---|
| `app/Http/Controllers/Api/` | ۵۶ کنترلر؛ کنترلرهای عمومی (`ProductController`, `OrderController`, `AuthController`, …) و ادمین (`Admin*Controller`) در همین پوشه‌اند |
| `app/Http/Middleware/` | `AdminMiddleware` (بررسی نقش مدیر) و `EnsureAdminPermission` (بررسی مجوز صفحه‌ای) |
| `app/Models/` | ۴۴ مدل Eloquent (بدون Repository؛ منطق در کنترلرها/مدل‌ها) |
| `app/Services/` | `Messaging/` (درایورهای SMS/تلگرام/واتساپ/بله + قالب‌ها)، `Shipping/` (استعلام و قوانین ارسال)، `Accounting/`، `Products/`، `Inventory/` (`StockLedger`: ثبت دفتر گردش موجودی)، `Notifications/`، `Orders/` (`OrderStockService`: بازگرداندن موجودی، `OrderCouponService`: آزادسازی سهمیهٔ کوپن، `OrderSalesService`: شمارندهٔ فروش محصول)، `Support/` |
| `app/Observers/` | `StorefrontCacheObserver` — پاک‌سازی خودکار کش ویترین با تغییر ۱۳ مدل محتوا/کاتالوگ/تنظیمات |
| `app/Support/` | کلاس‌های کمکی دامنه: `AdminRole`، `OrderStatus`، `PaymentMethod`، `LegalPages` (متن و جایگزینی متغیر صفحات رسمی)، `StorefrontCache` (کلیدها و پاک‌سازی کش ویترین)، `JalaliDate`، `BannerText`، `SupportChannels`، `Media/ImageDimensions` (خواندن ابعاد ذاتی تصویر با `getimagesize`، بدون نیاز به GD)، `Spreadsheet/` (خواندن/نوشتن CSV-Excel برای ایمپورت محصول) |
| `app/Services/Media/` | `WebpConverter` — تبدیل JPG/PNG به WebP با GD/Imagick و بازگشت امن به فایل اصلی در نبود افزونه |
| `app/Console/Commands/` | `birthday:greetings` (تبریک تولد)، `orders:release-abandoned` (لغو خودکار سفارش پرداخت‌نشده)، `orders:backfill-guest-access-codes` (ساخت کد پیگیری برای سفارش مهمان قدیمی)، `products:sync-sales-count` (بازسازی شمارندهٔ فروش از سفارش‌ها)، `pages:legal` (نصب صفحات رسمی سایت)، `images:webp` (تبدیل تصاویر به WebP) و `catalog:purge-legacy` (حذف دائمی اقلام خارج از کاتالوگ پوشاک؛ `--dry-run` برای گزارش بدون حذف) و `products:fill-missing` (تکمیل فیلدهای خالی محصولات) |
| `routes/api.php` | تمام مسیرهای API با `prefix('v1')` |
| `routes/web.php` | مسیر ریشهٔ ساده (`/`) |
| `routes/console.php` | زمان‌بندی: `birthday:greetings` هر ۱۵ دقیقه و `orders:release-abandoned` هر ۱۰ دقیقه، هر دو با `withoutOverlapping` |
| `bootstrap/app.php` | ثبت alias میدلویرها (`admin`, `admin.permission`) و پاسخ JSON برای `api/*` |
| `config/payment.php` | منطق demo/disabled پرداخت + سقف مبلغ و کارمزد COD (`cod_max_total`، `cod_fee`) |
| `config/cors.php` | دامنه‌های مجاز از `CORS_ALLOWED_ORIGINS` |
| `database/migrations/` | ۷۵ مایگریشن |
| `database/seeders/` | `AdminUserSeeder`، `StoreSeeder`، `LegalPagesSeeder`، `DatabaseSeeder` |
| `tests/Feature/` | ۶۸ فایل تست (۴۹۵ تست) + ۱ تست واحد — پوشش اصلی: محصولات، سفارش‌ها، مهمان و دسترسی مهمان، رهگیری، بازیابی رمز، ادمین، محتوا، پشتیبانی، کانال‌های ارتباطی، گردش موجودی، کش ویترین، تصاویر/سئوی مدیا |
| `storage/app/public/` | `banners/`، `banner-fonts/`، `product-images/`، `products/`، `stories/` و پوشه‌های ساخته‌شده در زمان آپلود |
| `public/` | `index.php`، `storage` (symlink)، `robots.txt`، `favicon.ico`؛ پوشهٔ باقی‌ماندهٔ `storage-old/` |

### فرانت‌اند (`frontend/`)

| مسیر | محتوا |
|---|---|
| `src/App.tsx` | تعریف همهٔ مسیرها؛ همهٔ صفحه‌ها با `lazy()` و `Suspense` |
| `src/pages/` | ۵۲ صفحه: ۲۳ صفحهٔ فروشگاه (از جمله `ForgotPassword`, `ResetPassword`, `TrackOrder`, `AccountOrders`, `AdultProducts`) + ۲۹ صفحهٔ ادمین (از جمله `AdminDashboard`, `AdminProductForm`, `AdminShipping`, `AdminChannels`, `InvoiceView`) |
| `src/components/` | ۸۲ فایل (۷۷ بدون تست): کامپوننت‌های عمومی (از جمله `AdultGate` برای دروازهٔ سنی ۱۸+، `MobileBottomNav` برای ناوبری پایین موبایل + دکمهٔ شناور «دسترسی سریع» (میان‌برها، ردیف‌های «دسترسی سریع» و لوگوی دکمه از پنل «هدر و فوتر» ویرایش می‌شوند)) + پوشهٔ `accounting/` (۷ فایل) + پوشهٔ `admin/shipping/` (۱۱ فایل: `shippingShared` + ۱۰ تب/فرم صفحهٔ ارسال) + پوشهٔ `admin/dashboard/` (۵ فایل: `dashboardShared`، `dashboardStyles`، `SalesTrendChart`، `SalesChannelsChart`، `useDashboardLayout`) + پوشهٔ `admin/categories/` (۱ فایل: `CategoryProductsPanel` — محصولات هر دسته با افزودن/انتقال/حذف) |
| `src/context/` | `AuthContext`, `AdminAuthContext`, `CartContext`, `WishlistContext` |
| `src/hooks/` | `useStoreSettings`, `useHeaderFooter`, `useSitePages`, `useBannerFonts`, `useStories`, `useTrustBadges`, `useContactChannels`, `usePageMeta`, `useRecentlyViewed`, `useAdultConsent` (وضعیت تأیید سن ۱۸+ با همگام‌سازی زنده), `useMediaQuery` (پاسخ زندهٔ `matchMedia` برای رندر تک‌نسخه‌ای دسکتاپ/موبایل), `useFocusTrap` (حبس فوکوس کیبورد در مودال + برگشت فوکوس به عنصر مبدأ) |
| `src/services/` | لایهٔ تماس با API (axios) — `api.ts`، `productFilters.ts`، `popups.ts`، `support.ts`، `contactChannels.ts`، `wishlist.ts`، … |
| `src/utils/` | `storageKeys.ts` (کلیدهای localStorage + مهاجرت از کلیدهای قدیمی)، `guestAccessCode.ts` (نرمال/قالب کد پیگیری مهمان)، `theme.ts`، `seo.ts`، `structuredData.ts`، `price.ts`، `jalali.ts`، `adminPermissions.ts`، `adminNavItems.ts`، `adminSidebarLayout.ts` (چیدمان سایدبار + `ADMIN_SIDEBAR_GROUP_LABELS`)، `adminSearchIndex.ts` (فهرست/جست‌وجوی زیرمنوهای پنل)، `adultGate.ts` (تأیید سن ۱۸+ در localStorage)، `images.ts`، `banner*.ts`، `supportChat.ts`، `analytics.ts` (تنها درگاه رویداد GA4/GTM: `initAnalytics`/`trackEvent`/`trackPageView`؛ بدون `VITE_GA4_ID`/`VITE_GTM_ID` هیچ اسکریپتی بارگذاری نمی‌شود)، `announce.ts` (اعلام پیام به ناحیهٔ زندهٔ صفحه‌خوان)، `confirmAction.ts` (دیالوگ تأیید سراسری Promise-محور؛ جای `window.confirm`) |
| `src/test/` | `setup.ts` مشترک تست‌ها (jest-dom + پاک‌سازی DOM و localStorage بعد از هر تست) |
| `src/**/*.test.ts(x)` | تست‌های Vitest کنار همان ماژول: `utils/guestAccessCode`، `utils/storageKeys`، `utils/jalali`، `utils/orderDisplay`، `utils/bannerText`، `utils/adminSearchIndex`، `utils/price`، `utils/adultGate`، `components/Button`، `components/AccountNameMenu`، `services/contactChannels`، `components/StoreChannelsSection`، `pages/AccountOrders`، `services/api`، `components/MobileBottomNav` |
| `src/index.css` | هستهٔ استایل (۱۰۵ خط): `@import "tailwindcss"`، فونت وزیرمتن و بلوک `@theme` با توکن‌های رنگ/شعاع |
| `src/styles/` | ۱۵ فایل CSS به ترتیب سند: `base`، `admin-screens`، `admin-responsive`، `admin-page-widths`، `admin-sidebar-icons`، `admin-responsive-wide`، `storefront`، `admin-components`، `admin-sidebar`، `support-widget`، `support-inbox`، `admin-sidebar-custom`، `jalali-picker`، `theme-preview`، `storefront-extras` (بزرگ‌ترین ۶۹۰ خط؛ نوار پایین موبایل با `--mobile-nav-height` و `--mobile-nav-notch` این‌جاست) |
| `public/` | `manifest.webmanifest`، `sw.js`، `offline.html`، `icons/`، `images/` |
| `scripts/` | `generate-sitemap.mjs` (در `npm run build`) و `generate-pwa-icons.mjs` |
| `vite.config.ts` | پلاگین Tailwind، پلاگین نسخه‌دهی خودکار `sw.js`، پورت ۵۱۷۳/۴۱۷۳ و `host: true` برای تست روی موبایل |
| `vitest.config.ts` | پیکربندی تست فرانت (محیط jsdom، setup مشترک، الگوی `src/**/*.test.{ts,tsx}`) |
| `.oxlintrc.json` | پیکربندی لینتر **oxlint** (جایگزین ESLint — TypeScript 7 با `typescript-eslint` سازگار نیست)؛ قواعد hooks خطا و بقیه هشدار |

### مستندات ریشه

| فایل | کاربرد |
|---|---|
| `AGENTS.md` | قواعد اجباری کار در مخزن (برای دستیارهای هوش مصنوعی و توسعه‌دهنده) |
| `.clineignore` | مسیرهای خارج از دسترس ابزارهای هوش مصنوعی: وابستگی‌ها، `dist`، `storage`، لاگ‌ها و فایل‌های `.env` (سرعت و جلوگیری از افشای رمز) |
| `.vscode/settings.json` | تنظیمات **محلی** VS Code (پوشه در `.gitignore` است): `files.watcherExclude` و `search.exclude` برای `node_modules`، `vendor`، `dist`، `backend/storage`، به‌همراه `search.followSymlinks: false` و خاموش‌کردن دریافت خودکار تایپ‌ها |
| `.vscode/extensions.json` | فهرست افزونه‌های پیشنهادی این مخزن (Tailwind، Cline، Cline RTL) و افزونه‌های بی‌ربط (`unwantedRecommendations`: ESLint در حالی که لینتر پروژه oxlint است، HTMLHint، Code Runner، Blazor/Dotnet، IntelliCode، Bracket Pair Colorizer 2) — فقط پیشنهاد غیرفعال‌سازی، بدون حذف خودکار |
| `SITE_GUIDE.md` | راهنمای فارسی رفتار سایت و پنل (برای مدیر فروشگاه) |
| `DEPLOY.md` | چک‌لیست استقرار واقعی (Railway): دو سرویس API/سایت، Volume، Pre-Deploy، Cron، Healthcheck `/up`، نام متغیرها، اسموک تست و عیب‌یابی |
| `DEPLOY_IRAN.md` | استقرار روی هاست ایرانی: توصیهٔ **VPS KVM ۲ هسته/۴GB**، کانفیگ Nginx (دو ساب‌دامین)، PHP-FPM/MySQL، کران، بکاپ offsite S3 ایرانی، حداقل‌های هاست اشتراکی و چک‌لیست خرید |
| `Start.txt` | تاریخچهٔ تغییرات و تصمیم‌های اجرایی |
| `TECHNICAL_GUIDE.md` | همین سند (فنی، مخصوص تحویل/بازبینی) |

---

## ۵) راه‌اندازی محیط توسعه و دستورات

### پیش‌نیازها

- PHP **8.3+** با افزونه‌های استاندارد Laravel (PDO، mbstring، openssl، …)
- Composer 2
- Node.js 20+ و npm
- MySQL 8 (یا SQLite برای راه‌اندازی سریع)

### راه‌اندازی از صفر

```bash
# بک‌اند
cd backend
composer install
cp .env.example .env          # در ویندوز: copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve             # http://localhost:8000

# فرانت‌اند (ترمینال دوم)
cd frontend
npm install
npm run dev                   # http://localhost:5173
```

- `php artisan migrate --seed` دادهٔ اولیه را می‌سازد؛ `AdminUserSeeder` فقط وقتی
  حساب مدیر می‌سازد که `ADMIN_PASSWORD` تنظیم شده باشد (در `production` الزامی است).
- `StoreSeeder` دسته‌بندی/برند/محصولات نمونه (با پالت رنگ هر محصول) و تنظیمات
  پیش‌فرض فروشگاه را می‌سازد؛ برای دیتابیس‌های موجود و پرشده، کامند
  `php artisan products:fill-missing` فیلدهای خالی محصولات را تکمیل می‌کند.
- `php artisan storage:link` برای نمایش تصاویر آپلودی از `/storage/...` لازم است.

### متغیرهای محیطی (فقط نام‌ها، بدون مقدار)

| گروه | کلیدها |
|---|---|
| برنامه | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `FRONTEND_URL` (آدرس SPA برای لینک بازیابی رمز)، `APP_LOCALE`, `APP_FALLBACK_LOCALE` |
| دیتابیس | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| زیرساخت | `SESSION_DRIVER`, `SESSION_LIFETIME`, `CACHE_STORE`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK`, `BROADCAST_CONNECTION` |
| تصاویر | `MEDIA_WEBP` (پیش‌فرض `true`؛ تبدیل خودکار JPG/PNG به WebP در بارگذاری)، `MEDIA_WEBP_QUALITY` (۸۲)، `MEDIA_WEBP_MAX_WIDTH` (۱۹۲۰؛ ۰ = بدون تغییر اندازه) |
| عمر توکن API | `SANCTUM_EXPIRATION` (دقیقه؛ پیش‌فرض `43200` = ۳۰ روز؛ `0` = بدون انقضا) |
| CORS | `CORS_ALLOWED_ORIGINS` (پیش‌فرض: `http://localhost:5173,http://localhost:4173`) |
| پرداخت | `PAYMENT_MODE` (`demo`/`disabled`), `PAYMENT_DEMO_ENABLED`, `COD_MAX_TOTAL` (سقف مبلغ سفارش پرداخت در محل به تومان؛ ۰ = بدون سقف), `COD_FEE` (کارمزد ثابت سفارش پرداخت در محل به تومان؛ ۰ = بدون کارمزد), `PAYMENT_GATEWAY` (درایور پیش‌فرض پرداخت آنلاین؛ پیش‌فرض `manual`), `PAYMENT_MANUAL_ENABLED`, `PAYMENT_CARD_NUMBER` (بدون آن کارت به کارت خاموش است), `PAYMENT_CARD_HOLDER`, `PAYMENT_MANUAL_DEADLINE_MINUTES` (پیش‌فرض ۱۲۰), `PAYMENT_FAKE_ENABLED` (درایور آزمایشی؛ فقط خارج از production) |
| انبار | `INVENTORY_LOW_STOCK_THRESHOLD` (آستانهٔ پیش‌فرض هشدار موجودی کم؛ پیش‌فرض ۵؛ ۰ = فقط موجودی صفر), `INVENTORY_LOW_STOCK_NOTIFY_COOLDOWN_HOURS` (فاصلهٔ حداقلی اعلان‌های موجودی کم؛ پیش‌فرض ۲۴) |
| مدیر اولیه | `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` |
| پیام‌رسانی | `MESSAGING_TIMEOUT`, `MESSAGING_AUDIENCE_LIMIT` |
| پیامک | `SMS_ENABLED`, `SMS_DRIVER` (`kavenegar`/`smsir`/`custom`), `SMS_API_KEY`, `SMS_SENDER`, `SMS_BASE_URL`, `SMS_DEFAULT_RECIPIENT` |
| تلگرام | `TELEGRAM_ENABLED`, `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_SUPPORT_LINK` |
| واتساپ | `WHATSAPP_ENABLED`, `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_TEMPLATE_NAME`, `WHATSAPP_TEMPLATE_LANGUAGE`, `WHATSAPP_DEFAULT_RECIPIENT`, `WHATSAPP_SUPPORT_NUMBER`, `WHATSAPP_SUPPORT_LINK` |
| بله | `BALE_ENABLED`, `BALE_BOT_TOKEN`, `BALE_CHAT_ID`, `BALE_BOT_USERNAME`, `BALE_SUPPORT_LINK` |
| چت پشتیبانی | `SUPPORT_CHAT_ENABLED`, `SUPPORT_POLL_SECONDS` (پیش‌فرض ۵), `SUPPORT_WEBHOOK_SECRET` |
| بکاپ | `BACKUP_ENABLED` (زمان‌بندی روزانه روشن/خاموش), `BACKUP_DISK` (نام دیسک مقصد؛ پیش‌فرض `local`), `BACKUP_PATH` (پیشوند مسیر؛ پیش‌فرض `backups`), `BACKUP_KEEP_DB` (۱۴), `BACKUP_KEEP_FILES` (۱۴), `BACKUP_ENCRYPTION_KEY` (base64 ۳۲ بایتی از `backup:key`), `BACKUP_WORK_PATH`, `BACKUP_MYSQLDUMP`, `BACKUP_TAR_BINARY`, `BACKUP_DUMP_TIMEOUT`, `BACKUP_TAR_TIMEOUT`, `BACKUP_MYSQL_CLIENT` (کلاینت `mysql` برای `backup:verify`), `BACKUP_MYSQL_CONNECTION_OPTIONS` (گزینه‌های اتصال مشترک دامپ/بازیابی؛ روی Railway: `--ssl-verify-server-cert=OFF`), `BACKUP_VERIFY_ENABLED` (آزمون بازیابی ماهانه؛ پیش‌فرض خاموش), `AWS_*` (برای باکت S3-compatible) |
| هشدار مدیر | `ALERTS_ENABLED`, `ALERTS_CHANNEL` (`telegram`/`bale`), `ALERTS_THROTTLE_MINUTES` (۱۰), `ALERTS_TIMEOUT` — از همان توکن/چت‌آی‌دی کانال پیام‌رسانی استفاده می‌کند |
| فرانت | `VITE_API_URL` (پیش‌فرض کد: `http://127.0.0.1:8000/api/v1`)، `VITE_SITE_URL` (دامنهٔ نهایی سایت برای canonical/og/sitemap)، `VITE_GA4_ID` (Measurement ID گوگل آنالیتیکس ۴) و `VITE_GTM_ID` (شناسهٔ کانتینر GTM) — **فقط یکی از دو شناسهٔ آخر**؛ اگر GTM تنظیم شود GA4 از همان کانتینر مدیریت می‌شود تا رویدادها دوبار شمرده نشوند |

> **آدرس API در فرانت:** `frontend/src/utils/apiOrigin.ts` مقدار `VITE_API_URL` را
> می‌خواند و اگر صفحه با IP شبکهٔ محلی باز شده باشد، به‌طور خودکار نام میزبان
> را با میزبان صفحه هم‌تراز می‌کند. برای تست روی موبایل نیازی به تغییر `.env` نیست.

### دستورات پرکاربرد

| دستور | محل | کار |
|---|---|---|
| `npm run dev` | `frontend` | سرور توسعهٔ Vite (پورت ۵۱۷۳، روی شبکه هم باز) |
| `npm run build` | `frontend` | `vite build` + تولید sitemap در `dist/` |
| `npm run typecheck` | `frontend` | `tsc --noEmit` |
| `npm run test` | `frontend` | اجرای تست‌های Vitest (۶۴ تست در ۱۱ فایل فعلی) |
| `npm run test:watch` | `frontend` | اجرای تست‌ها در حالت watch |
| `npm run lint` | `frontend` | لینت کل سورس با oxlint (۰ هشدار/خطا فعلی) |
| `npm run preview` | `frontend` | پیش‌نمایش build روی ۴۱۷۳ |
| `npm run sitemap` | `frontend` | فقط تولید sitemap |
| `npm run icons` | `frontend` | تولید آیکون‌های PWA |
| `php artisan test` | `backend` | اجرای ۴۹۵ تست PHPUnit (۲۴۸۹ assertion) |
| `php artisan migrate` | `backend` | اجرای مایگریشن‌ها |
| `php artisan db:seed` | `backend` | اجرای سیدرها |
| `php artisan storage:link` | `backend` | لینک عمومی storage |
| `php artisan cache:clear` | `backend` | پاک‌سازی کش (بعد از تغییر محتوا در برخی بخش‌ها لازم است) |
| `php artisan schedule:run` | `backend` | اجرای زمان‌بندی (کرون: هر دقیقه) |
| `php artisan queue:work` | `backend` | پردازش صف (در صورت فعال بودن صف پیام‌ها) |
| `php artisan birthday:greetings [--date=YYYY-MM-DD] [--force] [--dry-run]` | `backend` | اجرای دستی/آزمایشی تبریک تولد |
| `php artisan orders:release-abandoned [--minutes=60] [--limit=200] [--dry-run]` | `backend` | لغو دستی سفارش‌های پرداخت‌نشدهٔ قدیمی و آزادسازی موجودی |
| `php artisan orders:backfill-guest-access-codes [--limit=0] [--dry-run]` | `backend` | ساخت کد پیگیری برای سفارش‌های مهمانِ قبل از نسخهٔ ۱.۱۱؛ اجرای دوباره بی‌خطر است (کد موجود بازنویسی نمی‌شود) |
| `php artisan catalog:purge-legacy [--dry-run]` | `backend` | حذف دائمی اقلام خارج از کاتالوگ پوشاک (محصولاتِ سفارش‌شده فقط غیرفعال می‌شوند) |
| `php artisan pages:legal [--force]` | `backend` | ساخت صفحات رسمی/اعتماد (درباره ما، تماس، قوانین، حریم خصوصی، مرجوعی)؛ `--force` متن پیش‌فرض را بازنویسی می‌کند |
| `php artisan products:sync-sales-count [--dry-run] [--chunk=200]` | `backend` | بازسازی `products.sales_count` از مجموع اقلام سفارش‌های لغونشده (اول با `--dry-run`) |
| `php artisan products:fill-missing [--all] [--dry-run]` | `backend` | تکمیل فیلدهای خالی محصولات (کد کالا، برند از نام، وزن پیش‌فرض دسته، توضیح کوتاه/کامل الگویی، رنگ‌ها و سایزهای پیش‌فرض کاتالوگ لباس زیر با تقسیم موجودی فعلی، تصویر جایگزین آماده)؛ فقط خالی‌ها را پر می‌کند و اجرای دوباره بی‌خطر است؛ `--all` محصولات غیرفعال را هم بررسی می‌کند |
| `php artisan images:webp [--apply] [--path=...]` | `backend` | گزارش/تبدیل تصاویر JPG/PNG به WebP و به‌روزرسانی مسیرهای دیتابیس (نیازمند `ext-gd`/`ext-imagick`؛ پیش‌فرض فقط گزارش) |
| `php artisan images:migrate-legacy [--apply]` | `backend` | گزارش/انتقال مسیرهای قدیمی `products/` به `product-images/{id}/` و شمارش باقی‌مانده‌های `public/storage-old` (پیش‌فرض فقط گزارش؛ هیچ فایلی حذف نمی‌شود) |
| `php artisan media:prune [--apply] [--days=1] [--dir=banners]` | `backend` | گزارش/حذف فایل‌های یتیم (بدون ارجاع در دیتابیس) با نقشهٔ `config/media.php`؛ پیش‌فرض فقط گزارش، فایل‌های تازه‌تر از `--days` دست‌نخورده (برای آپلودهای ذخیره‌نشده) |
| `php artisan backup:run [--only=all\|db\|files] [--keep=N] [--no-upload] [--no-encrypt] [--dry-run]` | `backend` | بکاپ دیتابیس (دامپ `mysqldump`) و فایل‌های آپلودی (`tar.gz`) با رمزنگاری AES-256-GCM، آپلود به دیسک مقصد و چرخش نسخه‌ها؛ اول با `--dry-run` |
| `php artisan backup:decrypt <file> [--output=...]` | `backend` | رمزگشایی فایل بکاپ (`.enc`) برای بازیابی روی همین یا سرور دیگر |
| `php artisan backup:key` | `backend` | ساخت کلید تازه برای `BACKUP_ENCRYPTION_KEY` (فقط در env سرور) |
| `php artisan backup:verify [--file=...] [--keep] [--database=...]` | `backend` | آزمون بازیابی واقعی: رمزگشایی، import در دیتابیس دورریز `{db}_restore_*`، مقایسهٔ جدول‌ها/رکوردها با تولید و پاک‌کردن موقت؛ خروجی `1` = این بکاپ قابل بازیابی نیست |
| `php artisan security:check [--strict] [--json]` | `backend` | خودآزمایی امنیتی (debug، کوکی امن، CORS، کلید بکاپ، کانال هشدار، انقضای توکن)؛ خروجی `1` = دست‌کم یک خطای امنیتی و در production هشدار تلگرام |
| `php artisan route:list` | `backend` | فهرست کامل ۲۵۰ مسیر |

### پیشنهاد تنظیمات production

```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
# کرون هر دقیقه:
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

- `PAYMENT_MODE` و `PAYMENT_DEMO_ENABLED` در production نادیده گرفته می‌شوند و
  حالت آزمایشی همیشه خاموش است (`config/payment.php`). پرداخت آنلاین واقعی با
  لایهٔ درگاه (`config('payment.gateway')` + `payment.gateways`) کار می‌کند؛
  درایور `manual` (کارت به کارت) تنها وقتی فعال است که `PAYMENT_CARD_NUMBER`
  تنظیم شده باشد.
- **اعلام به چک‌اوت:** `GET /store-settings` فیلد `payment_online_enabled` را از
  «وجود دست‌کم یک درایور فعال» یا `payment.mode === 'demo'` می‌سازد. وقتی `false`
  باشد، چک‌اوت گزینهٔ «پرداخت آنلاین» را غیرفعال و «پرداخت در محل» را پیش‌فرض
  می‌کند؛ بنابراین بدون درگاه/شمارهٔ کارت، مشتری به خطای `403` در صفحهٔ پرداخت
  نمی‌رسد.
- `COD_MAX_TOTAL` سقف مبلغ سفارش «پرداخت در محل» است؛ خالی/۰ یعنی بدون سقف.
  همین عدد در `GET /store-settings` هم برگردانده می‌شود و چک‌اوت گزینهٔ COD را
  برای مبالغ بیشتر غیرفعال می‌کند (اعتبارسنجی نهایی سمت سرور).
- `COD_FEE` کارمزد ثابت سفارش «پرداخت در محل» (تومان؛ ۰ = بدون کارمزد) است.
  مبلغ در لحظهٔ ثبت سفارش به `total` اضافه و در ستون `orders.cod_fee` ذخیره
  می‌شود؛ سقف `COD_MAX_TOTAL` هم شامل همین کارمزد است و چک‌اوت عدد را از
  `GET /store-settings` می‌خواند.
- `CORS_ALLOWED_ORIGINS` باید دامنهٔ واقعی فرانت را داشته باشد.
- `APP_DEBUG=false` و `APP_ENV=production` الزامی است.
- **چک‌لیست کامل استقرار در `DEPLOY.md` است.** خلاصهٔ نکات production:

| مورد | چرا |
|---|---|
| **Volume روی `backend/storage/app/public`** | دیسک Railway موقتی است؛ بدون آن با هر دیپلوی همهٔ تصاویر آپلودی می‌پرند (یا باید S3 استفاده شود) |
| **Pre-Deploy:** `php artisan migrate --force && (php artisan storage:link \|\| true) && php artisan optimize` | مایگریشن + symlink (روی دیسک موقتی هر دیپلوی لازم است) + کش کانفیگ/روت/ویو |
| **Healthcheck: `/up`** | مسیر سلامت پیش‌فرض لاراول در `bootstrap/app.php` (`health: '/up'`) |
| **Cron سرویس: `php artisan schedule:run` هر دقیقه** | سه تسک `routes/console.php`؛ بدون آن موجودی سفارش‌های رهاشده قفل می‌ماند |
| **`trustProxies(at: '*')`** | پشت پروکسی Railway اسکیم `https` و IP واقعی کلاینت باید تشخیص داده شود (قفل‌شده با `TrustedProxyTest`) |
| **fallback اسپا روی سرویس سایت** | رفرش مسیرهای عمیق `/products/...` و `/account` بدون آن ۴۰۴ می‌دهد (`serve -s dist` یا rewrite به `index.html`؛ `dist/_redirects` هم این fallback را دارد) |
| **`VITE_API_URL` و `VITE_SITE_URL` در زمان build** | Vite مقدارها را inline می‌کند؛ بدون `VITE_SITE_URL` فایل `sitemap.xml` ساخته نمی‌شود |
| **صف** | در کد فعلی هیچ Job صفی وجود ندارد؛ `queue:work` لازم نیست |

---

## ۶) احراز هویت و مجوزها

### مدل احراز هویت

- مسیر اصلی ورود: **کد یک‌بارمصرف پیامکی (OTP)** روی شمارهٔ موبایل —
  `POST /api/v1/auth/otp/request` (ارسال کد) و `POST /api/v1/auth/otp/verify`
  (تایید کد + صدور توکن). مسیر جایگزین: `POST /auth/register` و
  `POST /auth/login` (ایمیل + رمز). خروجی هر دو: `{ message, user, token }`.
- **قواعد OTP** (کلاس `App\Http\Controllers\Api\OtpAuthController`):
  کد ۶ رقمی تصادفی با TTL **۱۲۰ ثانیه**، فقط **هش** کد در کش می‌ماند (کد خام
  نه در دیتابیس و نه در تاریخچهٔ پیام‌ها ذخیره نمی‌شود)، حداکثر **۵ تلاش** برای
  هر کد، فاصلهٔ **۶۰ ثانیه** برای ارسال دوباره، سقف **۱۰ ارسال در شبانه‌روز** به
  ازای هر شماره (کنترل هزینه) و limiter `otp` (۵ درخواست در دقیقه به ازای هر
  شماره). اگر کاربری با آن شماره در `users.phone` نباشد، حساب تازه‌ای با نام
  پیش‌فرض «کاربر بهرنگ شاپ» و بدون ایمیل/رمز ساخته می‌شود و `phone_verified_at`
  ثبت می‌گردد؛ در غیر این صورت همان حساب وارد می‌شود (پاسخ `registered: false`).
  کد با همان درایور پیامک پنل (`MessagingManager::driver('sms')`) ارسال می‌شود،
  بدون ثبت در `outbound_messages`. اگر پیامک تنظیم/فعال نشده باشد پاسخ **۵۰۳**
  با `sms_unavailable: true` است و UI پیشنهاد ورود با رمز می‌دهد.
  حسابِ بدون رمز (ساخته‌شده با OTP) می‌تواند در `/account` اولین رمز خود را
  بدون «رمز فعلی» ثبت کند (`AuthController::changePassword`).
- توکن‌ها از نوع **Sanctum Personal Access Token** با نام `behrang-shop` هستند و
  فرانت آن را در هدر `Authorization: Bearer <token>` می‌فرستد.
- `sanctum.expiration` از `SANCTUM_EXPIRATION` می‌آید و پیش‌فرض **۴۳۲۰۰ دقیقه
  (۳۰ روز)** است؛ مقدار `0` یعنی بدون انقضا (فقط برای اشکال‌زدایی). پس از پایان
  عمر توکن، هر مسیر `auth:sanctum` پاسخ **۴۰۱** می‌دهد. تغییر رمز همچنان همهٔ
  توکن‌ها را حذف می‌کند.
- **رفتار فرانت در ۴۰۱:** اینترسپتور `api` (و `adminApi`) در
  `frontend/src/services/api.ts` توکن منقضی را از `localStorage` پاک می‌کند، نشانهٔ
  یک‌بارمصرف «نشست منقضی شده» را در `sessionStorage` می‌گذارد و رویداد
  `behrang-shop:session-expired` (یا `behrang-shop:admin-session-expired`) را
  می‌فرستد؛ `AuthContext`/`AdminAuthContext` با شنیدن آن کاربر را `null`
  می‌کنند تا گاردهای مسیر، کاربر را به `/login` (یا `/admin/login`) بفرستند.
  صفحهٔ ورود پیام «نشست شما به پایان رسیده است» را از همان نشانه می‌خواند
  (`consumeSessionExpiredNotice`). تست: `TokenExpirationTest` (بک‌اند) و
  `services/api.test.ts` (فرانت).
- ورود ادمین از همان endpoint انجام می‌شود؛ تفاوت در `role = admin` کاربر است.
  فرانت توکن ادمین را جداگانه در `behrang-shop-admin-token` نگه می‌دارد تا
  نشست مشتری و مدیر با هم قاطی نشود (`services/api.ts`).
- پاسخ `user` شامل `admin_role`، `admin_role_label` و آرایهٔ `permissions` است
  (منبع نهایی مجوز همیشه پاسخ سرور است).
- `POST /auth/logout` فقط توکن جاری را حذف می‌کند.
- **بازیابی رمز عبور:** `POST /auth/forgot-password` توکن یک‌بارمصرف می‌سازد و
  با نوتیفیکیشن فارسی `App\Notifications\ResetPasswordNotification` لینک را به
  ایمیل می‌فرستد؛ `POST /auth/reset-password` رمز جدید را ثبت و همهٔ توکن‌های
  قبلی را حذف می‌کند. توکن‌ها در `password_reset_tokens` هستند و انقضای
  پیش‌فرض ۶۰ دقیقه است. پاسخ forgot برای ایمیل موجود و ناموجود یکسان است تا
  شمارش حساب ممکن نباشد. لینک ایمیل از `FRONTEND_URL` ساخته می‌شود.
- شمارهٔ موبایل با `App\Services\Messaging\Support\PhoneNumber` نرمال می‌شود و
  الگوی اعتبارسنجی آن `^09\d{9}$` است.

### میدلویرها

| نام | کلاس | کار |
|---|---|---|
| `auth:sanctum` | Sanctum | کاربر لاگین‌شده را الزام می‌کند؛ در `api/*` پاسخ 401 JSON است |
| `admin` | `AdminMiddleware` | نقش `admin` را الزام می‌کند (403 در غیر این صورت) |
| `admin.permission:<key>` | `EnsureAdminPermission` | مجوز صفحه‌ای مشخص را الزام می‌کند |

ثبت aliasها در `backend/bootstrap/app.php` انجام شده است. **محدودیت نرخ
سراسری روی گروه `api` وجود ندارد** (`throttleApi()` صدا زده نشده است)، اما
دو limiter اختصاصی در `AppServiceProvider::boot()` تعریف و روی مسیرهای حساس
اعمال می‌شود:

| limiter | مسیرها | سقف |
|---|---|---|
| `auth` | `POST /auth/register`، `POST /auth/login`، `POST /auth/forgot-password`، `POST /auth/reset-password`، `POST /auth/otp/verify` | ۱۵ درخواست در دقیقه به ازای هر IP |
| `otp` | `POST /auth/otp/request` | ۵ درخواست در دقیقه به ازای هر شمارهٔ موبایل (بدون شماره: هر IP) |
| `orders` | `POST /orders` | ۲۰ درخواست در دقیقه به ازای هر کاربر (یا IP برای مهمان) |
| `throttle:10,1` | `POST /orders/track` و `POST /orders/recover` | ۱۰ درخواست در دقیقه به ازای هر IP |

پاسخ هر دو limiter، `429` با پیام فارسی و `success: false` است
(`AppServiceProvider::configureRateLimiters`). جدای از آن،
`AuthController::login` تلاش‌های **ناموفق** را برای هر ترکیب ایمیل + IP
می‌شمارد: پنج تلاش ناموفق، پنجرهٔ ۱۵ دقیقه‌ای می‌سازد و پاسخ‌ها `429` با
`retry_after` می‌شوند؛ ورود موفق شمارنده را صفر می‌کند (تست:
`tests/Feature/LoginThrottleTest.php`). مسیرهای پشتیبانی throttle صریح خود را
دارند: `throttle:20,1` (ایجاد/بستن گفتگو)، `throttle:60,1` (ارسال پیام) و
`throttle:120,1` (خواندن گفتگو). CAPTCHA هنوز وجود ندارد (بدهی فنی ۱۳).

### نقش‌ها و مجوزها

نقش‌ها و ماتریس مجوز در `backend/app/Support/AdminRole.php` و آینهٔ فرانت در
`frontend/src/utils/adminPermissions.ts` تعریف شده‌اند. **این دو باید همیشه
هم‌خوان بمانند.**

| مجوز | مدیر ارشد | مدیر محصولات | مدیر سفارش‌ها | پشتیبانی |
|---|:---:|:---:|:---:|:---:|
| `dashboard.view` | ✅ | ✅ | ✅ | ✅ |
| `products.manage` | ✅ | ✅ | — | — |
| `categories.manage` | ✅ | ✅ | — | — |
| `brands.manage` | ✅ | ✅ | — | — |
| `banners.manage` | ✅ | ✅ | — | — |
| `articles.manage` | ✅ | ✅ | — | — |
| `pages.manage` | ✅ | ✅ | — | — |
| `seo.manage` | ✅ | ✅ | — | — |
| `reviews.manage` | ✅ | ✅ | — | — |
| `orders.manage` | ✅ | — | ✅ | ✅ |
| `returns.manage` | ✅ | — | ✅ | ✅ |
| `coupons.manage` | ✅ | — | ✅ | — |
| `customers.manage` | ✅ | — | ✅ | ✅ |
| `messaging.manage` | ✅ | — | — | ✅ |
| `channels.manage` | ✅ | — | — | ✅ |
| `accounting.manage` | ✅ | — | ✅ | — |
| `reports.view` | ✅ | — | ✅ | — |
| `analytics.view` | ✅ | — | ✅ | — |
| `settings.manage` | ✅ | — | — | — |
| `admins.manage` | ✅ | — | — | — |

نکات مهم:

- نقش خالی (`admin_role = null`) برای مدیران قدیمی به‌معنای **مدیر ارشد** است.
- در پنل، بخش‌های «نوار اطلاع‌رسانی»، «استوری‌ها» و «پاپ‌آپ‌ها» با مجوز
  `banners.manage` و بخش‌های «هدر و فوتر» و «نمادها و مجوزها» با
  `settings.manage` محافظت می‌شوند (طبق `App.tsx`).
- صفحهٔ `/admin/login` عمومی است؛ بقیهٔ `/admin/*` پشت `AdminRoute` +
  `AdminPermissionGuard` هستند. مسیر ناشناختهٔ `/admin/*` به `/admin` هدایت می‌شود.

### مدل تهدید و نکات امنیتی

- توکن‌ها در `localStorage` ذخیره می‌شوند → ریسک XSS به‌طور کامل پوشش داده
  نمی‌شود (هیچ CSP مشخصی در فرانت تعریف نشده است). از نسخهٔ ۱.۱۷ عمر توکن
  محدود است (`SANCTUM_EXPIRATION`، پیش‌فرض ۳۰ روز)، ولی **refresh token وجود
  ندارد** و کاربر پس از انقضا باید دوباره وارد شود.
- ثبت‌نام/ورود **rate limit (۱۵ درخواست در دقیقه per IP) و قفل حساب (۵ تلاش
  ناموفق در ۱۵ دقیقه) دارند**، ولی CAPTCHA ندارند. ستون `email_verified_at` وجود
  دارد ولی در ثبت‌نام هرگز پر نمی‌شود و هیچ مسیر/میدلویری آن را الزام نمی‌کند
  (تأیید ایمیل عملاً وجود ندارد).
- وب‌هوک پیام‌رسان‌ها با `SUPPORT_WEBHOOK_SECRET` در مسیر محافظت می‌شود؛
  اگر این مقدار خالی باشد دریافت پیام غیرفعال است.
- تمام پاسخ‌های خطای احراز هویت در `api/*` به‌صورت JSON برمی‌گردند
  (`shouldRenderJsonWhen` در `bootstrap/app.php`).

---

## ۷) مدل داده

۷۳ مایگریشن و ۴۴ مدل. جدول‌ها را می‌توان به شش حوزه تقسیم کرد.

### ۷.۱ کاتالوگ و محصول

| جدول | نکات کلیدی |
|---|---|
| `categories` | درختی (`parent_id`)، `slug`، `is_active`، `sort_order` |
| `brands` | `slug`، `is_active`، `sort_order` |
| `products` | `category_id` (الزامی، `restrictOnDelete`)، `brand_id` (nullable)، `name`، `slug`، `sku`، `card_title`/`card_subtitle` (متن اختصاصی کارت، هر دو nullable)، `price`، `compare_price`، `discount_percent`، `stock`، `weight`، `thumbnail`، `is_active/is_featured/is_new`، `is_adult` (ویژهٔ بزرگسالان ۱۸+؛ فقط در `/adult` دیده می‌شود)، `views_count`، `sales_count`، `is_taxable`، `cost_price`، `is_returnable`، `meta_title/meta_description` |
| `product_images` | چند تصویر برای هر محصول + تصویر اصلی (`alt` قابل ویرایش از پنل) + `width`/`height` ذاتی که هنگام ذخیره از فایل پر می‌شود (رزرو فضا و کاهش CLS) |
| `product_variants` | تنوع‌ها؛ فیلد `size` برای فیلتر سایز و `is_active` |
| `product_colors` | پالت رنگ محصول، `is_active`، `sort_order`، `stock` (موجودی اعلامی هر رنگ؛ `NULL` = ثبت نشده و فقط اطلاعاتی است — موجودی رسمی روی محصول/تنوع است) |
| `product_variant_colors` | ماتریس «موجودی هر رنگ در هر سایز» (`variant_id`+`color_id` یکتا، `stock` عدد صحیح ≥۰)؛ فقط اطلاعاتی و پنل‌محور — سفارش‌ها از آن کم نمی‌کنند |
| `product_pack_items` | اقلام «پک» (چند‌تایی) با رنگ‌های انتخابی |
| `product_reviews` | امتیاز، متن، `status` (تأییدشده/در انتظار)، پاسخ مدیر |
| `product_size_guides` | راهنمای سایز اختصاصی هر محصول (`is_enabled` + محتوا) |
| `wishlist_items` | علاقه‌مندی کاربران (یکتا به‌ازای user+product) |

**قاعدهٔ قیمت مؤثر:** `price - ROUND(price * discount_percent / 100, 0)`.
همین عبارت در فیلتر قیمت، مرتب‌سازی و کارت محصول استفاده می‌شود
(`ProductController::EFFECTIVE_PRICE_SQL`).

### ۷.۲ فروش و سفارش

| جدول | نکات کلیدی |
|---|---|
| `orders` | `user_id` (**nullable** برای سفارش مهمان)، `guest_token` (UUID مرورگر مهمان + یکتایی با `idempotency_key`)، `guest_access_code` (کد پیگیری ۸ کاراکتری یکتا برای بازیابی دسترسی مهمان؛ در پاسخ‌های عادی مخفی است)، `order_number` یکتا، `subtotal/shipping_cost/discount/total`، `cod_fee` (کارمزد ثابت COD، فقط سفارش‌های `cod`؛ ۰ = بدون کارمزد)، `status`، `payment_status`، `payment_method` (`online`/`cod`)، `paid_at`، اطلاعات گیرنده، `notes`، فیلدهای مالیات، `stock_restored_at`، `idempotency_key`، `sales_channel` (پیش‌فرض `other`)، فیلدهای کد تخفیف و حمل‌ونقل |
| `order_items` | محصول، تنوع، رنگ، تعداد، قیمت واحد، `cost_price`، اطلاعات پک |
| `payments` | تراکنش پرداخت آنلاین هر سفارش: `gateway` (`manual`/`fake`/درگاه واقعی)، `status` (`pending`/`awaiting_review`/`paid`/`failed`/`cancelled`/`expired`)، `amount`، `ref_id` (کد پیگیری بانکی)، `authority`، `callback_token` (توکن بازگشت از درگاه)، `payer_reference` (پیگیری اعلامی مشتری در کارت به کارت)، `failure_reason`، `payload`، `claimed_at`/`paid_at`؛ ایندکس‌های `order_id+status` و `gateway+authority`. هر سفارش در هر لحظه فقط یک تراکنش باز دارد و `settle` idempotent است |
| `coupons` | `code` یکتا، `type` (`percent`/`fixed`)، `value`، `min_order_total`، `max_discount`، `usage_limit`/`used_count`، `starts_at`/`expires_at`، `is_active` |
| `return_requests` | درخواست مرجوعی با وضعیت و دلیل |
| `addresses` | دفترچهٔ آدرس کاربر + پرچم پیش‌فرض |
| `shipping_methods` | روش‌های ارسال (پست/پیک/…) + فعال/غیرفعال |
| `shipping_zones` | استان/شهر/منطقه + هزینهٔ اختصاصی + امکان ارسال اکسپرس |
| `shipping_rules` | `type`: `fixed` / `free_over_amount` / `weight_based` / `zone_based`، `threshold_amount`، `amount`، `cost_per_kg`، `priority` |
| `shipments` / `shipment_events` | مرسوله و تاریخچهٔ رهگیری/رویدادها |

**وضعیت‌های سفارش** (`App\Support\OrderStatus`):
`pending` (در انتظار پرداخت) → `processing` → `shipped` → `delivered` و `cancelled`.
`payment_status` حداقل `unpaid` و `paid` را دارد. وضعیت‌های قابل اعلان:
`processing`، `shipped`، `delivered`، `cancelled`.

**روش پرداخت** (`App\Support\PaymentMethod`): `online` (درگاه/demo) و `cod`
(پرداخت در محل). سفارش COD بدون انتظار برای درگاه ساخته می‌شود و از ابتدا
`processing/unpaid` است تا موجودی آزاد نشود؛ `paid_at` زمان ثبت پرداخت را
نگه می‌دارد.

### ۷.۳ محتوا و ظاهر فروشگاه

| جدول | نکات کلیدی |
|---|---|
| `banners` | بنر/اسلایدر + تصویر موبایل + لایه‌های متنی + `image_alt` (سئو) + ابعاد ذاتی `image_width/image_height` و `mobile_image_width/mobile_image_height` (هنگام ذخیره از فایل پر می‌شود) |
| `banner_sections` | موقعیت/چیدمان اسلایدر، تنظیمات اندازه، گردی گوشه، انیمیشن |
| `banner_fonts` | فونت‌های آپلودی برای لایه‌های متنی بنر |
| `announcement_bar_items` | آیتم‌های نوار بالای هدر (متن/تصویر/ویدیو) + تنظیمات نمایش |
| `articles` | مقاله با `slug`، خلاصه، محتوا، کاور، دسته، نویسنده، `is_published` + `published_at`، زمان مطالعه |
| `pages` | صفحات ثابت (درباره ما، قوانین، …) با `slug` و وضعیت انتشار |
| `stories` | استوری‌های صفحهٔ اول + تصویر و لینک |
| `popups` | کمپین پاپ‌آپ: محتوا (عنوان/توضیح/تصویر/CTA/کد تخفیف)، ظاهر (`theme`, `layout`, `image_position`)، هدف‌گیری (`display_pages`, `devices`)، زمان‌بندی (`starts_at`, `ends_at`, `countdown_to`)، قواعد نمایش (`delay_seconds`, `auto_close_seconds`, `frequency`, `close_on_backdrop`, `show_close`)، `is_active`, `sort_order` |
| `trust_badges` | نمادها و مجوزها (اینماد، ساماندهی، …) برای فوتر |
| `contact_channels` | کانال‌های ارتباطی فروشگاه: `key` یکتای `telegram`/`whatsapp`/`bale`/`eitaa`/`instagram`، `title`، `description`، `join_url`/`join_label` (عضویت در کانال)، `chat_url`/`chat_label` (ارسال پیام)، `sort_order`، `is_active` |
| `store_settings` | تنظیمات کلید/مقدار فروشگاه (تماس، مالیات، ارسال، هدر/فوتر، نوار پایین موبایل، صفحهٔ ارسال، بلوک `product_card` برای اطلاعات کارت محصول، …) — `StoreSetting::DEFAULTS` منبع پیش‌فرض‌هاست |

**مقادیر مجاز پاپ‌آپ** (`App\Models\Popup`):
صفحه‌ها `home|products|product|cart|checkout`؛ تم `light|dark|brand`؛
چیدمان `center|bottom|corner`؛ تصویر `top|side`؛ دستگاه `all|desktop|mobile`؛
تکرار `always|session|daily|weekly|once`.

### ۷.۴ پیام‌رسانی و پشتیبانی

| جدول | نکات کلیدی |
|---|---|
| `outbound_messages` | تاریخچهٔ پیام‌های ارسالی (کانال، گیرنده، وضعیت، خطا) |
| `messaging_contacts` | مخاطبان پیام‌رسانی + گروه/برچسب، ایمپورت گروهی |
| `support_conversations` / `support_messages` | گفتگوی چت پشتیبانی با توکن مهمان، وضعیت باز/بسته، کانال |
| `birthday_greetings` | ثبت تبریک‌های تولد ارسال‌شده (برای جلوگیری از ارسال تکراری) |

### ۷.۵ حسابداری و انبار

| جدول | نکات کلیدی |
|---|---|
| `suppliers` | تأمین‌کنندگان |
| `purchase_invoices` / `purchase_invoice_items` | فاکتور خرید + اقلام + وضعیت پرداخت |
| `expenses` | هزینه‌ها |
| `cheques` | چک‌ها + وضعیت (دریافت/خرج/برگشتی) |
| `stock_movements` | دفتر «گردش موجودی»: `product_id`/`variant_id`، `type` (`order`, `order_restored`, `purchase`, `purchase_reversed`, `manual`, `import`)، `quantity` (تغییر خالص: کاهش منفی)، `stock_after` (موجودی پس از تغییر)، `order_id`/`purchase_invoice_id` (مرجع اختیاری)، `user_id` (عامل تغییر)، `note` |

### ۷.۶ پلتفرم

| جدول | نکات کلیدی |
|---|---|
| `users` | `role` (`customer`/`admin`)، `admin_role`، `phone` (**یکتا**؛ شناسهٔ ورود پیامکی)، `phone_verified_at`، `birth_date`، `birthday_greeting_opt_out`؛ `email` و `password` **NULLپذیر** هستند تا حسابِ ساخته‌شده با کد پیامکی بدون ایمیل/رمز کار کند |
| `personal_access_tokens` | توکن‌های Sanctum |
| `password_reset_tokens` | توکن‌های هش‌شدهٔ بازیابی رمز عبور (یک‌بارمصرف، انقضای ۶۰ دقیقه) |
| `admin_notifications` | اعلان‌های درون‌پنل (سفارش جدید، …) |
| `redirects` | ریدایرکت ۳۰۱ بخش «سلامت سئو»: `from_path` (یکتا، نرمال‌شده)، `to_path` (داخلی یا نشانی کامل)، `is_active`، `hits` (شمارندهٔ استفاده) |
| `cache`, `jobs`, `sessions` | زیرساخت Laravel (کش دیتابیسی، صف، نشست) |

---

## ۸) API

- **پیشوند:** `/api/v1` (در `routes/api.php` با `Route::prefix('v1')`).
- **سلامت:** `GET /up` (خارج از پیشوند API).
- **فرمت:** JSON؛ هدر `Accept: application/json` از فرانت همیشه ارسال می‌شود.
- **CORS:** فقط دامنه‌های `CORS_ALLOWED_ORIGINS`؛ کوکی/credentials پشتیبانی نمی‌شود.

### ۸.۱ قراردادهای پاسخ

قالب پاسخ کاملاً یکدست نیست و فرانت هر دو حالت را نرمال می‌کند:

| حالت | نمونه |
|---|---|
| موفق با پیام | `{ "success": true, "message": "...", "data": {...} }` |
| موفق بدون پیام | `{ "success": true, "data": [...] }` یا فقط `{ "data": [...] }` |
| خطای اعتبارسنجی | `422` + `{ "message": "...", "errors": { "field": ["..."] } }` |
| خطای احراز هویت | `401` + `{ "message": "Unauthenticated." }` |
| نبود مجوز | `403` + پیام فارسی |
| پیدا نشدن | `404` |
| محدودیت نرخ | `429` |

- پیام‌های خطا **فارسی** هستند و فرانت معمولاً همان را نمایش می‌دهد.
- فهرست محصولات صفحه‌بندی دارد: `per_page` پیش‌فرض **۱۲** و حداکثر **۴۸**.
- عملیات تغییردهندهٔ محتوا معمولاً `{ success, message, data }` برمی‌گرداند؛
  بعضی اکشن‌های ساده فقط `success/message`.

### ۸.۲ مسیرهای عمومی (فروشگاه)

| متد و مسیر | کار |
|---|---|
| `POST /auth/register`, `POST /auth/login` | ثبت‌نام / ورود با ایمیل و رمز (خروجی: user + token) |
| `POST /auth/otp/request`, `POST /auth/otp/verify` | ورود/ثبت‌نام با کد پیامکی: اولی کد ۶ رقمی می‌فرستد (کد هش‌شده در کش، TTL ۱۲۰s، cooldown ۶۰s، سقف روزانه) و دومی با تایید کد توکن Sanctum می‌دهد (`registered: true` برای حساب تازه)؛ بدون پیامک فعال → `503` |
| `POST /auth/forgot-password`, `POST /auth/reset-password` | بازیابی رمز عبور با توکن ایمیل (پاسخ forgot همیشه عمومی است) |
| `POST /orders` | ثبت سفارش کاربر یا مهمان — مهمان باید `X-Guest-Token` بفرستد و فقط `cod` مجاز است؛ بدنه می‌تواند `utm: {source, medium, campaign, content, term, referrer}` اختیاری داشته باشد (انتساب کمپین؛ سرور پاک‌سازی می‌کند) |
| `POST /orders/track` | رهگیری عمومی سفارش با «شماره سفارش + شماره تماس» |
| `POST /orders/recover` | بازیابی دسترسی مهمان در مرورگر جدید با «شماره سفارش + کد پیگیری»؛ شناسهٔ مرورگر قبلی برمی‌گردد |
| `GET /orders/{orderNumber}`, `POST /orders/{orderNumber}/cancel` | جزئیات/فاکتور و لغو سفارش برای صاحب سفارش: کاربر (Bearer) یا مهمان (`X-Guest-Token`)؛ بدون هویت `401` |
| `GET /products` | فهرست محصولات با فیلتر و صفحه‌بندی |
| `GET /products/featured` | محصولات ویژه |
| `GET /products/newest` | جدیدترین محصولات |
| `GET /products/filters` | گزینه‌ها و شمار هر فست (دسته/برند/سایز/بازهٔ قیمت) |
| `GET /products?adult=1`, `GET /products/filters?adult=1` | فقط کالاهای ویژهٔ ۱۸+ (صفحهٔ `/adult` پس از تأیید سن)؛ رفتار پیش‌فرض همهٔ مسیرهای عمومی این است که کالاهای `is_adult` را برنمی‌گردانند |
| `GET /products/{slug}` | جزئیات محصول + افزایش `views_count` |
| `GET /products/{slug}/reviews` | نظرات تأییدشده |
| `POST /products/{slug}/reviews` | ثبت نظر (نیازمند ورود) |
| `GET /categories`, `GET /categories/{slug}` | دسته‌بندی‌ها (درختی) |
| `GET /brands`, `GET /brands/{slug}` | برندها |
| `GET /banners` | بنرهای فعال + تنظیمات بخش‌ها |
| `GET /banner-fonts`, `GET /banner-fonts/{id}/file` | فونت‌های بنر و فایل فونت |
| `GET /announcement-bar` | آیتم‌های نوار اطلاع‌رسانی |
| `GET /stories` | استوری‌های صفحهٔ اول |
| `GET /popups` | پاپ‌آپ‌های فعالِ داخل بازهٔ زمانی |
| `GET /articles`, `GET /articles/{slug}` | مقالات منتشرشده |
| `GET /pages`, `GET /pages/{slug}` | صفحات ثابت |
| `GET /trust-badges` | نشان‌های اعتماد |
| `GET /seo/redirects`, `POST /seo/redirects/hit` | نقشهٔ ریدایرکت‌های فعال ۳۰۱ (برای build و `RedirectGate`) و شمارش استفاده |
| `GET /feed/google-merchant.xml` (بدون پیشوند `/api/v1`، در `routes/web.php`) | فید RSS 2.0 محصولات فعال برای Google Merchant/Shopping؛ کش ۳۰ دقیقه‌ای `storefront:feed:google-merchant` که `StorefrontCache::flushCatalog/flushSettings` پاک می‌کند |
| `GET /contact-channels` | کانال‌های ارتباطی فعال (لینک عضویت/پیام؛ ۱۰ دقیقه کش) |
| `GET /header-footer` | متن/لینک‌های هدر و فوتر + تنظیمات نوار پایین موبایل (`mobile_nav_enabled`/`mobile_nav_items`/`mobile_nav_quick_links`/`mobile_nav_fab_*`) |
| `GET /store-settings`, `GET /store-settings/tax` | تنظیمات عمومی و مالیات (شامل `cod_max_total`، `cod_fee` و `payment_online_enabled`) + نقشهٔ تصویر پشت کارت‌های دستهٔ صفحهٔ اول: `home_category_cards` (کارت مربع دسکتاپ) و `home_category_cards_mobile` (کارت عریض موبایل؛ خالی = همان تصویر دسکتاپ) — هر دو slug → مسیر فایل |
| `GET /shipping-info` | محتوای صفحهٔ روش‌های ارسال |
| `POST /coupons/check` | اعتبارسنجی کد تخفیف (برای مهمان، فیلد اختیاری `phone` مبنای سقف شخصی است) |
| `GET /support/config` | تنظیمات ویجت چت |
| `POST /support/conversations` | شروع گفتگو (توکن مهمان) |
| `GET /support/conversations/{token}` | خواندن گفتگو |
| `POST /support/conversations/{token}/messages` | ارسال پیام |
| `POST /support/conversations/{token}/close` | بستن گفتگو |
| `GET /support/webhooks/{secret}/whatsapp` | تأیید webhook واتساپ |
| `POST /support/webhooks/{secret}/{channel}` | دریافت پیام از `telegram` / `bale` / `whatsapp` |

**پارامترهای `GET /products`** (از `ProductController`):

| پارامتر | توضیح |
|---|---|
| `search` | جست‌وجو در نام، SKU و توضیح کوتاه با نرمال‌سازی فارسی (ی/ك/نیم‌فاصله) |
| `category` | اسلاگ دسته؛ دستهٔ والد زیردسته‌ها را هم شامل می‌شود |
| `brand` | یک یا چند اسلاگ با کاما: `brand=a,b` |
| `size` | یک یا چند سایز با کاما (نرمال‌سازی می‌شود) |
| `min_price`, `max_price` | روی قیمت **پس از تخفیف** |
| `in_stock` | فقط موجود |
| `discount_only` | فقط تخفیف‌دار |
| `featured` | فقط ویژه |
| `new` یا `is_new` | فقط جدید |
| `sort` | `latest` (پیش‌فرض) / `price_asc` / `price_desc` / `popular` / `discount` |
| `per_page`, `page` | صفحه‌بندی (۱۲ پیش‌فرض، ۴۸ حداکثر) |

**مسیرهای نیازمند ورود (فروشگاه):**

| متد و مسیر | کار |
|---|---|
| `GET /auth/me`, `PUT /auth/profile`, `PUT /auth/password`, `POST /auth/logout` | حساب کاربر |
| `GET/POST /addresses`، `PUT/DELETE /addresses/{id}`، `PATCH /addresses/{id}/default` | دفترچهٔ آدرس |
| `GET/POST /wishlist`، `DELETE /wishlist/{product}` | علاقه‌مندی |
| `GET /orders` | فهرست سفارش‌های حساب کاربر (مشاهده/لغو تک‌سفارش برای مهمان هم باز است) |
| `POST /orders/{orderNumber}/pay` | شروع/ادامهٔ پرداخت آنلاین: انتقال به درگاه (`payment_url`)، دستور «کارت به کارت» (`instructions`) یا پرداخت آزمایشی محلی؛ سفارش COD و سفارش لغوشده `422` و نبود درگاه فعال `403` (idempotent: تراکنش باز را ادامه می‌دهد) |
| `POST /orders/{orderNumber}/pay/manual/claim` | اعلام «پرداخت کردم» با `payer_reference`؛ تراکنش به `awaiting_review` می‌رود و اعلان پنل ثبت می‌شود (پس از پایان مهلت `422`) |
| `GET /payments/callback/{gateway}` | بازگشت از درگاه (عمومی، بدون Sanctum): تایید سمت سرور با `callback_token`، `settle` idempotent و ریدایرکت به `/payment/{orderNumber}?result=success\|failed` |
| `GET /payments/{payment}/fake/start` | شبیه‌سازی صفحهٔ درگاه آزمایشی برای تست مسیر callback (فقط خارج از production، `404` در production) |
| `DELETE /orders/{orderNumber}` | حذف سفارش لغوشده توسط صاحب حساب |
| `POST /orders/{orderNumber}/returns`, `GET /returns` | مرجوعی |

### ۸.۳ مسیرهای پنل مدیریت (`/api/v1/admin/*`)

همه پشت `auth:sanctum` + `admin` هستند و هر گروه علاوه بر آن
`admin.permission:<key>` مخصوص خود را دارد.

| گروه | تعداد مسیر | کنترلر | نمونهٔ کار |
|---|:--:|---|---|
| `dashboard` | ۲ | `AdminController` | آمار کلی + روند فروش |
| `products` | ۱۴ | `AdminProductController`, `AdminProductImageController`, `AdminProductImportController` | CRUD، تصاویر/ترتیب/اصلی، تغییر وضعیت، ایمپورت گروهی و دانلود قالب، انتقال گروهی به دسته‌بندی (`POST /admin/products/assign-category`) |
| `categories` | ۷ | `AdminCategoryController` | CRUD + وضعیت + آپلود تصویر دسته (`POST /admin/categories/image`) |
| `brands` | ۶ | `AdminBrandController` | CRUD + وضعیت |
| `seo` / `redirects` | ۵ | `AdminSeoController` | ممیزی متای محصول/دسته/برند/صفحه + CRUD ریدایرکت ۳۰۱ با شمارندهٔ استفاده (نیازمند `seo.manage`) |
| `orders` | ۵ | `AdminOrderController` | فهرست/جزئیات، تغییر وضعیت، اطلاعات ارسال، ثبت دریافت وجه COD |
| `returns` | ۲ | `AdminReturnRequestController` | فهرست + تغییر وضعیت |
| `coupons` | ۵ | `AdminCouponController` | CRUD + وضعیت |
| `customers` | ۴ | `AdminCustomerController` | فهرست/جزئیات/ساخت/حذف |
| `wishlist` | ۴ | `AdminWishlistController` | آمار علاقه‌مندی و مشتریان |
| `reviews` | ۳ | `AdminProductReviewController` | فهرست، تأیید/رد، پاسخ |
| `banners` | ۷ + ۱ (`banner-appearance`) | `AdminBannerController` | CRUD بنر، آپلود تصویر، ترتیب، وضعیت، ظاهر کلی |
| `banner-sections` | ۲ | `AdminBannerSectionController` | خواندن/به‌روزرسانی چیدمان هر موقعیت |
| `banner-fonts` | ۴ | `AdminBannerFontController` | فهرست/آپلود/حذف/وضعیت فونت |
| `content/category-cards` | ۳ | `AdminHomeCategoryCardController` | تصویر پشت کارت‌های «دسته‌بندی محصولات» صفحهٔ اول (همان مجوز `banners.manage`): فهرست، آپلود در پوشهٔ `category-cards` و حذف |
| `announcement-bar` | ۷ | `AdminAnnouncementBarController` | آیتم‌ها + رسانه + تنظیمات |
| `stories` | ۶ | `AdminStoryController` | CRUD + آپلود تصویر + وضعیت |
| `popups` | ۶ | `AdminPopupController` | CRUD + آپلود تصویر + وضعیت |
| `pages` | ۶ | `AdminPageController` | CRUD + وضعیت |
| `articles` | ۷ | `AdminArticleController` | CRUD + کاور + وضعیت |
| `trust-badges` | ۶ | `AdminTrustBadgeController` | CRUD + تصویر + وضعیت |
| `channels` | ۳ | `AdminContactChannelController` | فهرست پنج کانال ثابت، ذخیره و تغییر وضعیت (نیازمند `channels.manage`) |
| `header-footer` | ۳ | `HeaderFooterController` | خواندن/ذخیرهٔ تنظیمات + بارگذاری لوگوی دکمهٔ شناور نوار پایین (`POST /header-footer/mobile-logo`) |
| `settings` | ۲ | `AdminStoreSettingController` | خواندن/ذخیرهٔ `store_settings` |
| `settings/product-card` | ۲ | `AdminProductCardController` | خواندن/ذخیرهٔ بلوک `product_card` تنظیمات (چه اطلاعاتی روی کارت محصول دیده شود + متن دکمه) — نیازمند `settings.manage` |
| `shipping` | ۲۷ | `AdminShippingController` | روش‌ها، مناطق، قوانین، مرسوله‌ها، استعلام هزینه، صفحهٔ ارسال، تاریخچه |
| `accounting` | ۲۲ | `AdminAccountingController`, `AdminSupplierController`, `AdminPurchaseInvoiceController`, `AdminExpenseController`, `AdminChequeController` | نمای کلی، گزارش، تأمین‌کننده، فاکتور خرید، هزینه، چک |
| `messaging` | ۱۷ | `AdminMessagingController`, `AdminMessagingContactController` | ارسال پیام، تنظیمات، قالب وضعیت سفارش، تبریک تولد، مخاطبان/گروه‌ها/ایمپورت |
| `support` | ۵ | `AdminSupportController` | گفتگوها، پاسخ، تغییر وضعیت، آمار |
| `notifications` | ۳ | `AdminNotificationController` | فهرست، خواندن یکی/همه |
| `admins` | ۴ | `AdminUserController` | مدیریت مدیران و نقش‌ها (نیازمند `admins.manage`) |
| `reports` | ۲ | `AdminReportController` | گزارش فروش + گردش موجودی (`GET /admin/reports/stock-movements` با فیلتر نوع/محصول/تنوع و صفحه‌بندی) |
| `analytics` | ۱ | `AdminAnalyticsController` | تحلیل کمپین‌ها (`analytics.view`): `GET /admin/analytics/traffic?days=30` — فروش/سفارش به تفکیک `utm_source`، `utm_medium`، کمپین، `utm_content` و دامنهٔ `referrer`؛ بدون سفارش لغوشده و با ردیف `(direct)` برای مقادیر خالی |
| `inventory` | ۵ | `AdminInventoryController` | موجودی و انبار (`products.manage`): `GET /admin/inventory` (mode=low/all)، `GET /admin/inventory/summary`، `PATCH /admin/inventory/{kind}/{id}/threshold`، `POST /admin/inventory/stocktake`، `POST /admin/inventory/notify` |

> فهرست دقیق و کامل مسیرها با `php artisan route:list` یا فایل
> `routes/api.php` قابل مشاهده است. در این سند فقط گروه‌بندی و مسئولیت‌ها آمده
> تا حجم سند برای ارسال به هوش مصنوعی معقول بماند.

### ۸.۴ نکات مهم API

- **ایمپورت محصول:** `GET /admin/products/import/template` قالب CSV/Excel
  می‌دهد و `POST /admin/products/import` فایل را می‌خواند
  (`app/Support/Spreadsheet/`).
- **دسته‌بندی و محصول:** فهرست `GET /admin/products` با پارامتر `category_id`
  فقط محصولات مستقیم همان دسته را می‌دهد و با `include_children=1` محصولات همهٔ
  زیردسته‌ها را هم برمی‌گرداند (صفحهٔ `/admin/categories` از همین استفاده می‌کند).
  انتقال/افزودن محصول به دسته با `POST /admin/products/assign-category` و بدنهٔ
  `{ category_id, product_ids[] }` انجام می‌شود (حداکثر ۲۰۰ شناسه در هر بار،
  محصولات یکی‌یکی به‌روزرسانی می‌شوند تا `StorefrontCacheObserver` اجرا شود).
  `products.category_id` اجباری است؛ بنابراین «حذف از دسته» به‌صورت انتقال به
  دستهٔ دیگر انجام می‌شود و حذف کامل محصول همان `DELETE /admin/products/{id}` است.
- **آپلود تصویر:** هر بخش endpoint جدا دارد (`/banners/image`، `/popups/image`،
  `/stories/image`، `/articles/cover`، `/trust-badges/image`،
  `/products/{id}/images`، `/products/size-guide-image`). فایل‌ها در دیسک
  `public` ذخیره و از `/storage/...` سرو می‌شوند. تصاویر JPG/PNG وقتی افزونهٔ
  `gd`/`imagick` سرور فعال باشد به WebP تبدیل می‌شوند
  (`App\Services\Media\WebpConverter`، `config/media.php`) و اگر GD/Imagick نباشد
  فایل اصلی دست‌نخورده می‌ماند. پاسخ آپلود بنر `path`, `url`, `width`, `height`
  برمی‌گرداند.
- **چرخهٔ عمر فایل تصویر:** حذف یا تعویض تصویر بنر فایل را هم پاک می‌کند
  (`App\Services\Media\MediaCleaner`؛ فقط اگر هیچ بنر دیگری — از جمله
  `mobile_image` — به همان مسیر ارجاع نداشته باشد و مسیر داخل `banners/` باشد؛
  تصاویر فرانت مثل `/images/…` هرگز حذف نمی‌شوند). آپلودهای ذخیره‌نشده با
  `POST /admin/banners/images/discard` (حداکثر ۱۰ مسیر، فقط بدون ارجاع) دور
  ریخته می‌شوند و پنل خودش هنگام بستن/انصراف/تعویض تصویر این کار را می‌کند.
  فایل‌های یتیم تاریخی با `php artisan media:prune --apply` (اول بدون `--apply`)
  پاک می‌شوند؛ نقشهٔ «پوشه ← جدول/ستون» در `config/media.php` است و
  `product-size-guides`/`product-images` عمداً در آن نیستند (مسیر داخل JSON)؛
  `mobile-nav` و `category-cards` (تصویر پشت کارت‌های دستهٔ صفحهٔ اول) هم
  به همین دلیل در نقشه نیستند، چون مسیرشان در *مقدار* جدول `store_settings`
  می‌نشیند و خودِ کنترلر همان بخش فایل قبلی را هنگام تعویض/حذف پاک می‌کند.
- **سفارش:** هدر `Idempotency-Key` با UUID **الزامی** است؛ درخواست تکراری همان
  سفارش قبلی را برمی‌گرداند. تکرار دقیق یک ترکیب (محصول + تنوع + رنگ + پک) در
  دو ردیف، `422` می‌دهد.
- **پرداخت:** `POST /orders/{orderNumber}/pay` فقط وقتی
  `config('payment.mode') === 'demo'` و `APP_ENV !== production` باشد کار می‌کند؛
  در غیر این صورت `403`.
- **فست فیلتر:** `GET /products/filters` پاسخ را ۶۰ ثانیه در کش دیتابیسی
  نگه می‌دارد (کلید بر اساس query string). فرانت هم ۲ دقیقه کش حافظه‌ای +
  ادغام درخواست‌های هم‌زمان دارد (`services/productFilters.ts`).

---

## ۹) قواعد دامنه (منطق کسب‌وکار)

### ۹.۱ سفارش، پرداخت، موجودی

- **ثبت سفارش برای مهمان هم باز است.** اگر توکن Sanctum باشد سفارش به حساب
  وصل می‌شود؛ در غیر این صورت هدر `X-Guest-Token` (UUID پایدار مرورگر) الزامی
  است و سفارش فقط با `payment_method = cod` پذیرفته می‌شود (`online` → `422`).
  برای کاربر Idempotency با `(user_id, idempotency_key)` و برای مهمان با
  `(guest_token, idempotency_key)` سنجیده می‌شود. چک‌اوت مهمان در فرانت، روش
  «پرداخت در محل» را قفل می‌کند و پس از ثبت به صفحهٔ رهگیری می‌رود.
- **دسترسی مهمان به سفارش خودش:** همان `X-Guest-Token` برای
  `GET /orders/{orderNumber}` (جزئیات و فاکتور) و
  `POST /orders/{orderNumber}/cancel` هم معتبر است (`OrderController@show/cancel`
  با `findOwnedOrder`). مالکیت با `guest_token` سنجیده می‌شود و بدون هویت پاسخ
  `401` است؛ لغو مهمان فقط برای سفارش `unpaid` و ارسال‌نشده مجاز است و موجودی
  از همان `OrderStockService` برمی‌گردد. مرجوعی و پرداخت آنلاین هنوز فقط برای
  حساب کاربر است.
- هدر `Idempotency-Key` (UUID) الزامی است. اگر همان هویت (کاربر یا مرورگر مهمان)
  با همان کلید قبلاً سفارش داده باشد، پاسخ **همان سفارش** برمی‌گردد (نه سفارش جدید).
- هر ردیف سفارش: `product_id`، `variant_id` (اختیاری)، `quantity`،
  `color_name` (اختیاری) و `pack_colors` (حداکثر ۱۲ رنگ).
- تکرار دقیق یک ترکیب (محصول + تنوع + رنگ + پک) در دو ردیف → خطای `422`.
- در تراکنش ثبت سفارش، موجودی **کم می‌شود**: اگر تنوع انتخاب شده باشد از
  `product_variants.stock`، وگرنه از `products.stock`
  (`OrderController` خطوط ~۳۱۵–۳۲۰).
- با لغو سفارش، موجودی **برمی‌گردد** و `stock_restored_at` ثبت می‌شود تا
  بازگردانی دوباره تکرار نشود. این منطق فقط در
  `App\Services\Orders\OrderStockService` است و هم مسیر لغو مشتری
  (`POST /orders/{orderNumber}/cancel`) و هم کامند زیر از آن استفاده می‌کنند.
- با لغو/بازپرداخت/آزادسازی سفارش رهاشده، سهمیهٔ کوپن هم برگردانده می‌شود:
  `App\Services\Orders\OrderCouponService::release()` در همان تراکنش
  `used_count` را یک واحد کم می‌کند (با شرط مثبت‌بودن، تا منفی نشود).
- **آزادسازی خودکار:** کامند `orders:release-abandoned` هر ۱۰ دقیقه سفارش‌های
  `pending/unpaid` با `stock_restored_at = null` که از مهلت (پیش‌فرض ۶۰ دقیقه)
  قدیمی‌ترند را `cancelled` می‌کند و موجودی را آزاد می‌کند. اگر مهلت وسط پرداخت
  تمام شود سفارش لغو می‌شود؛ پس `--minutes` باید از حداکثر زمان اقامت در درگاه
  بیشتر باشد. مهلت در `routes/console.php` قابل تغییر است
  (تست: `tests/Feature/OrderAbandonedReleaseTest.php`). سفارش‌های
  `payment_method = cod` صریحاً از این کامند مستثنا هستند.
- مبالغ سفارش: `subtotal` از اقلام، `discount` از کد تخفیف، `shipping_cost`
  از قواعد ارسال، مالیات بر اساس تنظیمات فروشگاه و `is_taxable` محصول، و
  `total` نهایی — همه در سمت سرور محاسبه می‌شوند (قیمت فرانت اعتماد نمی‌شود).
- **اطلاعات کارت محصول از پنل (۱.۳۴، توسعه ۱.۶۲):** چه اطلاعاتی روی کارت دیده
  شود (دسته، توضیح، سایز، قیمت، صرفه‌جویی، ارزش افزوده، موجودی، تعداد موجودی،
  بج تخفیف، قلب، نمایش سریع) و متن دکمهٔ پایین کارت، در `store_settings` زیر
  کلید `product_card` ذخیره می‌شود (`StoreSetting::PRODUCT_CARD_DEFAULTS` با پنج
  گروه `grid`/`home`/`rail`/`quick_view`/`detail`، متن دکمه حداکثر ۴۰ کاراکتر و
  خالی = «مشاهده محصول»). **قیمت (`price`)، مبلغ صرفه‌جویی (`savings`) و خط ارزش
  افزوده (`vat`) در هر گروه سوییچ مستقل دارند** (خاموش‌کردن `savings`/`vat` تنها
  همان خط را حذف می‌کند، نه کل ردیف قیمت؛ در پنل با `dependsOn: "price"` قفل
  می‌شوند) و گروه `detail` ردیف قیمت صفحهٔ اختصاصی محصول (`/product/{slug}`) را
  کنترل می‌کند. خواندن در سایت از `GET /store-settings` →
  `useStoreSettings().product_card` و رندر شرطی در `ProductCard` (هر سه variant)،
  `QuickViewModal` و `pages/ProductDetail.tsx`؛ نوشتن با
  `PUT /admin/settings/product-card` (`settings.manage`). پیش‌فرض همهٔ فلگ‌ها
  روشن است (تنها استثنا `rail.vat` که برای حفظ رفتار امروز ریل خاموش است)، پس
  استقرار ظاهر سایت را عوض نمی‌کند. صفحهٔ پنل از انتهای «تنظیمات فروشگاه» به
  بخش محصولات منتقل شد: `/admin/product-cards` (`pages/AdminProductCards.tsx`،
  کامپوننت مشترک `components/admin/product-card/AdminProductCardSettings.tsx`)،
  با آیتم سایدبار «کارت محصول» در گروه فروشگاه (`adminNavItems.ts` +
  `adminSidebarLayout.ts`) و دکمهٔ میان‌بر در سرصفحهٔ `AdminProducts`. تست‌ها:
  `ProductCardSettingsTest` (بک‌اند) و `storeSettings.test.ts` (فرانت).
- **متن اختصاصی کارت هر محصول (۱.۳۵):** دو ستون nullable `products.card_title`
  (۶۰ نویسه) و `card_subtitle` (۹۰ نویسه) — مایگریشن `2026_12_07_000000`؛ در
  `AdminProductController` با `blankToNull()` رشتهٔ خالی به NULL تبدیل می‌شود و
  ویرایش جزئی مقدار قبلی را پاک نمی‌کند. رندر در `ProductCard`/`QuickViewModal`
  با هلپرهای `frontend/src/utils/productCardText.ts`
  (`productCardTitle`/`productCardSubtitle`) و فالبک به `name`/`short_description`؛
  نام واقعی محصول، سئو و نام اقلام سبد خرید دست‌نخورده می‌ماند. فیلد پنل در
  `AdminProductForm` زیر «توضیح کوتاه» («متن روی کارت محصول»). تست:
  `ProductCardTextTest` (بک‌اند) + سه تست `ProductCard.test.tsx` (فرانت).
- **UX بخش پنل (۱.۳۵):** سوییچ وابسته (`stock_count` بدون `stock`) غیرفعال و
  توضیح‌دار، شمارش «۳ از ۹ روشن» برای هر گروه، نشان «تغییرات ذخیره‌نشده» و
  غیرفعال‌بودن ذخیره تا تغییر واقعی، دکمهٔ «بازگردانی پیش‌فرض‌ها» و نوار ذخیرهٔ
  چسبیده به پایین (`sticky bottom-3`) برای موبایل. تست:
  `components/admin/product-card/AdminProductCardSettings.test.tsx`.
- **پیش‌نمایش زندهٔ کارت در پنل (۱.۳۵، بازنویسی ۱.۶۳):** کامپوننت
  `components/admin/product-card/AdminProductCardSettingsPreview.tsx` فرمِ
  ذخیره‌نشده را به‌صورت زنده روی کارت واقعی سایت نشان می‌دهد؛ برای این کار
  `ProductCard` و `QuickViewModal` پراپ اختیاری `settingsOverride` گرفتند و
  وقتی پاس داده شود، تنظیمات سایت نادیده گرفته می‌شود (فقط پنل از آن استفاده
  می‌کند؛ بقیهٔ صفحات دست‌نخورده‌اند). از ۱.۶۳ پیش‌نمایش **بالای فرم و
  تمام‌عرض** است (نه ستون ۳۲۰px) و **چند محصول واقعی** را در همان ظرف‌های
  سایت رندر می‌کند: `grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3` (صفحهٔ
  محصولات)، `grid-cols-2 … lg:grid-cols-4` (صفحهٔ اصلی) و
  `auto-cols-[70%] sm:auto-cols-[44%] lg:auto-cols-[calc((100%-3rem)/4)]`
  (ریل) تا عرض/ارتفاع همان اندازهٔ فروشگاه باشد. تب «صفحهٔ محصول» جعبهٔ قیمت
  و خرید را از کامپوننت مشترک `components/ProductPriceSummary.tsx` می‌سازد —
  همان کامپوننتی که `pages/ProductDetail.tsx` رندر می‌کند — و محصولش را از
  `GET /products` (۱۲ مورد) یا با چسباندن اسلاگ (`GET /products/{slug}`) انتخاب
  می‌کند؛ برای دیدن گالری تصویر و بقیهٔ صفحه، دکمهٔ «دیدن صفحهٔ کامل محصول در تب
  جدید» به `/product/{slug}` لینک می‌دهد و در حالت «دادهٔ آزمایشی» (که محصول
  واقعی نیست) جایش پیام توضیحی می‌آید. این تب عمداً فقط همان ردیفی را می‌سازد که
  تنظیماتش کنترل می‌کند: نسخهٔ ۱.۶۴ کل صفحه را با `iframe` و پل
  `STORAGE_KEYS.productCardPreview` نشان می‌داد و در ۱.۶۵ به‌دلیل سنگینی،
  کلیک‌های واقعی داخل فریم و فایدهٔ کم برگشت خورد (کلید و توابع پل هم پاک شدند).
  بخش «دادهٔ آزمایشی کارت» همهٔ فیلدهای
  مؤثر بر ظاهر (نام، قیمت،
  قیمت قبل، درصد تخفیف، موجودی، دسته‌بندی، سایزها، توضیح کوتاه، مشمول‌مالیات)
  را ویرایش‌پذیر می‌کند و چهار کارت (تخفیف‌دار/بدون تخفیف/ناموجود/بدون ارزش
  افزوده) از همان داده می‌سازد؛ ویرایش هر فیلد حالت آزمایشی را روشن می‌کند.
  لینک‌های کارت با `onClickCapture` غیرفعال‌اند، دکمهٔ چشم پنجرهٔ نمایش سریع را
  با همان تنظیمات ذخیره‌نشده باز می‌کند و دکمهٔ «دیدن پیش‌نمایش» در نوار
  ذخیرهٔ چسبیده (`#card-preview`) مدیر را به بالای صفحه برمی‌گرداند. تست: یک
  کیس در `ProductCard.test.tsx` (`settingsOverride`) و سه کیس در
  `AdminProductCardSettings.test.tsx` (به‌روزشدن زنده + جابه‌جایی تب بدون
  ذخیره، ردیف قیمت + لینک «صفحهٔ کامل محصول»، و چهار کارت دادهٔ آزمایشی با
  ویرایش نام).
- **نمایش ارزش افزوده روی کارت محصول:** `ProductCard` درصد را از
  `GET /store-settings` (`vat_enabled`/`vat_percent`) با هوک `useStoreSettings`
  می‌خواند و فقط برای کالاهای `is_taxable` خط «ارزش افزوده (٪): مبلغ» را زیر
  قیمت نشان می‌دهد (`utils/price.ts::calculateVatAmount` با همان فرمول
  `round(مبلغ × درصد ÷ ۱۰۰)` چک‌اوت). این عدد فقط نمایشی است؛ مبنای سفارش
  همچنان محاسبهٔ سرور است. کارت ریل «محصولات ویژهٔ» صفحهٔ اصلی
  (`variant="rail"`) چیپ سایز و به‌طور پیش‌فرض خط ارزش افزوده را نشان نمی‌دهد تا
  یک‌ردیفه و کم‌ارتفاع بماند؛ این خط حالا با سوییچ `product_card.rail.vat`
  (پیش‌فرض خاموش) کنترل می‌شود و `HomePrice` آن را از `showVat={card.vat}`
  می‌گیرد. ردیف قیمت صفحهٔ اختصاصی محصول هم از `product_card.detail` می‌آید
  (`ProductDetail` با `useStoreSettings().product_card.detail`).
- **موجودی رنگ اطلاعاتی است:** ستون `product_colors.stock` (nullable) را مدیر
  در فرم محصول وارد می‌کند تا معلوم باشد از هر رنگ چند عدد دارد؛ `NULL` یعنی
  «ثبت نشده» و `0` یعنی «تمام شده». ثبت سفارش، لغو و
  `orders:release-abandoned` به این ستون دست نمی‌زنند و موجودی رسمی همان
  `products.stock` / `product_variants.stock` است (`OrderStockService`).
- **ماتریس موجودی سایز×رنگ:** جدول `product_variant_colors` (مایگریشن
  `2026_11_27_000000`) برای هر ترکیب تنوع+رنگ یک `stock` اطلاعاتی نگه می‌دارد.
  فرم محصول پنل آن را به‌صورت `variant_colors: [{variant_index, color_index,
  stock}]` می‌فرستد (ایندکس‌ها به فهرست `variants`/`colors` همان درخواست اشاره
  می‌کنند و `AdminProductController::syncVariantColors` آن‌ها را به شناسهٔ
  واقعی نگاشت می‌کند؛ ماتریس قبلی جایگزین می‌شود) و `show` عمومی/ادمین آن را
  به‌صورت `variant_colors` برمی‌گرداند. در صفحهٔ محصول اگر برای رنگ و سایز
  انتخابی ردیفی با عدد صفر ثبت شده باشد، «تمام شده» نشان داده و دکمهٔ افزودن
  به سبد برای همان ترکیب غیرفعال می‌شود؛ نبود ردیف هیچ محدودیتی نمی‌سازد.
  موجودی رسمی سفارش همچنان `products.stock`/`product_variants.stock` است و
  هیچ‌کدام از مسیرهای سفارش/لغو/`orders:release-abandoned` به این جدول دست
  نمی‌زند.
- **آستانهٔ هشدار موجودی (`low_stock_threshold`):** ستون nullable روی
  `products` و `product_variants` (مایگریشن `2026_12_04_000000`)؛ `NULL` یعنی
  پیش‌فرض `config('inventory.low_stock_threshold')`. تنوع اول آستانهٔ خودش، بعد
  آستانهٔ محصول و در آخر پیش‌فرض را به ارث می‌برد (`effectiveLowStockThreshold`).
  این ستون فقط برای هشدار/گزارش است و در محاسبهٔ سفارش اثری ندارد.
- **انتساب سفارش (UTM + referrer):** شش ستون اختیاری `utm_source`،
  `utm_medium`، `utm_campaign`، `utm_content`، `utm_term` (۱۸۰ کاراکتر) و
  `referrer` (۵۰۰ کاراکتر) روی `orders` (مایگریشن `2026_12_05`). بدنهٔ
  `POST /orders` می‌تواند شیء `utm` بفرستد؛ `OrderController::sanitizeAttribution`
  تگ/کنترل‌کاراکتر را حذف، فاصله‌ها را یکسان و طول را برش می‌دهد و رشتهٔ خالی را
  `NULL` می‌کند تا در گزارش «فروش هر کمپین» قابل اتکا باشد. فرانت انتساب
  اول-تماس نشست را در `sessionStorage` (`behrang-shop-attribution`) نگه
  می‌دارد (`utils/attribution.ts`) و فقط هنگام تسویه می‌فرستد.
- **همگام‌سازی پالت رنگ در پنل (`AdminProductController::syncColors`):** رنگ‌های
  ارسال‌شده به‌روزرسانی/ایجاد و رنگ‌های حذف‌شده پاک می‌شوند. تطبیق نام‌ها با
  `colorNameKey` (ی/ي، ک/ك، نیم‌فاصله، کشیده و اعراب یکی می‌شوند) انجام می‌شود؛
  ردیفی که شناسه ندارد ولی هم‌نام ردیف موجود است **به‌روزرسانی** می‌شود (نه درج
  تکراری؛ پیش‌نیاز «ذخیره و ادامه» در فرم محصول) و شناسهٔ رنگ متعلق به محصول
  دیگر با `422` رد می‌شود تا خطای یکتایی `product_id+name` هرگز به‌صورت `500`
  برنگردد. سمت فرانت، `AdminProductForm::syncSavedRowIds` پس از هر ذخیرهٔ
  بدون خروج، شناسهٔ ردیف‌های تازهٔ رنگ/تنوع را از پاسخ سرور به فرم برمی‌گرداند.
- **لایهٔ درگاه پرداخت (`App\Services\Payments`):** `PaymentGateway` قرارداد
  مشترک است (`key/label/isEnabled/initiate/confirm`) و `PaymentGatewayManager`
  درایورها را از `config('payment.gateways')` می‌سازد. افزودن درگاه واقعی
  (زرین‌پال/آیدی‌پی/…) = یک کلاس تازه + ردیف config + envهای آن؛ مسیرها، جدول
  `payments` و رابط کاربری تغییری لازم ندارند. `PaymentService` تنها جایی است که
  وضعیت `payments`/`orders` را می‌نویسد: `start` (تراکنش باز را ادامه یا تراکنش
  تازه می‌سازد)، `claim` (کارت به کارت → `awaiting_review` + اعلان پنل)،
  `settle` (idempotent: `payment_status=paid`، `paid_at`، `status=processing`،
  بستن تراکنش‌های باز دیگر) و `fail`. تست: `tests/Feature/PaymentGatewayTest.php`.
- **کارت به کارت (`manual`):** `POST /orders/{n}/pay` شمارهٔ کارت (از
  `PAYMENT_CARD_NUMBER`/`PAYMENT_CARD_HOLDER`) و مهلت
  (`PAYMENT_MANUAL_DEADLINE_MINUTES`) را برمی‌گرداند؛ مشتری با
  `POST /orders/{n}/pay/manual/claim` اعلام پرداخت می‌کند و تراکنش تا تایید مدیر
  `awaiting_review` می‌ماند (سفارش هنوز `unpaid` است). تایید/رد همان
  `PATCH /admin/orders/{orderNumber}/payment` است (`ref_id` اختیاری)؛ ادمین از
  همان صفحهٔ مدیریت سفارش‌ها دکمهٔ «ثبت دریافت وجه» را برای سفارش آنلاین هم
  می‌بیند و در صورت نبود تراکنش در انتظار تایید، `422` با پیام روشن می‌گیرد.
  بعد از پایان مهلت، اعلام پرداخت `422` و تراکنش `expired` می‌شود و شروع دوبارهٔ
  پرداخت تراکنش تازه می‌سازد.
- **بازگشت از درگاه:** `GET /payments/callback/{gateway}` عمومی است (درگاه توکن
  Sanctum ندارد) و امنیتش از `payments.callback_token` + `confirm` سمت سرور
  درایور می‌آید؛ بازگشت دوباره پرداخت را تکرار نمی‌کند و کاربر به
  `/payment/{orderNumber}?result=success|failed` برمی‌گردد. درایور `fake` فقط
  خارج از production فعال می‌شود (`PAYMENT_FAKE_ENABLED`) و مسیر `fake/start`
  در production `404` است؛ تست: `test_fake_gateway_callback_settles_order_only_once`.
- **پرداخت آزمایشی محلی:** فقط وقتی `APP_ENV=local` و `PAYMENT_MODE=demo`؛ همان
  رفتار قبلی (پرداخت فوری بدون تراکنش در `payments`) و در production هرگز اجرا
  نمی‌شود. اگر هیچ درگاهی فعال نباشد `POST /orders/{n}/pay` مثل قبل `403` با
  پیام «پرداخت آنلاین فروشگاه فعال نیست.» می‌دهد.
- **رهگیری عمومی:** `POST /orders/track` با «شماره سفارش + شماره تماس» وضعیت،
  اقلام، مبالغ، اطلاعات مرسوله و رویدادهای آن را برمی‌گرداند. شماره تماس در پاسخ
  ماسک می‌شود (`0912***0000`) و این مسیر هیچ تغییری روی سفارش نمی‌دهد
  (throttle: ۱۰ درخواست در دقیقه به ازای IP).
- **کد پیگیری مهمان:** سفارش مهمان کد ۸ کاراکتری یکتا
  (`guest_access_code`، بدون کاراکترهای مبهم I/O/0/1) می‌گیرد که فقط در پاسخ
  ثبت سفارش (و تکرار Idempotency) برگردانده می‌شود و در جزئیات/فاکتور/پنل
  مخفی است (`$hidden` در مدل). با `POST /orders/recover` و
  «شماره سفارش + کد پیگیری» (throttle ۱۰ در دقیقه به ازای IP، مقایسهٔ
  `hash_equals`، پاسخ یکسان برای هر خطا) همان شناسهٔ مرورگر قبلی برگردانده
  می‌شود تا فاکتور و لغو سفارش در مرورگر جدید هم کار کند. سفارش کاربر
  ثبت‌شده کد ندارد و برای سفارش‌های مهمانِ پیش از این مایگریشن، کامند
  `php artisan orders:backfill-guest-access-codes` کد می‌سازد (idempotent؛
  `--dry-run`/`--limit` دارد و کد موجود را بازنویسی نمی‌کند). تست‌ها:
  `tests/Feature/GuestOrderRecoveryTest.php` و
  `tests/Feature/GuestAccessCodeBackfillTest.php`.
- **پرداخت در محل (COD):** سفارش با `payment_method = cod` مستقیماً با
  `status = processing` و `payment_status = unpaid` ساخته می‌شود؛ `pay()` برای
  آن `422` می‌دهد. ادمین می‌تواند بدون تسویه اولیه وضعیت را تا `delivered`
  ببرد و بعد از دریافت وجه با `PATCH /admin/orders/{orderNumber}/payment`
  (`payment_status = paid`) آن را تسویه کند؛ بازگشت به `unpaid` هم برای اصلاح
  خطا مجاز است. همین مسیر برای تسویهٔ «کارت به کارت» سفارش آنلاین هم استفاده
  می‌شود (فقط وقتی تراکنش `awaiting_review` وجود دارد)؛ در غیر این صورت تغییر
  دستی پرداخت سفارش آنلاین `422` می‌گیرد تا آمار فروش دستکاری‌نشدنی بماند.
- **سقف مبلغ COD:** `config('payment.cod_max_total')` (از `COD_MAX_TOTAL`)
  بیشترین مبلغ مجاز سفارش پرداخت در محل است؛ ۰ یعنی بدون سقف. بررسی بعد از
  محاسبهٔ نهایی `total` و داخل تراکنش ثبت سفارش انجام می‌شود، پس با رد شدن،
  موجودی و `used_count` کوپن هم برمی‌گردند. همین عدد در `GET /store-settings`
  برگردانده می‌شود و چک‌اوت گزینهٔ COD را غیرفعال و علت را نشان می‌دهد.
- **کارمزد COD:** `config('payment.cod_fee')` (از `COD_FEE`) مبلغ ثابتی است که
  فقط به سفارش `cod` اضافه می‌شود؛ ۰ یعنی بدون کارمزد. مبلغ در ثبت سفارش سمت
  سرور محاسبه، به `total` اضافه و در `orders.cod_fee` ذخیره می‌شود تا فاکتورهای
  قدیمی با تغییر تنظیمات عوض نشوند. `GET /store-settings` همان عدد را
  برمی‌گرداند و چک‌اوت ردیف کارمزد و مبلغ قابل پرداخت را نشان می‌دهد؛ بررسی
  سقف `COD_MAX_TOTAL` هم شامل کارمزد است. تست: `CodOrderTest`.
- **روشن/خاموش بودن پرداخت آنلاین:** `GET /store-settings` فیلد
  `payment_online_enabled` را از «دست‌کم یک درایور فعال» یا `payment.mode ===
  'demo'` می‌سازد (در production بدون `PAYMENT_CARD_NUMBER` و بدون درگاه واقعی
  `false` است). چک‌اوت با `false` گزینهٔ آنلاین را غیرفعال، «پرداخت در محل» را
  پیش‌فرض و علت را نمایش می‌دهد؛ اگر مبلغ سبد از سقف COD هم رد شود، ثبت سفارش در
  فرانت قفل و پیام «تماس با پشتیبانی» نشان داده می‌شود.
  سرور همچنان مستقل از فرانت `403`/`422` می‌دهد. تست: `AdminStoreSettingTest`.
- **دفتر گردش موجودی (`stock_movements`):** هر تغییر موجودی محصول/تنوع یک ردیف
  در `App\Services\Inventory\StockLedger::record` می‌سازد و `quantity` همیشه
  تغییر خالص است (کاهش منفی) و `stock_after` موجودی پس از تغییر. محل‌های
  صدازدن: `OrderController@store` (با `order_id`)، `OrderStockService::restore`
  (بازگردانی موجودی در هر سه مسیر لغو)، `PurchaseInvoiceService` (ثبت/ویرایش/
  حذف فاکتور خرید)، `AdminProductController` (ویرایش دستی و موجودی اولیه) و
  `ProductImportService` (ایمپورت). ردیف‌ها داخل همان تراکنش عملیات ثبت
  می‌شوند و مقدار صفر ثبت نمی‌شود. گزارش پنل:
  `GET /admin/reports/stock-movements?days=30&type=&product_id=&variant_id=&page=`
  با خلاصهٔ افزایش/کاهش و صفحه‌بندی (تست: `StockMovementTest`).
- **هشدار موجودی کم و شمارش انبار:** هر محصول/تنوع ستون اختیاری
  `low_stock_threshold` دارد؛ NULL یعنی پیش‌فرض `config('inventory.low_stock_threshold')`
  (env: `INVENTORY_LOW_STOCK_THRESHOLD`، پیش‌فرض ۵) و تنوع اول آستانهٔ خودش، بعد
  آستانهٔ محصول و در آخر پیش‌فرض را به ارث می‌برد. `LowStockService::summary()`
  فقط کالاهای فعال را می‌شمارد و `notify()` تا وقتی اعلان خوانده‌نشدهٔ
  `AdminNotification::TYPE_LOW_STOCK` در بازهٔ
  `inventory.low_stock_notify_cooldown_hours` وجود دارد اعلان تازه نمی‌سازد
  (کامند روزانهٔ `inventory:notify-low-stock` و دکمهٔ پنل، با `--force` برای
  ارسال دستی). شمارش انبار از `POST /admin/inventory/stocktake` موجودی شمارش‌شده
  را جای موجودی فعلی می‌گذارد و اختلاف را با `StockLedger` و نوع `stocktake`
  ثبت می‌کند؛ مسیرهای سفارش/لغو دست‌نخورده‌اند (تست: `AdminInventoryTest`).
- **کش ویترین:** پاک‌سازی فقط با کنترلرهای پنل انجام نمی‌شود؛
  `App\Observers\StorefrontCacheObserver` روی محصول/تنوع، دسته، برند، بنر و
  بخش بنر، فونت بنر، نوار اطلاع‌رسانی، پاپ‌آپ، استوری، نشان اعتماد، کانال
  ارتباطی و `store_settings` ثبت شده و `StorefrontCache` را صدا می‌زند. تغییر
  فقط `views_count`/`sales_count` محصول کش را پاک نمی‌کند. کلید فیلترهای محصول
  بر اساس رشتهٔ کوئری ساخته می‌شود، پس به‌جای پاک‌کردن تک‌تک کلیدها نسخهٔ کلید
  (`storefront:products:filters-version`) عوض می‌شود. فید Google Merchant
  (`/feed/google-merchant.xml`) هم کلید `storefront:feed:google-merchant` دارد و
  با `flushCatalog`/`flushSettings` پاک می‌شود (TTL ایمنی ۳۰ دقیقه). تست:
  `StorefrontCacheObserverTest`, `MerchantFeedTest`.
- `sales_channel` پیش‌فرض `other` است (برای تفکیک کانال فروش).

- **شمارندهٔ فروش (`products.sales_count`):** با ثبت سفارش، مجموع `quantity`
  هر محصول در همان تراکنش به `sales_count` اضافه می‌شود
  (`App\Services\Orders\OrderSalesService::record`). هر مسیری که سفارش را لغو
  کند (لغو مشتری، لغو مدیر، کامند `orders:release-abandoned`) همان متد
  `revert` را صدا می‌زند و عدد را برمی‌گرداند؛ کاهش با شرط `sales_count >=
  quantity` انجام می‌شود تا هرگز منفی نشود. مرجوعی/بازپرداخت موجودی را برنمی-
  گرداند، پس شمارنده هم تغییر نمی‌کند. برای هم‌خوان‌کردن دادهٔ قدیمی، کامند
  `php artisan products:sync-sales-count` (با `--dry-run`) شمارنده را از مجموع
  اقلام سفارش‌های لغونشده بازمی‌سازد. پنل هیچ‌جا اجازهٔ ویرایش دستی این ستون را
  نمی‌دهد (تست `AdminProductValidationTest`). تست: `ProductSalesCountTest`.

### ۹.۲ کد تخفیف

- انواع: `percent` (درصدی) و `fixed` (مبلغ ثابت).
- شرایط: `min_order_total`، سقف تخفیف `max_discount` (برای درصدی)،
  `usage_limit`/`used_count`، بازهٔ `starts_at`/`expires_at` و `is_active`.
- **سقف هر کاربر (`per_user_limit`):** جدا از سقف کل. مقدار خالی = بدون
  محدودیت شخصی. برای کاربر، شمارش از سفارش‌های همان `user_id` با همان
  `coupon_code` انجام می‌شود (`Coupon::perUserUsageError`). تصمیم نهایی داخل
  تراکنش ثبت سفارش گرفته می‌شود؛ `POST /coupons/check` هم در صورت وجود توکن،
  همین خطا را پیش از ثبت اعلام می‌کند.
- **سفارش مهمان و `per_user_limit`:** مهمان حساب کاربری ندارد، پس سهمیه به
  شمارهٔ تماس سفارش بسته می‌شود (`Coupon::perPhoneUsageError`)؛ مقایسه روی
  شمارهٔ نرمال‌شده است تا ارقام فارسی/لاتین و قالب‌های `+98`/`09` یک هویت
  حساب شوند. `POST /coupons/check` برای مهمان فیلد اختیاری `phone` را
  می‌پذیرد و همان خطا را زودتر برمی‌گرداند. سفارش‌های `cancelled`/`refunded`
  (چه کاربر و چه مهمان) در شمارش نمی‌آیند تا با لغو، سهمیه آزاد شود. شمارش
  مهمان بین سفارش‌های همان `coupon_code` انجام می‌شود؛ اگر تعداد سفارش‌های
  مهمان زیاد شد، ذخیرهٔ ستون شمارهٔ نرمال‌شده توصیه می‌شود.
- اعتبارسنجی عمومی: `POST /coupons/check` (بدون نیاز به ورود).
- اعمال نهایی و افزایش `used_count` در تراکنش ثبت سفارش انجام می‌شود. کاهش آن
  هنگام لغو مشتری، لغو ادمین، آزادسازی خودکار سفارش رهاشده و بازپرداخت مرجوعی
  از `App\Services\Orders\OrderCouponService` انجام می‌شود تا سقف کل زودتر از
  واقعیت پر نشود (تست‌های `CouponPerUserLimitTest`, `OrderAbandonedReleaseTest`,
  `CodOrderTest`, `ReturnRequestTest`).

### ۹.۳ حمل‌ونقل

سه لایهٔ مستقل:

1. **روش ارسال** (`shipping_methods`): پست، پیک، … (فعال/غیرفعال).
2. **منطقه** (`shipping_zones`): استان/شهر/منطقه + هزینهٔ اختصاصی + پرچم ارسال اکسپرس.
3. **قانون** (`shipping_rules`) با `priority` (عدد بزرگ‌تر = اولویت بالاتر):
   - `fixed`: مبلغ ثابت
   - `free_over_amount`: رایگان بالای `threshold_amount`
   - `weight_based`: `cost_per_kg` × وزن
   - `zone_based`: بر اساس منطقه

استعلام هزینه در پنل: `POST /admin/shipping/quote`. صفحهٔ عمومی
`/shipping-info` از `store_settings` + روش‌های فعال ساخته می‌شود.
مرسوله‌ها (`shipments`) و رویدادهایشان (`shipment_events`) جدا از سفارش
نگه‌داری می‌شوند و امکان اطلاع‌رسانی (`/notify`) دارند.

### ۹.۴ مرجوعی

- مشتری برای سفارش خود درخواست مرجوعی ثبت می‌کند
  (`POST /orders/{orderNumber}/returns`) و فهرست را با `GET /returns` می‌بیند.
- مدیر وضعیت را با `PATCH /admin/returns/{id}/status` عوض می‌کند.
- `products.is_returnable` و `return_policy_days` (پیش‌فرض ۷ روز) در
  تنظیمات فروشگاه، سیاست مرجوعی را مشخص می‌کنند.

### ۹.۵ حسابداری و انبار

- **فاکتور خرید** موجودی را **زیاد** می‌کند و `cost_price` محصول را به‌روز
  می‌رساند (`PurchaseInvoiceService`). ویرایش فاکتور، اختلاف موجودی را
  اعمال می‌کند و حذف فاکتور موجودی را برمی‌گرداند.
- هزینه‌ها (`expenses`) و چک‌ها (`cheques` با وضعیت‌هایی مثل `cleared`) در
  گزارش حساب‌داری و نمای کلی لحاظ می‌شوند.
- گزارش فروش: `GET /admin/reports/sales` و `GET /admin/accounting/report`.

### ۹.۶ محتوا، پاپ‌آپ و استوری

- **پاپ‌آپ:** سرور فقط پاپ‌آپ‌های `is_active` داخل بازهٔ `starts_at/ends_at`
  را برمی‌گرداند. تصمیم «الان نشان بده یا نه» سمت مرورگر است:
  تأخیر، بستن خودکار، دستگاه، صفحهٔ هدف و قاعدهٔ تکرار
  (`always|session|daily|weekly|once`) با کلیدهای
  `behrang-shop-popups-seen` و `behrang-shop-popups-session` مدیریت می‌شود.
- **تنظیمات فروشگاه:** کش ۱۰ دقیقه‌ای (`StoreSetting::CACHE_KEY`). بعد از
  تغییر تنظیمات از پنل، کنترلر کش را پاک می‌کند؛ در صورت تغییر دستی دیتابیس
  `php artisan cache:clear` لازم است.
- **بنر و اسلایدر:** تنظیمات هر موقعیت در `banner_sections` (اندازه، گردی
  گوشه ۰–۴۸px، انیمیشن) و لایه‌های متنی با فونت‌های آپلودی
  (`banner_fonts`) ذخیره می‌شود.
- **استوری:** نمایش در نوار بالای صفحهٔ اول؛ «دیده‌شده» در
  `behrang-shop-stories-seen` نگه‌داری می‌شود.
- **نشان اعتماد:** در فوتر و صفحه‌های محتوایی نمایش داده می‌شود.
- **مقالات:** فقط `is_published = true` و (`published_at` خالی یا `<= اکنون`).
- **کاتالوگ قدیمی:** `php artisan catalog:purge-legacy` اقلام خارج از کاتالوگ
  پوشاک را برای همیشه حذف می‌کند (با `--dry-run` فقط گزارش می‌دهد)؛ محصولی که
  در سفارش/فاکتور استفاده شده باشد حذف نمی‌شود و فقط غیرفعال می‌ماند.
- **صفحات رسمی/اعتماد:** `php artisan pages:legal` پنج صفحهٔ `about`,
  `contact`, `terms`, `privacy`, `returns` را می‌سازد (منتشر + نمایش در فوتر).
  متن‌ها در `App\Support\LegalPages` نگه‌داری می‌شوند و متغیرهایی مثل
  `{{store_name}}`/`{{store_phone}}`/`{{return_policy_days}}` هنگام نمایش در
  `PageController` با تنظیمات فعلی فروشگاه جایگزین می‌شوند. صفحات موجود
  بازنویسی نمی‌شوند مگر با `--force` (تست: `LegalPagesTest`).

### ۹.۷ پیام‌رسانی، پشتیبانی و تولد

- **کانال‌ها:** پیامک (درایورهای `kavenegar`/`smsir`/`custom`)، تلگرام،
  واتساپ Cloud API و بله. فعال‌سازی هر کانال با کلید `*_ENABLED` و توکن
  مربوطه در `.env` انجام می‌شود.
- **محدودیت‌ها:** `MESSAGING_TIMEOUT` (پیش‌فرض ۱۵ ثانیه) و
  `MESSAGING_AUDIENCE_LIMIT` (پیش‌فرض ۳۰۰ گیرنده در هر ارسال انبوه).
- **گزارش ارسال:** هر ارسال در `outbound_messages` با وضعیت/خطا ثبت می‌شود؛
  پنل `/admin/messaging` تاریخچه و امکان حذف پیام را دارد.
- **قالب وضعیت سفارش:** در تنظیمات پیام‌رسانی قابل ویرایش است و با تغییر
  وضعیت سفارش (در صورت فعال بودن) ارسال می‌شود. تست
  `OrderStatusSmsTest` این مسیر را پوشش می‌دهد.
- **چت پشتیبانی:** مهمان بدون حساب با «توکن گفتگو» چت می‌کند
  (`behrang-shop-support-conversation`). ویجت هر
  `SUPPORT_POLL_SECONDS` (پیش‌فرض ۵) پیام‌ها را می‌خواند. مدیر در
  `/admin/support` پاسخ می‌دهد. پیام‌های تلگرام/بله/واتساپ از
  `/support/webhooks/{secret}/{channel}` وارد همین گفتگوها می‌شوند.
- **تبریک تولد:** تاریخ تولد اختیاری در پروفایل + گزینهٔ انصراف
  (`birthday_greeting_opt_out`). دستور `birthday:greetings` هر ۱۵ دقیقه اجرا
  می‌شود، تطبیق تاریخ با **تقویم شمسی** انجام می‌شود، ساعت ارسال و متن از
  تنظیمات پنل خوانده می‌شود و از ارسال تکراری جلوگیری می‌کند. گزینه‌های
  `--date=YYYY-MM-DD`، `--force` و `--dry-run` (فقط نمایش گیرندگان) برای
  اجرای دستی/تست وجود دارد.

### ۹.۸ کانال‌های ارتباطی فروشگاه

- **مدل داده:** `contact_channels` پنج ردیف ثابت دارد (`telegram`، `whatsapp`،
  `bale`، `eitaa`، `instagram`) که مایگریشن می‌سازد؛ پنل فقط همان ردیف‌ها را
  ویرایش می‌کند (ساخت/حذف لازم نیست) و کلید پلتفرم تغییر نمی‌کند.
- **دو لینک مستقل:** `join_url` برای «عضویت در کانال/دنبال‌کردن صفحه» و
  `chat_url` برای «ارسال پیام به اکانت فروشگاه». هر کدام برچسب دکمهٔ خودش
  (`join_label`/`chat_label`) را دارد و برچسب خالی در فرانت با متن پیش‌فرض
  (`services/contactChannels.ts`) پر می‌شود.
- **نرمال‌سازی سمت سرور:** `App\Support\ContactLinks` مقدار ورودی پنل را به لینک
  کامل تبدیل می‌کند: لینک کامل حفظ می‌شود، دامنهٔ بدون پروتکل `https://` می‌گیرد
  و نام کاربری (`@behrangshop`) با پایهٔ همان پلتفرم (`t.me`، `ble.ir`،
  `eitaa.com`، `instagram.com`) ساخته می‌شود. برای واتساپ شمارهٔ موبایل (با
  ارقام فارسی/عربی و `+98`) به `https://wa.me/98...` تبدیل می‌شود و برای
  اینستاگرام لینک پیام به `https://ig.me/m/<username>` می‌رود. مقدار نامعتبر
  `422` با پیام فارسی می‌دهد (تست: `ContactChannelTest`).
- **نمایش:** `GET /contact-channels` فقط ردیف‌های `is_active` را که دست‌کم یک
  لینک دارند برمی‌گرداند (کش ۱۰ دقیقه‌ای `storefront.contact-channels.v1` که با
  هر نوشتن در پنل پاک می‌شود). فرانت با `hooks/useContactChannels.ts` کش
  `behrang-shop-storefront-contact-channels` را نشان می‌دهد و بخش
  `components/StoreChannelsSection.tsx` در صفحه‌های `/register` و `/account`
  رندر می‌شود؛ اگر هیچ کانالی لینک نداشته باشد، بخش کلاً ظاهر نمی‌شود.
- **چیدمان (۱.۱۴):** `/register` دوستونه شد — فرم در ستون اصلی (فیلدها در
  `sm:grid-cols-2`) و ستون باریک چسبان (`lg:sticky`) با بخش کانال‌ها و کارت
  «چرا حساب بسازم؟». در `/account` بخش کانال‌ها بالای ستون کنار (قبل از کارت
  سبد خرید) قرار گرفت و فرم «تغییر رمز عبور» به‌صورت تاشو با `aria-expanded`
  بسته است تا صفحه کوتاه‌تر شود. خودِ `StoreChannelsSection` از شبکهٔ کارت‌های
  دوستونه به **فهرست ردیفی** تغییر کرد (آیکن پلتفرم، عنوان/توضیح `truncate`،
  دو دکمهٔ آیکنی هم‌اندازه با `sr-only` + `title` و پانویس راهنمای آیکن‌ها) تا
  در ستون باریک متن‌ها هم‌تراز بمانند.
- **صفحهٔ مستقل سفارش‌ها (۱.۱۵):** فهرست «سفارش‌های من» از پایینِ `/account`
  حذف شد و به `/account/orders` رفت (`pages/AccountOrders.tsx` + تابع‌های
  نمایش مشترک `utils/orderDisplay.ts` که از `Account.tsx` منتقل شدند: برچسب‌ها،
  رنگ وضعیت‌ها، تصویر کوچک و قواعد «ادامهٔ پرداخت/لغو» — همان شروط سرور در
  `pay()` و لغو). کارت‌ها از تبلت به بالا **دوستونه** (`md:grid-cols-2`)
  چیده می‌شوند تا اسکرول کم شود. نام صاحب حساب
  (`components/AccountNameMenu.tsx`) یک منوی بازشو با دو میان‌بر
  «سفارش‌های من» و «حساب کاربری من» است و در **دو جا** استفاده می‌شود: هدر سایت
  (دسکتاپ: آواتار + نام + فلش؛ موبایل: فقط آیکن کاربر با `variant="icon"`) و
  سربرگ کارت پروفایل `/account` (`variant="page"`). منو با Escape، کلیک بیرون یا
  تغییر مسیر بسته می‌شود و شناسهٔ `aria-controls` با `useId` یکتا می‌ماند چون
  ممکن است دو نمونه هم‌زمان در صفحه باشند. **جای دکمه در هدر (۱.۵۹):** منوی حساب
  **آخرین آیتم هدر و بلافاصله بعد از سبد خرید** است (هم در موبایل و هم دسکتاپ)،
  پس در لبهٔ چپ هدر می‌نشیند و هدر خلوت‌تر می‌شود؛ «خروج از حساب کاربری» هم از
  هدر برداشته و به **تهٔ همین منو** منتقل شد (prop اختیاری `onLogout`؛ آیتم تا
  پایان درخواست `disabled` است و برچسبش «در حال خروج…» می‌شود، بعد از خروج منو
  بسته می‌شود). در صفحهٔ `/account` که دکمهٔ خروج مخصوص خودش را دارد این prop
  داده نمی‌شود، پس آن منو همان دو میان‌بر را دارد. **لنگر منو در حالت راست‌به‌چپ
  (۱.۵۸ و ۱.۵۹):** قاعده این است که منو همیشه **به سمت داخل صفحه** باز شود، یعنی
  لبهٔ منو به همان سمتِ دکمه بچسبد: دکمهٔ نام‌دار سربرگ کارت `/account` در لبهٔ
  راست است و منو با `start-0` به چپ باز می‌شود؛ دکمه‌های هدر (نام‌دار دسکتاپ و
  آیکنی موبایل) در لبهٔ چپ‌اند و منو با `end-0` به راست باز می‌شود. جابه‌جا شدن
  این دو، منو را از کادر/صفحه بیرون می‌زند (۱.۵۸ در دسکتاپ و ۱.۵۹ در موبایل
  دیده شد). عرض منو برای دکمه‌های نام‌دار `w-72` (۲۸۸px) و برای آیکن موبایل
  `calc(100vw-2.5rem)` است (سقف مشترک `calc(100vw-1.5rem)`) تا در صفحهٔ باریک
  تقریباً تمام عرض را بگیرد و زیر هدر وسط‌چین دیده شود؛ توضیح میان‌برها
  `truncate` ندارد (چندخطی با `leading-5`) تا متن کامل دیده شود.
- **واتساپ:** لینک ارسال پیام در فرانت با پارامتر `text` و یک پیام آماده
  (`CONTACT_CHANNEL_GREETING`) باز می‌شود تا گفتگو با متن خالی شروع نشود.
- **تفکیک از پیام‌رسانی خودکار:** این بخش فقط لینک/دکمهٔ ارتباط است؛ ارسال و
  دریافت پیام خودکار همچنان از `Services/Messaging` و وب‌هوک‌های
  `SupportWebhookController` و با توکن ربات‌ها در `.env` انجام می‌شود (۹.۷).

### ۹.۹ محصول و دسته‌بندی در پنل

- **حذف محصول:** `DELETE /admin/products/{product}` فقط وقتی مجاز است که محصول
  در هیچ `order_items`ی نیامده باشد؛ در غیر این صورت پاسخ `409` با پیام فارسی
  برمی‌گردد تا سابقهٔ سفارش‌ها خراب نشود. تصاویر، تنوع‌ها و راهنمای سایز همان
  محصول در همان تراکنش حذف و فایل‌های تصویر از دیسک `public` پاک می‌شوند.
- **اجباری‌بودن دسته:** ستون `products.category_id` غیرقابل‌تهی و
  `restrictOnDelete` است؛ پس محصول «بدون دسته» وجود ندارد. در صفحهٔ
  `/admin/categories` برای خارج‌کردن محصول از یک دسته، از «انتقال به دستهٔ دیگر»
  استفاده می‌شود و برای حذف کامل، دکمهٔ «حذف محصول» (همان مسیر بالا).
- **نمایش محصولات دسته:** کلیک روی شمارندهٔ «محصولات» هر ردیف، پنل
  `CategoryProductsPanel` را باز می‌کند؛ با `include_children=1` محصولات
  زیردسته‌ها هم نمایش داده می‌شوند و جست‌وجو سمت سرور است (هر بار تا ۱۰۰ محصول).
- **افزودن/انتقال گروهی:** `POST /admin/products/assign-category` حداکثر ۲۰۰
  شناسه را در یک تراکنش جابه‌جا می‌کند و محصولات هم‌اکنون در مقصد را رد می‌کند
  (`data.moved`). تمام تغییرها مدل‌محور هستند تا `StorefrontCacheObserver`
  اجرا و کش ویترین پاک شود.
- **محصول جدید در دسته:** لینک «+ محصول جدید» فرم را با
  `/admin/products/new?category_id=...` باز می‌کند و `AdminProductForm` فقط اگر
  آن شناسه در فهرست دسته‌ها باشد، همان را از ابتدا انتخاب می‌کند.

### ۹.۱۰ سئو، متا و ریدایرکت ۳۰۱

- **ممیزی متا:** `GET /admin/seo/audit` محصولات/دسته‌ها/برندها/صفحه‌های فعال را
  می‌گردد و عنوان/توضیح خالی، بلندتر از ۶۰/۱۶۰ کاراکتر و عنوان تکراری را
  برمی‌گرداند (`rows` + `summary` + شمارش آدرس‌های `sitemap`). خودِ متا فقط در
  فرم‌های موجود ویرایش می‌شود؛ این صفحه فرم تکراری ندارد.
- **تغییر اسلاگ ⇒ ریدایرکت:** هر تغییر اسلاگ باید یک ردیف در `redirects` بگیرد
  (`POST /admin/redirects`). مسیرها با `Redirect::normalizePath` یکدست می‌شوند
  (بدون کوئری، با «/» شروع، بدون «/» پایانی)، مبدأ «/» و مقصدِ برابر با مبدأ
  رد می‌شود و `from_path` یکتاست.
- **تحویل ۳۰۱:** سایت SPA است؛ `GET /seo/redirects` نقشهٔ فعال را می‌دهد و
  `scripts/generate-sitemap.mjs` در هر build فایل‌های `dist/_redirects`
  (Netlify/Cloudflare) و `dist/redirects.conf` (nginx) را می‌سازد. `RedirectGate`
  هم همان نقشه را در مرورگر می‌گیرد تا کاربر داخل SPA به ۴۰۴ نخورد؛ برای اینکه
  گوگل ۳۰۱ واقعی ببیند، بعد از تغییر ریدایرکت‌ها یک build/دیپلوی لازم است.
- **شمارشندهٔ استفاده:** `POST /seo/redirects/hit` با هر بار باز شدن مسیر قدیمی
  `hits` را زیاد می‌کند (throttle دارد) تا معلوم شود کدام ریدایرکت هنوز لازم است.

### ۹.۱۱ بخش ویژهٔ بزرگسالان (۱۸+)

- **پرچم محصول:** `products.is_adult` (پیش‌فرض `false`، مایگریشن `2026_12_06`).
  در پنل، فرم محصول تیک «کالای ویژهٔ بزرگسالان (۱۸+)» دارد و فهرست محصولات
  فیلتر «فقط ویژهٔ ۱۸+ / بدون کالای ۱۸+» (`GET /admin/products?adult=yes|no`)
  و برچسب قهوه‌ای‌رنگ «۱۸+» روی کارت‌ها.
- **ایزولاسیون:** `ProductController@listingQuery` همیشه بر اساس پرچم `adult`
  درخواست فیلتر می‌کند؛ بدون آن فقط `is_adult = false` برمی‌گردد. `featured`،
  `newest`، صفحهٔ دسته (`CategoryController@show`)، صفحهٔ برند
  (`BrandController@show`)، شمارش `sitemap` در «سلامت سئو» و فید Google Merchant
  هم کالاهای ۱۸+ را حذف می‌کنند؛ `Catalog` (فست‌ها) از همان کوئری استفاده می‌کند.
- **دروازهٔ سنی (فرانت):** `utils/adultGate.ts` + `hooks/useAdultConsent.ts`
  تأیید را با کلید `behrang-shop-adult-consent` (زمان ISO) فقط در مرورگر کاربر
  نگه می‌دارند (بدون درخواست به سرور). `components/AdultGate.tsx` هشدار ۱۸+،
  دکمهٔ «بله، ۱۸ سال یا بیشتر» و بازگشت به فروشگاه را نشان می‌دهد و در
  `pages/AdultProducts.tsx` (مسیر `/adult`) پیش از هر رندر و پیش از هر درخواست
  محصولات اجرا می‌شود؛ دکمهٔ «خروج از بخش ویژه» تأیید را پاک می‌کند.
- **صفحهٔ محصول:** کالای ۱۸+ در همان `/product/{slug}` باز است ولی تا تأیید سن
  محتوایش رندر نمی‌شود (`adultBlocked` در `ProductDetail`)، در «بازدیدهای اخیر»
  ذخیره نمی‌شود و «محصولات مرتبط» آن با همان پرچم `adult=1` گرفته می‌شود.
- **منو و سئو:** `CategoryMenu` آیتم «بخش ویژه ۱۸+» را جدا از دسته‌ها و با ظاهر
  تیره/رز (آیکن قفل) در انتهای نوار دسکتاپ و یک ردیف مستقل در موبایل نشان
  می‌دهد. صفحهٔ `/adult` با `NO_INDEX_ROBOTS` منتشر می‌شود، `scripts/generate-sitemap.mjs`
  برای آن `Disallow: /adult` می‌نویسد و آدرس `/products?adult=1` در فرانت به
  `/adult` ریدایرکت می‌شود تا دروازهٔ سنی دور زده نشود.
- **تست:** `AdultProductsTest` (۹ تست: ایزولاسیون فهرست/جست‌وجو/ویترین/دسته/فست
  و فید، پرچم‌گذاری و فیلتر پنل) و `frontend/src/utils/adultGate.test.ts`.

### ۹.۱۲ نوار پایین موبایل و دکمهٔ شناور

- **دامنه:** فقط نمای موبایل (کمتر از ۷۶۸px) و فقط صفحه‌های فروشگاه (در
  `Layout`، نه پنل مدیریت). ارتفاع نوار `--mobile-nav-height` و شعاع قوس وسط
  نوار `--mobile-nav-notch` در `styles/storefront-extras.css` است.
- **مدیریت از پنل:** میان‌برها (۲ تا ۴ ردیف: عنوان/نشانی/آیکن/نشان)، ردیف‌های
  «دسترسی سریع» (تا ۶ ردیف: عنوان/توضیح/نشانی/آیکن)، لوگوی دکمهٔ شناور و
  رفتار آن از پنل **هدر و فوتر → «منوی پایین موبایل»** ویرایش می‌شوند (مجوز
  `settings.manage`)؛ کلیدها در `store_settings` با پیشوند `mobile_nav_` و در
  پاسخ عمومی `GET /header-footer` برمی‌گردند. فهرست آیکن‌های مجاز سه‌جا همگام
  است: `NAV_ICONS` (کنترلر)، `MOBILE_NAV_ICONS` (سرویس فرانت) و
  `NAV_ICON_COMPONENTS` (کامپوننت).
- **اعتبارسنجی سرور:** میان‌برها `min:2`/`max:4`، «دسترسی سریع» `max:6`،
  `icon` فقط از فهرست مجاز و `badge` یکی از `none|cart|wishlist`؛ نشانی هر ردیف
  اجباری است و حالت `link` بدون نشانی دکمه `422` می‌دهد. مقدار خرابِ دیتابیس
  هنگام خواندن پاک‌سازی می‌شود (`safeNavIcon`/`safeNavBadge`).
- **نشان و فعال‌بودن:** نشان سبد/علاقه‌مندی از همان Context هدر می‌آید (بدون
  درخواست تازه) و هایلایت از مقایسهٔ مسیر؛ `/products` روی `/product/:slug` هم
  فعال می‌ماند (`isNavItemActive`).
- **ردیف‌های ثابت:** «جست‌وجو در فروشگاه» (فوکوس کادر جست‌وجوی هدر با
  `HEADER_SEARCH_INPUT_ID`) و «بخش ویژهٔ ۱۸+» از پنل ویرایش نمی‌شوند؛ در
  ردیف‌های «دسترسی سریع»، نشانی `/account` برای مهمان خودکار به `/login` می‌رود.
- **دکمهٔ شناور و قوس:** میان دایرهٔ دکمه و مستطیل نوار یک قوس نیم‌دایره بریده
  شده (`mask-image` روی `.mobile-nav-surface`). هندسه از خود دکمه ساخته
  می‌شود: `--mobile-nav-fab` (قطر) + `--mobile-nav-fab-ring` (حلقهٔ فاصله) →
  `--mobile-nav-notch` = نیمهٔ دکمه + حلقه، و مرکز دکمه دقیقاً روی خط بالای نوار
  است؛ پس حلقهٔ ۶پیکسلی دور دکمه یکنواخت می‌ماند. عرض جای خالی وسط
  (`--mobile-nav-slot` = قطر قوس + ۴px) با `flex: 0 0 auto` ثابت است و
  میان‌برها در دو گروه `mobile-nav-group` هم‌عرض پیش/پس آن می‌نشینند تا تب‌های
  کنار قوس و گوشهٔ تب فعال هرگز داخل بریدگی نیایند و دکمه با تعداد فرد میان‌بر
  هم وسط بماند.
- **ظاهر شیشه‌ای:** `.mobile-nav-surface` با
  `color-mix(... 82% , transparent)` + `backdrop-filter: blur(16px)` شیشه است.
  نکته: هیچ والد این لایه نباید `filter`/`mask` بگیرد (backdrop root) وگرنه
  شیشه بی‌اثر می‌شود؛ سایهٔ نرم بالای نوار با گرادیان روی
  `.mobile-nav-shell::before` است. لوگوی آپلودی در پوشهٔ `mobile-nav` دیسک
  public ذخیره و هنگام تعویض فایل قبلی پاک می‌شود؛ خاموش‌کردن نوار از پنل هم
  نوار و هم `.mobile-nav-spacer` را حذف می‌کند.

---

### ۹.۱۳ بکاپ، بازیابی و هشدار خطا

- **دامنهٔ دادهٔ بکاپ:** فقط دیتابیس + `storage/app/public` (تصاویر محصول/بنر/
  دسته، فونت بنر و بقیهٔ آپلودها). پوشه‌های `framework`/`logs` و `public/storage`
  (symlink) عمداً بکاپ نمی‌شوند چون بازسازی‌شدنی‌اند. مسیرهای تصویر در دیتابیس
  **نسبی** هستند؛ به همین دلیل دامپ + آرشیو فایل، روی هر سروری کامل بازیابی می‌شود.
- **کامند `backup:run`:** `mysqldump --single-transaction --quick` (اطلاعات اتصال
  در فایل موقت `--defaults-extra-file` با مجوز ۰۶۰۰، نه در خط فرمان) + `tar -czf`
  از پوشهٔ آپلود؛ سپس gzip، رمزنگاری AES-256-GCM **جریانی** (تکه‌های ۱ مگابایتی
  با nonce/AAD مستقل) و آپلود به دیسک مقصد. متن خام روی سرور نمی‌ماند و نسخهٔ
  موقت هم پاک می‌شود. در هر اجرا `manifest-*.json` با `sha256` هر فایل نوشته می‌شود.
- **TLS کلاینت MySQL:** از MariaDB 11.4 به بعد `--ssl-verify-server-cert` پیش‌فرض
  **روشن** است؛ روی MySQL ابری با گواهی self-signed (Railway) دامپ با خطای
  `2026: TLS/SSL error: self-signed certificate in certificate chain` شکست
  می‌خورد. رفع بدون تغییر کد: `BACKUP_MYSQL_CONNECTION_OPTIONS=--ssl-verify-server-cert=OFF`
  (گزینه به `mysqldump` و `mysql` بازیابی هر دو داده می‌شود و اتصال رمزنگاری‌شده
  می‌ماند). خالی‌بودن آن = رفتار قبلی برای MySQL/MariaDB محلی.
- **چرخش نسخه‌ها:** پیش‌فرض ۱۴ نسخه برای DB و ۱۴ برای فایل‌ها؛ حذف فقط بعد از
  آپلود موفق نسخهٔ تازه انجام می‌شود. زمان‌بندی روزانه `00:30` UTC در
  `routes/console.php` با `withoutOverlapping` است و با `BACKUP_ENABLED=false`
  خاموش می‌شود (اجرای دستی همیشه کار می‌کند).
- **رمزنگاری اجباری است:** اگر `BACKUP_ENCRYPTION_KEY` خالی باشد `backup:run`
  عمداً متوقف می‌شود تا هیچ نسخهٔ خامی روی مقصد ننشیند؛ `--no-encrypt` فقط برای
  آزمون محلی است و در خروجی هشدار می‌دهد. با کلید، فقط `backup:decrypt`
  (با همان کلید) می‌تواند فایل را باز کند؛ از دست رفتن کلید = از دست رفتن بکاپ،
  پس نسخهٔ امن کلید باید جدا از سرور نگه داشته شود.
- **رفتار در شکست آپلود:** فایل رمزنگاری‌شدهٔ محلی حذف نمی‌شود (مسیرش در پیام خطا
  و در `items[].local` برمی‌گردد) و چون استثنا پیش از `prune` پرتاب می‌شود،
  نسخه‌های قبلی مقصد هم دست‌نخورده می‌مانند. چرخش فقط پس از آپلود موفق اجرا
  می‌شود؛ با `--no-upload` هیچ نسخه‌ای از مقصد لمس نمی‌شود و فایل ساخته‌شده
  برای آپلود دستی می‌ماند.
- **خطای S3 قابل پیگیری:** پیام شکست آپلود شامل نام دیسک، مسیر مقصد، اندازه، متن
  خطای دیسک و راهنمای اصلاح است (برای s3: `AWS_ENDPOINT`/`AWS_BUCKET`/کلیدها/
  `AWS_DEFAULT_REGION`، `AWS_USE_PATH_STYLE_ENDPOINT=true` برای R2، مجوز
  `s3:PutObject` و درست‌بودن ساعت سرور). خالی‌بودن اعتبارنامه‌های باکت هم پیش از
  دامپ سنگین با پیام روشن گرفته می‌شود.
- **باینری‌های بکاپ در Production:** ایمج Railpack (FrankenPHP روی Debian 13
  Trixie) به‌طور پیش‌فرض `mysqldump` ندارد؛ در `railpack.json` سرویس API،
  پکیج‌های `mariadb-client` (شامل `mysqldump`/`mariadb-dump`) و
  `mariadb-client-compat` (لینک سازگاری `mysql` که `backup:verify` لازم دارد)
  در هر دو فهرست `buildAptPackages` و `deploy.aptPackages` ثبت شده‌اند. نصب
  **داخل فرایند build** انجام می‌شود و چون Railpack برای PHP ایمیج build و
  deploy را یکی می‌گیرد، باینری‌ها در ایمیج نهایی هم هستند. خطای
  `exec: mysqldump: not found` یعنی ایمیج پیش از این تغییر ساخته شده و باید
  Redeploy شود.
- **هشدار شکست بکاپ:** کامند در صورت خطا (نبود `mysqldump`/`tar`، خطای دامپ،
  خطای آپلود) هشدار تلگرام/بله می‌فرستد (`config/alerts.php`) و کد خروج `1`
  برمی‌گرداند تا Cron هم شکست را ثبت کند.
- **هشدار خطای سرور:** در `bootstrap/app.php` هر استثنای گزارش‌شده به
  `App\Services\Support\AdminAlertService` می‌رود؛ خطاهای عادی کاربر (اعتبارسنجی،
  احراز هویت، ۴۰۴/۴۰۵/۴۲۹) و زیر ۵۰۰ فیلتر می‌شوند و هر هشدار یکتا در بازهٔ
  `ALERTS_THROTTLE_MINUTES` فقط یک‌بار می‌رود. این سرویس مستقیم با Bot API کار
  می‌کند (بدون نوشتن در دیتابیس) تا حتی وقتی دیتابیس خراب است هم هشدار برسد.
- **بازیابی:** `backup:decrypt` → `gunzip` → `mysql < dump.sql` → استخراج
  `tar.gz` در `storage/app/public` → `storage:link` → `migrate --force` →
  `optimize`؛ مراحل کامل و اسموک تست در `DEPLOY.md` §۸.
- **آزمون بازیابی `backup:verify`:** نسخهٔ مقصد را رمزگشایی و در دیتابیس دورریز
  `{db}_restore_*` import می‌کند، فهرست جدول‌ها و تعداد رکورد جدول‌های
  `backup.verify.tables` را با تولید مقایسه و در پایان دیتابیس موقت را حذف
  می‌کند (`--keep` نگه می‌دارد). اگر sha256 فایل با `manifest` نخواند (انتقال
  ناقص باکت) هم شکست می‌خورد. خروجی `1` + هشدار تلگرام دارد. روی SQLite فقط
  فایل بازشده مقایسه می‌شود. زمان‌بندی ماهانهٔ اختیاری:
  `BACKUP_VERIFY_ENABLED=true` (اول هر ماه ۰۳:۳۰ UTC، پیش‌فرض خاموش چون دیتابیس
  موقت روی همان سرور ساخته می‌شود).
- **مقصد باکت:** هر دیسکی از `config/filesystems.php` قابل استفاده است
  (`BACKUP_DISK`). برای S3/R2/B2/MinIO پکیج `league/flysystem-aws-s3-v3` باید
  نصب باشد؛ اگر `BACKUP_DISK` روی دیسکی با درایور `s3` باشد و پکیج نصب نباشد،
  `backup:run` پیام روشن با دستور نصب می‌دهد (به‌جای خطای مبهم Class not found).
  آپلود و چرخش فقط از API لاراول (`put`/`readStream`/`files`/`delete`) استفاده
  می‌کند، پس با هر درایور سازگار است.
- **امنیت پیش‌فرض‌ها:** میدل‌ور `SecurityHeaders` روی همهٔ پاسخ‌ها
  (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`, `Cross-Origin-Opener-Policy` و `Strict-Transport-Security`
  فقط روی https) اعمال می‌شود. در `AppServiceProvider` اگر
  `APP_ENV=production` و `APP_DEBUG=true` باشد، debug در کد خاموش و هشدار لاگ
  می‌شود تا صفحهٔ خطا متغیرهای env را لو ندهد. CORS به `CORS_ALLOWED_ORIGINS`
  به‌علاوهٔ دامنهٔ `FRONTEND_URL` محدود است (بدون `*`).
- **خودآزمایی امنیتی `security:check`:** همین چکلیست دستی را می‌سنجد —
  `APP_DEBUG`/`APP_KEY`/https، نشست (`secure`/`http_only`/`same_site`/`encrypt`
  و درایور)، `SANCTUM_EXPIRATION`، CORS (`*` یا localhost یا خالی = خطا)،
  باقی‌ماندن `ADMIN_PASSWORD` در env، ایمیل دموی ادمین، کلید/دیسک/وضعیت بکاپ،
  درایور S3 و اعتبارنامهٔ باکت، `ALERTS_ENABLED` و قابل‌استفاده‌بودن کانال هشدار،
  `PAYMENT_MODE` و سقف COD. مقدار محرمانه هرگز چاپ نمی‌شود (فقط
  «تنظیم‌شده/خالی»). `--strict` هشدارها را هم شکست حساب می‌کند و `--json` خروجی
  ماشین‌خوان برای CI می‌دهد؛ در production با وجود خطا، هشدار تلگرام هم می‌رود.


## ۱۰) فرانت‌اند

### ۱۰.۱ مسیرها

**فروشگاه (عمومی):**

| مسیر | صفحه |
|---|---|
| `/` | خانه (بنر، دسته‌ها، استوری، محصولات ویژه/جدید، مقالات) |
| `/products` | فهرست محصولات + فیلتر آکاردئونی + مرتب‌سازی + صفحه‌بندی |
| `/product/:slug` | جزئیات محصول (گالری، رنگ، سایز، پک، نظرات، راهنمای سایز) |
| `/adult` | بخش ویژهٔ بزرگسالان (۱۸+): دروازهٔ تأیید سن + فهرست/فیلتر کالاهای `is_adult` (noindex و بیرون از sitemap) |
| `/size-guide`, `/shipping-info` | راهنمای سایز و روش‌های ارسال |
| `/articles`, `/articles/:slug` | مقالات |
| `/pages/:slug` | صفحات ثابت |
| `/cart`, `/wishlist` | سبد خرید و علاقه‌مندی |
| `/checkout`, `/payment/:orderNumber` | تسویه (انتخاب پرداخت آنلاین/در محل) و پرداخت آنلاین |
| `/login`, `/register` | ورود/ثبت‌نام — `/login` دو تب دارد: «ورود با پیامک» (پیش‌فرض؛ شماره → کد ۶ رقمی با شمارش معکوس ۶۰ ثانیه) و «ورود با رمز» (ایمیل + رمز) |
| `/forgot-password`, `/reset-password/:token` | فرم فراموشی رمز و تعیین رمز جدید (لینک ایمیل) |
| `/track-order` | رهگیری عمومی سفارش (شماره سفارش + تلفن، بدون ورود) |
| `/account`, `/account/orders/:orderNumber` | حساب کاربری (اطلاعات، آدرس‌ها، تغییر رمز) و جزئیات سفارش |
| `/account/orders` | «سفارش‌های من»: کارت‌های دوستونه سفارش‌ها + ادامهٔ پرداخت/لغو سفارش پرداخت‌نشده |
| `/account/orders/:orderNumber/invoice` | فاکتور/رسید چاپی مشتری (چاپ مرورگر → Save as PDF؛ بدون هدر/فوتر سایت) |
| `*` | صفحهٔ ۴۰۴ با جست‌وجو |

**پنل مدیریت:** `/admin/login` عمومی؛ بقیه زیر `/admin` با `AdminLayout`:

`/admin` (نمای کلی)، `products`, `products/create`, `products/:id/edit`,
`categories`, `brands`, `seo`, `orders`, `returns`, `coupons`, `customers`,
`customers/:customerId`, `wishlist`, `admins`, `messaging`, `support`,
`accounting`, `shipping`, `content`, `banners`, `announcement-bar`,
`trust-badges`, `channels`, `stories`, `popups`, `header-footer`, `articles`,
`reports`, `settings`, `reviews`.

همهٔ صفحه‌ها `lazy()` هستند و `Suspense` یک fallback سادهٔ «در حال بارگذاری
صفحه...» دارد. خطاهای رندر با `RouteErrorBoundary` گرفته می‌شوند.

**جست‌وجوی پنل:** دکمهٔ نوار بالا یا `Ctrl/⌘ + K` دیالوگ جست‌وجو را باز می‌کند.
فهرست نتایج از `utils/adminSearchIndex.ts` ساخته می‌شود: همهٔ آیتم‌های منوی مجاز
این مدیر + زیرصفحه‌های واقعی (فعلاً `products/create`)؛ هر نتیجه «والد» (گروه منو)
و برای زیرصفحه‌ها «زیرمنو» را نشان می‌دهد. جست‌وجو با نرمال‌سازی فارسی (ي/ك
عربی، نیم‌فاصله، کشیده و ارقام) و تطبیق همهٔ کلمه‌ها انجام می‌شود؛ ناحیهٔ نتایج
مستقل اسکرول می‌شود (پس همهٔ زیرمنوها حتی در ارتفاع کم قابل انتخاب‌اند) و
`↑`/`↓`/`Enter`/`Esc` پشتیبانی می‌شود.

### ۱۰.۲ وضعیت و کش سمت کلاینت

| Context | مسئولیت |
|---|---|
| `AuthContext` | توکن/کاربر مشتری، ورود، خروج، به‌روزرسانی پروفایل |
| `AdminAuthContext` | توکن/کاربر مدیر + `permissions` |
| `CartContext` | سبد خرید در `localStorage` (`behrang-shop-cart`) و محاسبات نمایشی |
| `WishlistContext` | علاقه‌مندی مهمان در localStorage و همگام‌سازی با سرور بعد از ورود |

**کلیدهای localStorage** (همه در `utils/storageKeys.ts` با پیشوند
`behrang-shop-`؛ همهٔ کلیدها یک‌جا در همین فایل تعریف شده‌اند):
توکن/کاربر مشتری و مدیر، سبد خرید، علاقه‌مندی، کش دسته‌ها/برندها/تنظیمات/
هدر‌فوتر/نوار اطلاع‌رسانی/نشان‌ها/کانال‌های ارتباطی/استوری‌ها/صفحات/پاپ‌آپ‌ها،
وضعیت دیده‌شدن استوری و پاپ‌آپ، توکن چت پشتیبانی، چیدمان سایدبار و داشبورد
ادمین، تم، تاریخچهٔ جست‌وجو، بازدیدهای اخیر و وضعیت بستن پیشنهاد PWA.

**الگوی کش محتوا:** هر hook (مثل `useStoreSettings` یا `useHeaderFooter`)
ابتدا مقدار کش‌شده را نشان می‌دهد و در پس‌زمینه تازه‌سازی می‌کند؛ به همین دلیل
تغییرات پنل ممکن است با کمی تأخیر دیده شوند.

**کد پیگیری مهمان در فرانت:** شناسهٔ مرورگر مهمان در
`behrang-shop-guest-token` است؛ نمایش/اعتبارسنجی کد با
`utils/guestAccessCode.ts` (`normalizeGuestAccessCode`، `formatGuestAccessCode`
به شکل `ABCD-2345` و `isCompleteGuestAccessCode`) انجام می‌شود و همان منطق
نرمال‌سازی بک‌اند (`App\Support\GuestAccessCode`) را آینه می‌کند.

### ۱۰.۲.۱ تست و لینت

- `npm run test` → `vitest run` با محیط jsdom، setup مشترک `src/test/setup.ts`
  و الگوی `src/**/*.test.{ts,tsx}` (تست‌ها کنار ماژول خودشان‌اند).
- `npm run lint` → oxlint با `.oxlintrc.json`؛ `npm run lint:fix` برای اصلاح
  خودکار. این پروژه ESLint ندارد (ناسازگاری با TypeScript 7).

### ۱۰.۳ UI و طراحی

- طراحی RTL با فونت وزیرمتن (بستهٔ `@fontsource/vazirmatn`).
- تم‌ها: **sage** (پیش‌فرض) و **ocean** با متغیرهای CSS در `index.css`؛
  انتخاب کاربر در `behrang-shop-storefront-theme` ذخیره و با `initTheme()`
  در `main.tsx` اعمال می‌شود.
- **CSS ماژولار:** استایل‌های سراسری در `src/styles/*.css` هستند و در
  `src/main.tsx` *به همان ترتیب سند* ایمپورت می‌شوند (اول `index.css` که
  Tailwind و `@theme` را دارد). Tailwind یوتیلیتی‌ها را تهٔ همان فایل تولید
  می‌کند و همهٔ قواعد سفارشی unlayered هستند (بالاتر از `@layer utilities`)؛
  پس جابه‌جا کردن ترتیب *فایل‌ها* بی‌خطر است ولی ترتیب قواعد *درون* هر فایل
  را باید حفظ کرد، چون بازنویسی‌ها به آبشار وابسته‌اند.
- برای جلوگیری از فلش سفید قبل از بارگذاری CSS، در `index.html` یک استایل
  inline برای `background-color` تعریف شده است.
- اعداد و مبالغ با `utils/price.ts` و تاریخ‌ها با `utils/jalali.ts` قالب‌بندی
  می‌شوند (اعداد فارسی، جداکنندهٔ هزارگان).
- کامپوننت‌های مشترک: `Button`, `ProductCard`, `ProductPriceSummary`,
  `QuickViewModal`,
  `RichTextContent`, `JalaliDatePicker`, `AddressMapPicker` (Leaflet)،
  `SupportWidget`, `StorefrontPopup`, `StoryStrip/StoryViewer`,
  `AnnouncementBar`, `HeaderSearch`, `ThemeSwitcher`, `InstallPwaPrompt`.
- **کارت محصول در سه نما:** `ProductCard` با `variant` سه حالت دارد:
  `grid` (شبکهٔ صفحهٔ محصولات)، `home` (کارت بلند صفحهٔ اصلی با چیپ سایز و
  نشان «انتخاب ویژه») و `rail` (کارت فشردهٔ کاروسل محصولات ویژهٔ صفحهٔ اول:
  تصویر مربعی، بدون چیپ سایز، بدون خط ارزش افزوده و بدون ارتفاع رزروشده؛
  دکمهٔ «مشاهده محصول» با `mt-auto` ته کارت هم‌تراز می‌شود). عرض کارت `rail`
  از خودِ ریل می‌آید (`auto-cols` روی کانتینر: ۷۰٪ موبایل، ۴۴٪ تبلت و ۴ کارت
  در دسکتاپ) و ریل به‌جای `flex` یک گرید تک‌ردیفهٔ `grid-flow-col` است تا
  ارتفاع همهٔ کارت‌ها دقیقاً یکسان بماند؛ دکمه‌های قبلی/بعدی دوطرفه و بر پایهٔ
  مستطیل کارت‌ها (`getBoundingClientRect`) هستند نه `scrollLeft`، تا در RTL
  و موبایل هم درست کار کنند.
- **«جدیدترین محصولات» در موبایل:** شبکه دوستونه (`grid-cols-2 gap-3`) است و
  کارت `home` در موبایل فشرده‌تر رندر می‌شود (تایپوگرافی/پدینگ کوچک‌تر با
  `sm:`/`lg:`) تا با ریل ویژه هم‌شکل و هم‌اندازه باشد؛ در تبلت/دسکتاپ همان
  دو/چهارستونهٔ قبلی.
- **ارزش افزودهٔ کارت محصول:** کارت (`GridPrice`/`HomePrice`) مبلغ مالیات را
  از تنظیمات فروشگاه روی همان کارت نشان می‌دهد تا مشتری قبل از پرداخت هم
  عدد نهایی را ببیند؛ در فرم محصول پنل (`pages/AdminProductForm.tsx` →
  «رنگ‌های محصول») هم برای هر رنگ یک فیلد «موجودی این رنگ» وجود دارد که با
  `colors.*.stock` ذخیره می‌شود.
- **ناوبری پایین موبایل (`MobileBottomNav`):** در نمای موبایل یک نوار ثابت پایین صفحه
  با چهار میان‌بر (خانه، فروشگاه، علاقه‌مندی و سبد خرید با نشان تعداد از همان
  Context هدر) و یک دکمهٔ شناور (FAB) در وسط دیده می‌شود که پنل «دسترسی سریع» را
  باز می‌کند: فوکوس کادر جست‌وجوی هدر (شناسهٔ مشترک `HEADER_SEARCH_INPUT_ID` که از
  `HeaderSearch` اکسپورت می‌شود)، حساب کاربری/ورود، پیگیری سفارش، راهنمای سایز،
  مقالات و بخش ویژهٔ ۱۸+. ارتفاع نوار در متغیر `--mobile-nav-height` است و
  سطحش شیشهٔ نیمه‌شفاف با `backdrop-filter` و قوس وسطِ ماسک‌دار است (هندسه از
  `--mobile-nav-fab`/`--mobile-nav-fab-ring` ساخته می‌شود)،
  `.mobile-nav-spacer` در `Layout` فضای انتهای محتوا را جبران می‌کند و ویجت‌های
  شناور (نصب PWA، ابزار تم، پشتیبانی) در موبایل همان‌قدر بالا می‌روند؛ پنل با
  دکمه، `Esc`، پس‌زمینهٔ تار و هر تغییر مسیر بسته می‌شود و انیمیشن‌ها
  `prefers-reduced-motion` و دارک‌مود را رعایت می‌کنند.
- **دسترس‌پذیری پایه:** `hooks/useFocusTrap.ts` فوکوس کیبورد را در
  `ConfirmDialog` و پاپ‌آپ فروشگاه حبس می‌کند و بعد از بستن به عنصر مبدأ
  برمی‌گرداند. `utils/announce.ts` + `components/LiveAnnouncer.tsx` (سوار در
  `Layout`) ناحیهٔ زندهٔ سراسری می‌سازند؛ افزودن/ناموفق‌بودن افزودن به سبد در
  `CartContext.addToCart` با آن اعلام می‌شود. `utils/confirmAction.ts` +
  `components/ConfirmActionHost.tsx` (سوار در `Layout` و `AdminLayout`)
  دیالوگ تأیید Promise-محور جایگزین `window.confirm` است (تغییر وضعیت/حذف
  محصول، حذف دسته‌بندی و حذف کد تخفیف مهاجرت کرده‌اند؛ در نبود میزبان به
  `window.confirm` برمی‌گردد). توکن `--color-gold` به `#8a5f18` تیره شد
  (کنتراست ۵٫۳۷ روی کرم) و استفاده‌های متنی از `brand-400`/`blush-400` به
  `brand-600`/`blush-600` منتقل شدند؛ آیکن‌های لمسی هدر/فوتر روی حدود
  ۴۴px هستند (هدر موبایل با ارتفاع کمتر و `-my-2` روی آیکن‌ها).
- **دکمه‌های شناور کارت محصول:** حباب علاقه‌مندی و «نمایش سریع» روی
  `ProductCard` دیداری ۳۲px اند (`h-8 w-8`، آیکن ۱۳–۱۴px) تا روی عکس محصول
  کمتر را بپوشانند، ولی ناحیهٔ لمس با شبه‌عنصر `::after` (`after:-inset-1.5`)
  تا حدود ۴۴px باز می‌شود؛ این کلاس‌ها در `WishlistButton` و دکمهٔ نمایش سریع
  هر سه نمای کارت (`grid`/`home`/`rail`) تکرار شده‌اند. **موقعیت این دکمه‌ها
  را فقط فراخوان با `absolute` + `left/top` می‌دهد و در پایهٔ
  `WishlistButton` هیچ کلاس موقعیتی (به‌ویژه `relative`) نباید باشد:** ترتیب
  خروجی Tailwind `absolute` را پیش از `relative` می‌نویسد و وجود `relative`
  در پایه باعث می‌شد دکمه از جای مطلقش بیرون بیفتد (یک دکمه بالا و دیگری
  پایین کارت). فاصلهٔ عمودی دو دکمه ۴۴px است تا حلقهٔ لمسی‌شان روی هم نیفتد
  (شبکه: `top-2.5` + `top-[54px]`، `sm:top-3` + `sm:top-14`؛ صفحهٔ اصلی:
  `top-2` + `top-[52px]`). تست نگهبان: `components/ProductCard.test.tsx`
  (هر دو دکمه باید `absolute` و بدون `relative` باشند و یک `left` مشترک
  داشته باشند). بدنهٔ کارت شبکه هم
  با رندر شرطی بلوک‌های اختیاری (دسته‌بندی، توضیح کوتاه، چیپ سایز، قیمت)
  کوتاه‌تر شد و ارتفاع‌های رزروشدهٔ قبلی فقط برای نام محصول ماند؛ هم‌ترازی
  دکمهٔ پایین کارت‌ها با `mt-auto` + `h-full` حفظ می‌شود.
- **نقشهٔ تغییر ظاهر:** برای پاسخ به «این تغییر ظاهری را از کجا بدهم؟» سند
  `APPEARANCE_MAP.md` در ریشه مرجع است (توکن‌های سه پالت، هدر/فوتر، کارت
  محصول، صفحهٔ محصول، سبد/تسویه، نوار پایین موبایل، پنل، دارک‌مود،
  چک‌لیست تأیید و مسیر تبدیل یک تغییر پرتکرار به کلید `store_settings`).
- **هدر و فوتر فشرده در موبایل:** هدر موبایل `py-2` و جست‌وجوی هدر
  `py-2.5` است و فوتر در موبایل با فاصله/تایپوگرافی کوچک‌تر و فهرست
  «دسترسی سریع» دوستونه (`grid-cols-2`) رندر می‌شود؛ از `sm` به بالا چیدمان
  قبلی حفظ شده است.
- **بارگذاری:** صفحه‌های اصلی skeleton دارند (مقالات، جزئیات مقاله، دسته‌ها،
  جست‌وجوی هدر، گالری محصول، اطلاعات ارسال) و شبکهٔ محصولات `/products` هم
  با ۱۲ کارت اسکلتی (`animate-pulse`) و `aria-busy` نمایش داده می‌شود؛
  صفحه‌های بعدی صفحه‌بندی فقط محو می‌شوند تا ارتفاع نپرد.

### ۱۰.۴ PWA، سئو و متادیتا

- `manifest.webmanifest` با نام، آیکون‌ها، `display: standalone` و
  `background_color` هم‌راستا با پس‌زمینهٔ سایت.
- `public/sw.js` کش نسخه‌دار است و پلاگین `serviceWorkerVersion` در
  `vite.config.ts` در هر build مقدار `VERSION` را از هش فایل‌های
  `dist/assets` بازنویسی می‌کند.
- `offline.html` برای حالت آفلاین.
- سئو: `usePageMeta` (عنوان/توضیح/canonical)، `utils/seo.ts`،
  `utils/structuredData.ts` (JSON-LD محصول/مقاله) و تولید sitemap در
  `npm run build`؛ `robots.txt` و `dist/_redirects` (شامل fallback اسپا
  `/* → /index.html 200`) همیشه ساخته می‌شوند و `sitemap.xml` فقط وقتی
  `VITE_SITE_URL` تنظیم باشد.
- **ریدایرکت ۳۰۱ و فایل‌های هاست:** `components/RedirectGate.tsx` (داخل
  `BrowserRouter`، مسیرهای `/admin` مستثنا) نقشهٔ `services/redirects.ts` را با
  کش ۵ دقیقه‌ای می‌گیرد و مسیر قدیمی را با `Navigate replace` (یا
  `location.replace` برای مقصد بیرونی) به مقصد می‌فرستد و هر بار
  `POST /seo/redirects/hit` می‌زند. اسکریپت build علاوه بر sitemap،
  `dist/_redirects` و `dist/redirects.conf` را از `GET /seo/redirects` می‌نویسد.
  صفحهٔ پنل: `pages/AdminSeo.tsx` (تب «ممیزی متا» + تب «ریدایرکت ۳۰۱»).
- **تصاویر (سئو و Core Web Vitals):** متن جایگزین بنرها از فیلد `image_alt` پنل
  و در نبود آن از عنوان بنر می‌آید (`bannerImageAlt`)؛ کارت محصول اولویت را به
  `alt` تصویر اصلی ثبت‌شده در پنل می‌دهد و در نبود آن نام محصول را می‌گذارد
  (`productCardImageAlt`). ابعاد ذاتی تصویر بنر و گالری محصول هنگام ذخیره در
  دیتابیس پر می‌شود و فروشگاه همان `width`/`height` را روی `<img>` می‌گذارد
  (`bannerImageDimensions` / `productCardImageSize`) تا ارتفاع پیش از بارگذاری
  رزرو شود (CLS)؛ کارت محصول علاوه بر این نسبت ثابت `aspect-[4/5]` دارد.
- **حذف تکرار DOM صفحهٔ اصلی:** `hooks/useMediaQuery.ts` با
  `(min-width: 768px)` یک نسخه از هیرو/بنر چندستونه/بنر موبایل را رندر می‌کند
  (قبلاً هر دو نسخه در DOM بودند و متن بنر دو بار تکرار می‌شد)؛ نوار هم فقط
  تصویر و متن نمای فعلی را می‌سازد.
- **شمارندهٔ H1 در پنل بنرها:** `bannerH1Summary` در `utils/bannerText.ts`
  مجموع تیترهای `h1` بنرهای فعال صفحهٔ اصلی را می‌شمارد و پنل سه حالت را نشان
  می‌دهد: بدون H1 (هشدار)، دقیقاً یک H1 (درست) و بیش از یکی (خطا). بنرهای
  `products_top` در این شمارش نمی‌آیند.

---

## ۱۱) یکپارچگی‌های بیرونی، صف و زمان‌بندی

| یکپارچگی | نحوهٔ اتصال | نکات |
|---|---|---|
| پیامک | `SMS_DRIVER` + `SMS_API_KEY` | سه درایور: کاوه‌نگار، SMS.ir، سرویس سفارشی (`SMS_BASE_URL`) |
| تلگرام | `TELEGRAM_BOT_TOKEN` + `TELEGRAM_CHAT_ID` | ارسال پیام و دریافت پیام پشتیبانی از webhook |
| بله | `BALE_BOT_TOKEN` + `BALE_CHAT_ID` | مشابه تلگرام |
| واتساپ | Cloud API با `WHATSAPP_TOKEN` و `WHATSAPP_PHONE_NUMBER_ID` | ارسال با template؛ webhook با secret |
| چت پشتیبانی | endpointهای `/support/*` | polling؛ نیازی به WebSocket نیست |
| نقشه | Leaflet + کاشی‌های OSM | فقط در `AddressMapPicker` |
| ایمیل | `MAIL_MAILER` (پیش‌فرض `log`) + `FRONTEND_URL` | فقط ایمیل بازیابی رمز عبور ارسال می‌شود؛ برای تحویل واقعی در production باید SMTP تنظیم شود |

- **صف:** `QUEUE_CONNECTION=database`. در کد فعلی هیچ Job صفی ثبت نشده و
  پیام‌ها همگام ارسال می‌شوند؛ اگر ارسال پیام‌ها به صف سپرده شود،
  `php artisan queue:work` باید روی سرور اجرا شود؛ در غیر این صورت پیام‌ها
  در جدول `jobs` می‌مانند.
- **زمان‌بندی:** دو تسک ثبت‌شده است: `birthday:greetings` (هر ۱۵ دقیقه) و
  `orders:release-abandoned` (هر ۱۰ دقیقه؛ فقط سفارش‌های آنلاین پرداخت‌نشده —
  COD مستثناست). کرون سرور باید `php artisan schedule:run` را هر دقیقه اجرا کند.
- **وب‌هوک‌ها:** مسیر امنیتی آن‌ها `SUPPORT_WEBHOOK_SECRET` است؛ اگر خالی
  باشد، دریافت پیام از پیام‌رسان‌ها غیرفعال می‌شود. پیشنهاد می‌شود مقدار
  طولانی و تصادفی استفاده شود و مسیر در پنل پیام‌رسان با HTTPS ثبت شود.

---

## ۱۲) نقشهٔ «کجا چه چیزی را عوض کنم»

| اگر می‌خواهی … | فایل/پوشهٔ مرجع |
|---|---|
| ظاهر کلی، رنگ‌ها، فاصله‌ها، تم | `frontend/src/index.css` + `frontend/src/utils/theme.ts` |
| فیلتر صفحهٔ محصولات | `frontend/src/components/ProductFilterPanel.tsx` + `frontend/src/pages/Products.tsx` + `backend/app/Http/Controllers/Api/ProductController.php` |
| بخش ویژهٔ بزرگسالان (۱۸+) | `backend/app/Http/Controllers/Api/ProductController.php` (`adult`) + `frontend/src/pages/AdultProducts.tsx`, `components/AdultGate.tsx`, `utils/adultGate.ts`, `hooks/useAdultConsent.ts` + `components/CategoryMenu.tsx` + `tests/Feature/AdultProductsTest.php` |
| منطق ثبت سفارش/موجودی/کد تخفیف | `backend/app/Http/Controllers/Api/OrderController.php` + `Services/Orders/OrderStockService.php`, `OrderCouponService.php`, `OrderSalesService.php` |
| فید Google Merchant | `MerchantFeedController` + `routes/web.php` + `StorefrontCache::MERCHANT_FEED_CACHE_KEY` + `tests/Feature/MerchantFeedTest.php` |
| بازیابی رمز عبور | `PasswordResetController` + `App\Notifications\ResetPasswordNotification` + `pages/ForgotPassword.tsx`, `ResetPassword.tsx` + `config('app.frontend_url')` |
| سفارش مهمان، رهگیری، دسترسی و بازیابی مهمان | `OrderController@store/show/cancel` (`X-Guest-Token` + `findOwnedOrder`) + `OrderTrackingController` (`track`/`recoverAccess`) + `App\Support\GuestAccessCode` + `pages/TrackOrder.tsx` (کد پیگیری + بازیابی دسترسی), `InvoiceView.tsx`, `Checkout.tsx` + هدر خودکار مهمان در `services/api.ts` |
| روش‌های پرداخت، سقف COD و تسویهٔ COD | `backend/app/Support/PaymentMethod.php` + `config/payment.php` (`cod_max_total`) + `OrderController` + `AdminOrderController@updatePaymentStatus` + `frontend/src/pages/Checkout.tsx`, `Payment.tsx`, `OrderDetail.tsx`, `AdminOrders.tsx` + `services/storeSettings.ts` |
| نشست و انقضای توکن | `backend/config/sanctum.php` (`SANCTUM_EXPIRATION`) + اینترسپتور ۴۰۱ در `frontend/src/services/api.ts` + `context/AuthContext.tsx`, `context/AdminAuthContext.tsx` + پیام در `pages/Login.tsx` |
| وضعیت‌ها و برچسب‌های سفارش | `backend/app/Support/OrderStatus.php` |
| نقش‌ها و مجوزهای مدیر | `backend/app/Support/AdminRole.php` + `frontend/src/utils/adminPermissions.ts` |
| کانال‌های ارتباطی (تلگرام، واتس‌اپ، بله، ایتا، اینستاگرام) | `backend/app/Support/ContactLinks.php` + `ContactChannelController`/`AdminContactChannelController` + `frontend/src/services/contactChannels.ts` + `components/StoreChannelsSection.tsx` + `pages/AdminChannels.tsx` |
| منوی سایدبار ادمین | `frontend/src/utils/adminNavItems.ts` + `adminSidebarLayout.ts` + `components/AdminLayout.tsx` |
| جست‌وجوی سراسری پنل | `frontend/src/utils/adminSearchIndex.ts` (فهرست زیرمنوها + والد/گروه + نرمال‌سازی فارسی) + دیالوگ `AdminLayout` (↑↓/Enter/Esc، فهرست اسکرول‌شونده) |
| پاپ‌آپ‌ها | `backend/app/Models/Popup.php` + `AdminPopupController` + `frontend/src/components/StorefrontPopup.tsx` + `pages/AdminPopups.tsx` |
| بنر/اسلایدر و فونت‌ها | `AdminBannerController`, `AdminBannerSectionController`, `components/AdminBanner*`, `components/Banner*` |
| تصویر پشت کارت‌های دستهٔ صفحهٔ اول (دو نسخه: دسکتاپ مربع + موبایل عریض) | `AdminHomeCategoryCardController` + `StoreSetting::homeCategoryCardImages`/`saveHomeCategoryCardImages` با پارامتر `variant` (کلیدهای `home_category_cards` و `home_category_cards_mobile`) + `components/AdminHomeCategoryCardsPanel.tsx` + `services/homeCategoryCards.ts` + `services/storeSettings.ts` (`normalizeCategoryCardImages`) + `pages/Home.tsx` (`CategoryCard` با `<picture>`) |
| مراحل خرید (نشانگر پیشرفت) | `frontend/src/components/CheckoutProgress.tsx` — مشترک بین `pages/Cart.tsx` («سبد خرید»)، `pages/Checkout.tsx` («اطلاعات و ارسال») و `pages/Payment.tsx` («پرداخت»؛ برای سفارش پرداخت‌شده یا COD «تأیید سفارش») |
| نوار اطلاع‌رسانی | `AnnouncementBarController` + `components/AnnouncementBar.tsx` |
| استوری‌ها | `StoryController` + `components/StoryStrip.tsx`, `StoryViewer.tsx` |
| مقالات و صفحات | `ArticleController`, `PageController` + `pages/Articles.tsx`, `ArticleDetail.tsx`, `PageView.tsx` |
| تنظیمات فروشگاه (تماس/مالیات/ارسال) | `backend/app/Models/StoreSetting.php` + `AdminStoreSettingController` |
| نوار پایین موبایل (میان‌برها، «دسترسی سریع»، لوگوی دکمهٔ شناور) | `StoreSetting` (`mobile_nav_*`) + `HeaderFooterController` + `frontend/src/components/MobileBottomNav.tsx`, `pages/AdminHeaderFooter.tsx`, `services/headerFooter.ts`, `styles/storefront-extras.css` + `tests/Feature/HeaderFooterTest.php` |
| روش‌ها/مناطق/قوانین ارسال | `AdminShippingController` + `app/Services/Shipping/` + `pages/AdminShipping.tsx` |
| حسابداری، فاکتور خرید، هزینه، چک | `app/Services/Accounting/` + `Admin*Controller` + `pages/AdminAccounting.tsx` |
| پیام‌رسانی و قالب‌ها | `app/Services/Messaging/` + `AdminMessagingController` + `pages/AdminMessaging.tsx` |
| چت پشتیبانی | `SupportController` + `AdminSupportController` + `components/SupportWidget.tsx` + `utils/supportChat.ts` |
| آدرسی که فرانت به API می‌زند | `frontend/src/utils/apiOrigin.ts` |
| کلیدهای localStorage | `frontend/src/utils/storageKeys.ts` |
| PWA (manifest/sw/آفلاین) | `frontend/public/manifest.webmanifest`, `sw.js`, `offline.html` + `vite.config.ts` |
| سئو و JSON-LD | `frontend/src/utils/seo.ts`, `structuredData.ts`, `hooks/usePageMeta.ts` |
| سلامت سئو و ریدایرکت ۳۰۱ | `AdminSeoController` + `SeoController` + `Models/Redirect` + `components/RedirectGate.tsx`, `services/redirects.ts`, `pages/AdminSeo.tsx` + فایل‌های build در `scripts/generate-sitemap.mjs` |
| تصاویر: تبدیل WebP، ابعاد ذاتی و یکپارچه‌سازی مسیرها | `backend/app/Services/Media/WebpConverter.php`, `backend/app/Support/Media/ImageDimensions.php`, `backend/config/media.php` + کامندهای `images:webp` و `images:migrate-legacy` |
| تست‌های بک‌اند | `backend/tests/Feature/` (الگو: `RefreshDatabase` + `Sanctum::actingAs`) |

---

## ۱۳) قراردادها و قواعد تغییر

این‌ها «قواعد نانوشتهٔ» کد هستند؛ رعایتشان باعث می‌شود تغییرات با بقیهٔ پروژه
هم‌خوان بماند.

### کدنویسی

- **کامنت‌ها فارسی و توضیح‌دهندهٔ «چرا»** هستند، نه «چه». این سبک را حفظ کنید.
- بک‌اند: منطق پیچیده در `app/Services/*` یا `app/Support/*`؛ کنترلرها
  اعتبارسنجی + هماهنگی + پاسخ JSON انجام می‌دهند.
- فرانت: هر domaine یک فایل سرویس در `src/services/`؛ هر قابلیت مشترک یک hook
  در `src/hooks/`؛ کامپوننت‌های عمومی در `src/components/`.
- تابع‌هایی که در آرایهٔ وابستگی `useEffect`/`useCallback` می‌آیند (مثل
  `success`/`error` در `useFlash` کامپوننت‌های حسابداری) باید با `useCallback`
  هویت ثابت داشته باشند؛ تعریف inline آن‌ها در بدنهٔ کامپوننت باعث اجرای
  بی‌پایان افکت و حلقهٔ درخواست به API می‌شود.
- نام‌گذاری: دیتابیس/JSON با `snake_case`، کد TypeScript با `camelCase`،
  کامپوننت‌ها `PascalCase`.
- پاسخ API: همیشه `success`/`message`/`data` (یا `data` تنها) — از تغییر
  ناگهانی شکل پاسخ بدون به‌روزرسانی همهٔ سرویس‌های فرانت خودداری کنید.

### دیتابیس و API

- هر تغییر schema با **مایگریشن جدید** (نه ویرایش مایگریشن قبلی).
- مسیرهای API نسخه‌دار هستند (`/api/v1`)؛ تغییر شکننده = نسخهٔ جدید.
- `AdminRole.php` و `adminPermissions.ts` باید هم‌زمان تغییر کنند.
- کلیدهای `storageKeys.ts` و مسیرهای API، قرارداد با کاربران فعلی هستند؛
  تغییرشان نیازمند مهاجرت/پشتیبانی از حالت قبل است.
- `OrderStatus::LABELS` منبع برچسب‌های فارسی است؛ برچسب جدید را جای دیگری
  hard-code نکنید.
- سفارش مهمان را بدون `X-Guest-Token` معتبر نپذیرید و پاسخ رهگیری عمومی را
  محدود نگه دارید (بدون شماره تماس کامل، بدون امکان تغییر سفارش).

### کیفیت

- قبل از تحویل: `php artisan test` + `npm run lint` + `npm run test` +
  `npm run typecheck` + `npm run build`.
- برای هر قابلیت ادمین، یک تست Feature جدید در `backend/tests/Feature/`
  با الگوی موجود اضافه کنید.
- برای منطق خالص فرانت (نرمال‌سازی ورودی، کلیدهای storage، فرمت‌ها) تست
  `*.test.ts` کنار همان ماژول بنویسید؛ برای کامپوننت‌ها از `@testing-library/react`.
  تست‌های فعلی: `utils/guestAccessCode`، `utils/storageKeys`، `utils/jalali`،
  `components/Button`. تغییرات UI همچنان باید دستی در سه اندازه (موبایل، تبلت،
  دسکتاپ) و در هر دو تم `sage`/`ocean` بررسی شوند.
- ESLint در دسترس نیست (TypeScript 7 API کامپایلر جاوااسکریپت ندارد)؛ لینتر
  پروژه **oxlint** است و قواعد جدید را در `.oxlintrc.json` اضافه کنید.
- پکیج جدید فقط در صورت ضرورت و با هماهنگی (پروژه عمداً سبک نگه داشته شده).

---

## ۱۴) بدهی فنی و ریسک‌ها

| # | مورد | توضیح | پیشنهاد |
|---|---|---|---|
| ۱ | فایل‌های بسیار بزرگ | **بخشی انجام شد (۱.۲۰ و ۱.۲۱):** `index.css` (۶٬۴۲۱ خط) به هستهٔ ۱۰۵ خطی + ۱۵ فایل `src/styles/*.css` (بزرگ‌ترین ۸۱۹)، `AdminShipping` (۴٬۴۲۲ خط) به `pages/AdminShipping.tsx` (۱۴۴ خط) + ۱۱ فایل `components/admin/shipping/` (بزرگ‌ترین ۷۵۹) و `AdminDashboard` (۲٬۵۸۵ خط) به `pages/AdminDashboard.tsx` (۱٬۱۲۷ خط: دریافت داده + چیدمان بخش‌ها) + ۵ فایل `components/admin/dashboard/` (بزرگ‌ترین ۵۰۸: `SalesTrendChart`) شکسته شد؛ رفتار بدون تغییر ماند. باقی‌مانده: `AdminProductForm` (~۳٬۴۰۶)، `AdminOrders` (~۲٬۷۱۲)، `ProductDetail` (~۲٬۴۱۹)، `AdminMessaging` (~۲٬۱۸۸)، `AdminCustomers` (~۲٬۱۷۰) | ادامهٔ مرحله‌ای: هر تغییر یک فایل، بدون تغییر رفتار و با تأیید `tsc`/`lint`/`test`/`build` |
| ۲ | تست فرانت و لینت | **انجام شد (۱.۱۲، ۱.۱۳، ۱.۱۵ و ۱.۱۷؛ تأیید ۲۰۲۶-۱۲-۰۱):** Vitest + Testing Library (**۱۹ فایل، ۱۱۳ تست** — همه پاس) و لینت با oxlint (۰ خطا روی ۲۳۱ فایل)؛ ESLint به‌خاطر نبود API کامپایلر در TypeScript 7 نصب نشد و Prettier عمداً اضافه نشد تا کل سورس بازقالب‌بندی نشود | افزودن تست برای فرم‌های حساس باقی‌مانده (چک‌اوت/پرداخت) |
| ۳ | `sales_count` واقعی | **انجام شد (۱.۱۶):** `App\Services\Orders\OrderSalesService` در ثبت سفارش اضافه و در سه مسیر لغو (مشتری، مدیر، `orders:release-abandoned`) برمی‌گرداند؛ کاهش با شرط مثبت‌بودن. کامند `products:sync-sales-count` دادهٔ قدیمی را از `order_items` هم‌خوان می‌کند | اجرای یک‌بارهٔ کامند روی دادهٔ واقعی (با هماهنگی، طبق قاعدهٔ ۷ AGENTS.md) |
| ۴ | عمر توکن | **انجام شد (۱.۱۷):** `sanctum.expiration` از `SANCTUM_EXPIRATION` (پیش‌فرض ۳۰ روز)، اینترسپتور ۴۰۱ نشست را پاک و پیام «نشست منقضی شده» می‌دهد؛ `TokenExpirationTest` + `api.test.ts` | refresh token و CSP همچنان باز است |
| ۵ | تصاویر روی دیسک محلی | **بخشی انجام شد (۱.۱۹):** ابعاد ذاتی بنر/گالری محصول در دیتابیس ذخیره می‌شود (`ImageDimensions`)، تصویر اصلی کارت `alt` پنل را می‌خواند، آپلود بنر/محصول در صورت فعال بودن `gd`/`imagick` به WebP تبدیل می‌شود (`WebpConverter`) و کامند `images:migrate-legacy` مسیرهای قدیمی `products/` را (با تأیید، `--apply`) به `product-images/{id}/` منتقل می‌کند. در محیط فعلی افزونهٔ GD/Imagick نصب نیست، پس WebP فقط بعد از فعال‌سازی آن روی سرور کار می‌کند | پاک‌سازی نهایی: ۵ فایل باقی‌ماندهٔ `storage/app/public/products/` و ۶ فایل `backend/public/storage-old/` — حذف نیاز به تأیید مالک دارد (قاعدهٔ ۷ AGENTS.md)؛ سپس اجرای `php artisan images:webp --apply` روی سرور با GD فعال |
| ۶ | کش دستی | **انجام شد (۱.۱۸):** `StorefrontCacheObserver` روی ۱۳ مدل ویترین ثبت شد و `StorefrontCache` کلیدهای دسته/برند/محصول/بنر/فونت/نوار/پاپ‌آپ/استوری/نشان/کانال/تنظیمات را پاک می‌کند؛ کلید فیلترها نسخه‌دار شد | — |
| ۷ | درگاه بانکی واقعی | **لایه آماده شد (۱.۷۴):** `PaymentGateway` + `PaymentGatewayManager` + جدول `payments` + مسیر عمومی callback + «کارت به کارت» با تایید مدیر + درایور آزمایشی؛ پرداخت آنلاین دیگر فقط demo نیست | مرچنت‌کد/کلید درگاه + کلاس درایور همان درگاه (زرین‌پال/آیدی‌پی/…) + اینماد و HTTPS |
| ۸ | بدون i18n | متن‌های فارسی در JSX/کنترلرها تکرار شده‌اند | استخراج فرهنگ لغت در صورت نیاز به چند‌زبانه |
| ۹ | اسکرول صفحهٔ محصولات | پس از بازطراحی فیلتر، لایه‌های اسکرول داخلی حذف شدند و فقط `max-h` سایدبار به‌عنوان محافظ باقی مانده | بررسی دوره‌ای در ارتفاع‌های کم |
| ۱۰ | لودر شبکهٔ محصولات | **انجام شد (۱.۹):** ۱۲ کارت اسکلتی با `animate-pulse` و `aria-busy` جای `Loader2` در `/products` | — |
| ۱۱ | تاریخچهٔ موجودی | **انجام شد (۱.۱۸):** جدول `stock_movements` + سرویس `StockLedger` در ثبت سفارش، بازگردانی موجودی، فاکتور خرید، ویرایش دستی و ایمپورت؛ گزارش `GET /admin/reports/stock-movements` در `/admin/reports` | — |
| ۱۲ | ناسازگاری نمونهٔ env | **انجام شد (۱.۱۰):** `.env.example` روی MySQL (`behrang_shop`) هم‌راستا شد و `COD_MAX_TOTAL` اضافه شد | — |
| ۱۳ | بدون CAPTCHA در احراز هویت | rate limit (۱۵/دقیقه per IP) و قفل حساب (۵ تلاش ناموفق/۱۵ دقیقه) اضافه شده؛ هنوز CAPTCHA یا محافظت لایهٔ CDN نیست | افزودن CAPTCHA فقط در صورت مشاهدهٔ حملهٔ واقعی |
| ۱۴ | محدودیت‌های سفارش مهمان | مهمان با شناسهٔ مرورگر سفارش خودش را می‌بیند، فاکتور می‌گیرد و سفارش پرداخت‌نشده را لغو می‌کند؛ مرجوعی و پرداخت آنلاین همچنان فقط برای حساب کاربر است. بازیابی دسترسی با پاک‌شدن `localStorage` حل شد (**۱.۱۱**): `POST /orders/recover` با «شماره سفارش + کد پیگیری» شناسهٔ مرورگر قبلی را برمی‌گرداند. **نردبان ساخت حساب (۱.۱۹):** بعد از ثبت سفارش و در `/track-order` کارت «با همین شماره حساب بسازید» نمایش داده می‌شود و `/register?phone=...` فرم را پیش‌پر می‌کند؛ اتصال خودکار سفارش‌های قبلی به حساب جدید عمداً انجام نمی‌شود چون تأیید مالکیت شماره (OTP) وجود ندارد | افزودن تأیید شماره با OTP تا بتوان سفارش‌های مهمان همان شماره را پس از ثبت‌نام به حساب وصل کرد |
| ۱۵ | هگز دستی در بقیهٔ صفحات پنل | **بخشی انجام شد (۱.۳۲):** `AdminBanners`، `AdminStories`، `AdminPopups`، `AdminContent` و `AdminPermissionGuard` کاملاً توکنی شدند. باقی‌مانده (تعداد خطوط دارای هگز): `AdminProductForm` ۱۳۲، `dashboardStyles` ۱۲۰، `AdminCustomers` ۱۱۲، `AdminMessaging` ۹۹، `AdminAdmins` ۸۲، `AdminLayout` ۷۲، `accountingUi` ۵۵، `AdminProductImportDialog` ۵۵، `AdminOrders` ۵۳، `AdminCustomerDetail` ۴۰، `AdminProductReviews` ۳۶، `AdminMessagingContactsCard` ۳۵، `AdminWishlist` ۳۳، `AdminProducts` ۳۰، `AdminDashboard` ۲۸ | همان الگوی ۱.۳۲: کلاس‌های `brand-*/cream/line/ink/muted/gold/stock/discount` و `var(--color-*)`؛ رنگ‌های انتخاب کاربر (پالت متن بنر و ادیتور) عمداً هگز می‌مانند |
| ۱۶ | متن اختصاصی کارت هر محصول (فاز ۲) | **انجام شد (۱.۳۵):** ستون‌های `products.card_title`/`card_subtitle` + فیلد «متن روی کارت محصول» در `AdminProductForm` + رندر با فالبک در `ProductCard`/`QuickViewModal` (`utils/productCardText.ts`). جست‌وجوی ویترین همچنان فقط نام/SKU/توضیح کوتاه را می‌گردد | اگر لازم شد، `card_title` هم به `ProductController::applySearch` اضافه شود |
| ۱۶ | بلاکر اجرای تست فرانت | **رفع شد (تأیید ۲۰۲۶-۱۲-۰۱):** با همان جفت نسخهٔ Vitest **5.1.0** + Vite **8.3.0** کل مجموعه اجرا می‌شود (`npm run test` → ۱۱۳ تست در ۱۹ فایل، همه پاس) و نیازی به بازگشت/ارتقای نسخه نیست. اگر خطای `Vitest failed to find the current suite` برگشت، اول `src/test/setup.ts` و ترتیب ایمپورت آن را بررسی کن | — |
| ۱۷ | پاک‌سازی لوگوی نوار پایین (۱.۵۶) | پوشهٔ `mobile-nav` در نقشهٔ `prune.directories` نیست، چون مسیر فایل در *مقدار* جدول `store_settings` ذخیره می‌شود و `media:prune` فقط ستون‌های جدول‌ها را تطبیق می‌دهد؛ هنگام تعویض یا حذف لوگو خودِ `HeaderFooterController` فایل قبلی را پاک می‌کند، ولی فایلی که مدیر بارگذاری کند و فرم را ذخیره نکند یتیم می‌ماند | اگر پوشه مهم شد، به `PruneMedia` حالت «کلیدهای `store_settings`» اضافه شود؛ یا آپلود لوگو هم مثل بنرها با «حذف آپلود یتیم» همراه شود |
| ۱۸ | پاک‌سازی تصاویر کارت دسته (۱.۶۰) | پوشهٔ `category-cards` همان وضع `mobile-nav` را دارد: مسیر در مقدار کلید `home_category_cards` جدول `store_settings` است و در `media:prune` نیست؛ `AdminHomeCategoryCardController` فایل قبلی را هنگام تعویض/حذف پاک می‌کند ولی آپلودِ ذخیره‌نشده (بستن تب پیش از آپلود کامل) یتیم می‌ماند | همان راه‌حل بند ۱۷ (حالت «کلیدهای `store_settings`» در کامند یا حذف آپلود یتیم در پنل) |


موارد بالا «باگ» نیستند؛ نقطه‌های تصمیم برای ادامهٔ کار هستند. اگر بازبین
خارجی روی یکی از آن‌ها تمرکز کرد، ابتدا با مالک پروژه هماهنگ شود.

---

## ۱۵) چک‌لیست تحویل به هوش مصنوعی دیگر

اگر می‌خواهید این پروژه را به دستیار هوش مصنوعی دیگری بسپارید، این بسته را
بدهید:

1. **کل مخزن** (یا حداقل `backend/app`, `backend/routes`, `backend/database`,
   `frontend/src`) + همین فایل.
2. **`.env` را نفرستید.** فقط `backend/.env.example` را بفرستید.
3. اگر فقط یک بخش مدنظر است، فایل‌های مرتبط از جدول بخش ۱۲ را ضمیمه کنید.

### متن پیشنهادی برای شروع گفتگو

```text
این یک فروشگاه اینترنتی فارسی/RTL با Laravel 13 (API، Sanctum) و
React 19 + TypeScript + Vite + Tailwind 4 (SPA) است.
فایل TECHNICAL_GUIDE.md را کامل بخوان و به‌عنوان مرجع اصلی در نظر بگیر.

قواعد کار:
- هیچ فایل .env یا مقدار محرمانه‌ای درخواست نکن.
- قبل از تغییر، فایل‌های مرتبط را بخوان و الگوی موجود را حفظ کن.
- کامنت‌های فارسی و ساختار پاسخ API و کلیدهای localStorage را نشکن.
- بک‌اند: migration جدید بساز، تست Feature اضافه کن، php artisan test را اجرا کن.
- فرانت: npm run typecheck و npm run build را اجرا کن.
- تغییرات را کوچک و قابل بازبینی نگه دار و در پایان خلاصه بده.

وظیفهٔ من: <توضیح دقیق قابلیت/باگ>
```

### کارهایی که بدون هماهنگی انجام نشود

- حذف/تغییر نام جدول‌ها، ستون‌ها یا مسیرهای API موجود.
- تغییر `AdminRole`/`adminPermissions` به‌تنهایی (باید هم‌زمان باشند).
- افزودن وابستگی سنگین یا جایگزینی Vite/Tailwind/React Router.
- تغییر فرمت پاسخ‌های عمومی API بدون به‌روزرسانی فرانت.
- پاک کردن `storage/`، `public/storage-old/` یا migrationهای اجراشده.
- تغییر تنظیمات پرداخت برای فعال‌کردن دمو در production (در کد مسدود است).

---

## ۱۶) نگهداری سند

### چه زمانی به‌روزرسانی شود؟

- افزودن/حذف مسیر API یا تغییر prefix
- افزودن مایگریشن/جدول جدید
- تغییر نسخهٔ Laravel/React/Vite/Tailwind یا پکیج‌های اصلی
- تغییر مدل احراز هویت/مجوزها
- تغییر متغیرهای محیطی یا درایورها
- تغییر ساختار پوشه‌های اصلی

### دستورهای بازتولید آمار

```powershell
# --- بک‌اند (از داخل backend) ---
cd backend
php artisan --version
php artisan route:list --json | php -r "echo count(json_decode(stream_get_contents(STDIN), true));"
(Get-ChildItem database/migrations -File -Filter *.php).Count
(Get-ChildItem app/Models -Recurse -File -Filter *.php).Count
(Get-ChildItem app/Http/Controllers/Api -File -Filter *.php).Count
(Get-ChildItem tests -Recurse -File -Filter *Test.php).Count
php artisan test

# --- فرانت (از داخل frontend) ---
cd ..\frontend
npm run lint
npm run test
npx tsc --noEmit
npm run build
(Get-ChildItem src -Recurse -File -Include *.ts,*.tsx).Count
node -p "require('./package.json').dependencies.react"
```

### چک‌لیست پایان هر تغییر

1. گارد مربوطه سبز شد؟ بک‌اند: `php artisan test` — فرانت: `npm run lint`،
   `npm run test`، `npx tsc --noEmit` و `npm run build`.
2. جدول همگام‌سازی بالای سند را چک کردی و بخش(های) مربوطه را ویرایش کردی؟
3. آمار بخش ۲ (مسیر/مایگریشن/مدل/کنترلر/تست و نسخه‌ها) هنوز درست است؟
4. env یا `config/*` عوض شد؟ بخش ۵ و ۱۱ و `backend/.env.example` هم به‌روز شد؟
5. نقش/مجوز جدید؟ هم `AdminRole.php` هم `adminPermissions.ts` و بخش ۶؟
6. نسخه و تاریخ بالای فایل + جدول تاریخچهٔ پایین به‌روز شد؟
7. تصمیم غیرکدی یا بدهی فنی جدید در `Start.txt` / بخش ۱۴ ثبت شد؟

### تاریخچهٔ نسخه‌های سند

| نسخه | تاریخ | تغییر |
|---|---|---|
| 1.0 | 2026-11-13 | نسخهٔ اولیه: معماری، داده، API، دامنه، فرانت، بدهی فنی |
| 1.1 | 2026-11-13 | افزودن قانون اجباری نگهداری سند، `AGENTS.md` و دستورهای PowerShell بازتولید آمار |
| 1.2 | 2026-11-13 | اصلاح ادعای نادرست throttle (هیچ محدودیت سراسری نیست) + افزودن بدهی فنی ۱۳ |
| 1.3 | 2026-11-13 | آزادسازی خودکار سفارش رهاشده (`orders:release-abandoned` + `OrderStockService`)، rate limit احراز هویت/ثبت سفارش و قفل حساب، به‌روزرسانی آمار تست |
| 1.4 | 2026-11-13 | افزودن پرداخت در محل (COD): ستون‌های `payment_method`/`paid_at`، ثبت سفارش COD با `processing/unpaid`، رد پرداخت آنلاین برای COD، ثبت دریافت وجه توسط ادمین، به‌روزرسانی آمار |
| 1.5 | 2026-11-13 | سقف استفادهٔ هر کاربر برای کوپن (`per_user_limit`)، صفحات رسمی/اعتماد با `pages:legal` و متغیرهای تنظیمات، فاکتور/رسید چاپی مشتری (`InvoiceView`) و کد کالا/تاریخ پرداخت در فاکتور پنل |
| 1.5.1 | 2026-11-13 | رفع حلقهٔ درخواست در حسابداری: پایدارکردن `success`/`error` در `useFlash` (وابستگی `useCallback`)، بارگذاری اولیهٔ یک‌بارهٔ خلاصه و تفکیک حالت «در حال به‌روزرسانی» دکمه |
| 1.6 | 2026-11-13 | بازیابی رمز عبور (`forgot/reset-password` + ایمیل فارسی)، سفارش مهمان (nullable شدن `orders.user_id`، `guest_token`، فقط COD)، رهگیری عمومی سفارش (`POST /orders/track` + صفحهٔ `/track-order`) و به‌روزرسانی آمار |
| 1.7 | 2026-11-14 | دسترسی مهمان به سفارش خودش: عمومی‌شدن `GET /orders/{orderNumber}` و `POST /orders/{orderNumber}/cancel` با `X-Guest-Token`، فاکتور و دکمهٔ لغو در `/track-order`، هدر خودکار مهمان در Axios و افزودن `GuestOrderAccessTest` (۴۲۴ تست) |
| 1.8 | 2026-11-14 | اعمال `per_user_limit` برای سفارش مهمان بر پایهٔ شمارهٔ تماس نرمال‌شده (`Coupon::perPhoneUsageError`)، پذیرش `phone` در `POST /coupons/check` و ارسال آن از چک‌اوت؛ افزودن ۵ تست (۴۲۹ تست) |
| 1.9 | 2026-11-14 | اسکلت لودینگ شبکهٔ محصولات `/products`: ۱۲ کارت `animate-pulse` با `aria-busy`/`sr-only` جای `Loader2`؛ بستن بدهی فنی ۱۰ |
| 1.10 | 2026-11-14 | آزادسازی سهمیهٔ کوپن با لغو/بازپرداخت (`OrderCouponService` + تست‌ها)، سقف مبلغ COD از `COD_MAX_TOTAL`/`cod_max_total` با نمایش در چک‌اوت، هم‌راستا شدن `.env.example` با MySQL و بستن بدهی فنی ۱۲ (۴۳۶ تست) |
| 1.11 | 2026-11-14 | «کد پیگیری مهمان»: ستون `orders.guest_access_code`، تولید کد در ثبت سفارش مهمان، مسیر عمومی `POST /orders/recover` (شماره سفارش + کد) برای بازیابی دسترسی در مرورگر جدید، نمایش/کپی کد و فرم بازیابی در `/track-order` و بستن بخش «بازیابی دسترسی» بدهی فنی ۱۴ (۴۴۷ تست) |
| 1.12 | 2026-11-14 | کامند `orders:backfill-guest-access-codes` برای سفارش‌های مهمان قدیمی (+۱۰ تست، ۴۵۷ تست) و راه‌اندازی تست/لینت فرانت: Vitest 5 + Testing Library (۴ فایل، ۱۷ تست)، `vitest.config.ts`، `src/test/setup.ts`، helper مشترک `utils/guestAccessCode.ts` و لینت با **oxlint** (ESLint با TypeScript 7 سازگار نیست)؛ بستن بدهی فنی ۲ و اصلاح آمار |
| 1.13 | 2026-11-15 | **کانال‌های ارتباطی فروشگاه:** جدول `contact_channels` (۵ ردیف ثابت)، `App\Support\ContactLinks` برای نرمال‌سازی لینک/نام کاربری/شمارهٔ واتس‌اپ، `GET /contact-channels` کش‌دار و `admin/channels` (فهرست/ذخیره/وضعیت) با مجوز جدید `channels.manage`؛ بخش «همراه ما باشید» در `/register` و `/account`، صفحهٔ `/admin/channels` + آیتم سایدبار و تست‌های `ContactChannelTest` و Vitest (۴۶۵ تست بک‌اند، ۲۶ تست فرانت) |
| 1.14 | 2026-11-15 | **چیدمان صفحه‌های حساب:** `/register` دوستونه (فرم با فیلدهای دوستونه + ستون چسبان کانال‌ها و مزایا)، `/account` کانال‌ها بالای ستون کنار و فرم تغییر رمز تاشو، و بازطراحی `StoreChannelsSection` به فهرست ردیفی هم‌تراز با دکمه‌های آیکنی (`sr-only`/`title`) و پانویس راهنما |
| 1.15 | 2026-11-15 | **صفحهٔ مستقل سفارش‌ها:** فهرست «سفارش‌های من» از `/account` حذف و به `/account/orders` منتقل شد؛ کارت‌های فشردهٔ دوستونه (`md:grid-cols-2`) با ادامهٔ پرداخت/لغو، تابع‌های نمایش مشترک در `utils/orderDisplay.ts`، منوی بازشو روی نام صاحب حساب (`components/AccountNameMenu.tsx`) با میان‌بر «سفارش‌های من»/«حساب کاربری من»، تغییر لینک‌های بازگشت `OrderDetail`/`Payment` به فهرست سفارش‌ها و ۱۹ تست جدید (۴۵ تست فرانت) |
| 1.16 | 2026-11-17 | **شمارندهٔ فروش واقعی:** سرویس `App\Services\Orders\OrderSalesService` (record/revert) در ثبت سفارش و سه مسیر لغو (مشتری، مدیر، `orders:release-abandoned`) وصل شد؛ کامند `products:sync-sales-count` برای هم‌خوان‌کردن دادهٔ قدیمی از `order_items` و تست `ProductSalesCountTest` (۷ تست، ۴۷۲ تست بک‌اند)؛ بستن بدهی فنی ۳ |
| 1.17 | 2026-11-17 | **انقضای توکن و مدیریت نشست منقضی:** `sanctum.expiration` از `SANCTUM_EXPIRATION` (پیش‌فرض ۴۳۲۰۰ دقیقه/۳۰ روز، `0` = بدون انقضا) به‌جای `null`؛ اینترسپتور ۴۰۱ در `services/api.ts` توکن مشتری/مدیر را پاک می‌کند، رویداد `behrang-shop:session-expired`/`-admin-session-expired` می‌فرستد و `AuthContext`/`AdminAuthContext` نشست را می‌بندند؛ پیام یک‌بارمصرف «نشست شما به پایان رسیده است» در `/login`؛ تست `TokenExpirationTest` (۳ تست) و ۳ تست جدید `api.test.ts` + رفع ناپایداری تست `AccountOrders` (۴۷۵ تست بک‌اند، ۵۹ تست فرانت)؛ بستن بدهی فنی ۴ |
| 1.18 | 2026-11-17 | **کش خودکار ویترین + دفتر گردش موجودی + کارمزد COD:** `StorefrontCacheObserver` روی ۱۳ مدل ویترین/کاتالوگ/تنظیمات + `StorefrontCache` نسخه‌دار کلید فیلترها (بستن بدهی ۶)؛ جدول `stock_movements` + سرویس `Inventory\StockLedger` در ثبت سفارش، بازگردانی موجودی، فاکتور خرید، ویرایش دستی و ایمپورت + گزارش ادمین `GET /admin/reports/stock-movements` و بخش «گردش موجودی» در `/admin/reports` (بستن بدهی ۱۱)؛ کارمزد ثابت سفارش COD از `COD_FEE` با ستون `orders.cod_fee` و نمایش در چک‌اوت/`store-settings`؛ +۱۴ تست بک‌اند (۴۸۹ تست بک‌اند، ۵۹ تست فرانت) |
| 1.19 | 2026-11-17 | **سئوی تصاویر + حذف تکرار DOM + نردبان حساب مهمان + یکپارچه‌سازی مسیر تصاویر:** ستون‌های ابعاد ذاتی (`banners.image_width/image_height/mobile_image_width/mobile_image_height`, `product_images.width/height`) با `App\Support\Media\ImageDimensions` و هوک `saving` مدل‌ها؛ `width`/`height` روی `<img>` بنر و کارت محصول (CLS)؛ `alt` تصویر اصلی محصول از پنل (`productCardImageAlt`)؛ `WebpConverter` + `config/media.php` + `MEDIA_WEBP*` و تبدیل آپلود بنر/محصول به WebP در صورت فعال بودن GD/Imagick؛ کامندهای `images:webp` و `images:migrate-legacy` (dry-run پیش‌فرض، `--apply` برای اجرا) و انتقال واقعی ۱ مسیر قدیمی؛ `hooks/useMediaQuery.ts` و رندر تک‌نسخه‌ای هیرو/بنر (حذف متن تکراری DOM)؛ شمارندهٔ H1 در پنل بنرها (`bannerH1Summary`) با تست `bannerText.test.ts`؛ کارت «ساخت حساب با همین شماره» در `/track-order` و پیش‌پرکردن `/register` (بستن بخش هدایت مهمان در بدهی ۱۴)؛ ۶ تست بک‌اند (`ImageMediaTest`) و ۵ تست فرانت |
| 1.20 | 2026-11-18 | **شکستن فایل‌های بزرگ (بدهی ۱ — مرحلهٔ اول):** `index.css` (۶٬۴۲۱ خط) به هستهٔ ۱۰۵ خطی (`@import "tailwindcss"` + فونت + `@theme`) و ۱۵ فایل `src/styles/*.css` با ترتیب سند تقسیم شد و در `main.tsx` به همان ترتیب ایمپورت می‌شود (تأیید: هش بیلد CSS و ساختار ۴۳ بلوک `@media`/`@supports`/`@layer` و ۱٬۸۲۳ انتخابگر با قبل یکسان)؛ `AdminShipping.tsx` (۴٬۴۲۲ خط) به `pages/AdminShipping.tsx` (۱۴۴ خط) + `components/admin/shipping/` (۱۱ فایل: `shippingShared` با انواع/کمکی‌ها/`NoticeBox`/`Field` و ۱۰ تب) شکسته شد؛ بدون تغییر رفتار (tsc/lint/۶۴ تست/build سبز) |
| 1.31 | 2026-11-21 | **UX مدیریت بنرها (بستهٔ ۳):** کپی بنر با `POST /admin/banners/{banner}/duplicate` (غیرفعال، انتهای همان بخش، تصویر مشترک و محفوظ به‌خاطر بررسی ارجاع)؛ برچسب «زمان‌بندی‌شده/منقضی» در جدول (`bannerScheduleState`)؛ جست‌وجوی عنوان/متن/لینک + فیلتر وضعیت با شمارندهٔ «x از y»؛ جابه‌جایی ترتیب با کشیدن ردیف یا دکمه‌های ↑/↓ (`PUT /admin/banners/order`، فقط در همان بخش و فقط بدون فیلتر)؛ گارد تغییرات ذخیره‌نشده در بستن/انصراف/ویرایش بنر دیگر؛ کامپوننت مشترک `frontend/src/components/ConfirmDialog.tsx` جای `window.confirm` (حذف بنر هم با همان تأیید می‌شود) — ۲ تست جدید بک‌اند (AdminBannerTest ۱۹)؛ `tsc`، `oxlint` (۰ خطا) و `build` سبز |
| 1.32 | 2026-11-21 | **توکن رنگ و مجوز بخش محتوا (بستهٔ ۴):** هگزهای دستی `AdminBanners`/`AdminStories`/`AdminPopups`/`AdminContent`/`AdminPermissionGuard` (۶۶ مورد) به توکن‌های `@theme` تبدیل شد (`bg-brand-50`، `text-muted-soft`، `border-line-strong`، `bg-gold-50`، `var(--color-*)`) تا تم «اقیانوس» روی پنل هم اثر بگذارد و کنتراست متن‌های ریز به حد AA برسد؛ `hasAnyAdminPermission` + `permissions[]` در `AdminNavItem`/`AdminPermissionGuard`/`useDashboardLayout` تا «مدیریت محتوا» با **هر یک** از مجوزهای `banners.manage` یا `pages.manage` باز شود و تب‌های غیرمجاز پنهان بمانند؛ `role="alert"`/`role="status"` به ۶ پیام بی‌نقش `AdminPopups`/`AdminWishlist` اضافه شد |
| 1.33 | 2026-11-21 | **حالت تاریک فروشگاه:** کلید روشن/تاریک در هدر (موبایل + دسکتاپ) با `frontend/src/components/ColorModeToggle.tsx` و منطق `frontend/src/utils/colorMode.ts` — صفت `data-mode="dark"` روی `<html>`؛ اولویت `?mode=` ← localStorage (`behrang-shop-color-mode`) ← `prefers-color-scheme` با دنبال‌کردن زندهٔ تنظیم سیستم تا اولین انتخاب کاربر؛ هم‌گام‌شدن `meta theme-color`؛ `color-scheme` فقط داخل پوستهٔ فروشگاه (`color-scheme: dark` در `dark-mode.css`) تا کنترل‌های بومی پنل تیره نشوند؛ توکن‌های جدید `--color-surface`/`--color-surface-soft` در `@theme` و تبدیل ۲۳۳ مورد `bg-white`/`ring-white` فروشگاه به `bg-surface`/`ring-surface` (۴۴ فایل؛ فاکتور و پنل مستثنی) + ۱۴ پس‌زمینهٔ سفید CSS فروشگاه به `var(--color-surface)`؛ فایل جدید `styles/dark-mode.css` توکن‌ها را فقط داخل `.sf-theme` (پوستهٔ Layout فروشگاه) بازتعریف می‌کند تا پنل مدیریت دست‌نخورده بماند، تم «اقیانوس» و تاریکی روی هم کار کنند، دکمه‌های توپر brand/gold/stock/save/discount و پردهٔ `bg-ink/*` دستی تیره بمانند (خوانایی `text-white`) و بلوک `@media print` فاکتور را همیشه روشن نگه دارد؛ پورتال‌های `QuickViewModal`/`StorefrontPopup`/`StoryViewer` ریشهٔ `sf-theme` گرفتند — `tsc`، `oxlint` (۰ خطا) و `build` سبز |
| 1.34 | 2026-11-21 | **بخش «برندهایی که می‌فروشیم» + آپلود لوگو:** کامپوننت جدید `frontend/src/components/BrandsShowcase.tsx` بلافاصله بعد از «جدیدترین محصولات» در `Home` می‌آید، از همان endpoint عمومی `GET /brands` (کش ۵ دقیقه‌ای سرور + کش مرورگر `services/brands.ts`) می‌خواند، فقط برندهای **فعال با حداقل یک محصول** را با ترتیب `sort_order` نشان می‌دهد، لوگو ندارد را با دو حرف اول نام جایگزین می‌کند و هر کارت به `/products?brand=<slug>` لینک است (بدون تنظیم دوم در پنل)؛ مسیر جدید `POST /admin/brands/image` (`AdminBrandController::uploadLogo` با `admin.permission:brands.manage`) لوگو را در پوشهٔ `brands/` دیسک public با WebP اختیاری ذخیره می‌کند و `AdminBrands` دکمهٔ «بارگذاری تصویر» + پیش‌نمایش + «حذف لوگو» گرفت (فیلد مسیر دستی هم مانده)؛ `config/media.php` پوشهٔ `brands` را به فهرست WebP و نقشهٔ `media:prune` (`brands.logo`) اضافه کرد تا لوگوی برند یتیم حذف نشود؛ ۳ تست (`AdminBrandTest` ۱۰ پاس: آپلود موفق، رد فایل غیرتصویری، لوگو/تعداد محصول در ایندکس عمومی) |
| 1.35 | 2026-11-22 | **بازگردانی اسکرول در دکمهٔ Back:** `components/ScrollToTop.tsx` بازنویسی شد؛ موقعیت اسکرول هر ورودی تاریخچه با کلید همان ورودی (`location.key`) و throttle با `requestAnimationFrame` در یک `Map` نگه داشته می‌شود و فقط در ناوبری `POP` (`useNavigationType`) بازگردانده می‌شود — یعنی رفتن به صفحهٔ تازه (PUSH/REPLACE) مثل قبل از بالا شروع می‌شود ولی Back/Forward کاربر را به همان جای قبلی برمی‌گرداند. چون صفحهٔ مقصد ممکن است داده‌اش را دیر بیاورد (اسکلتون/لیزی‌لود)، بازگردانی تا ۲ ثانیه روی هر فریم دوباره تلاش می‌کند و با اولین اسکرول کاربر (`wheel`/`touchstart`/`keydown`) یا ناوبری تازه رها می‌شود؛ `history.scrollRestoration` همچنان `manual` است تا با مرورگر کشمکش نشود. افکت اسکرول دستی در `pages/ArticleDetail.tsx` که با این کامپوننت کشمکش می‌کرد حذف شد. تست جدید `components/ScrollToTop.test.tsx` (۳ تست: شروع از بالا، بازگردانی در Back، بالاماندن وقتی اسکرولی نبوده) — اجرای آن به بلاکر محیطی Vitest/Vite (بند ۱۷ `Start.txt`) خورده است |
| 1.36 | 2026-11-22 | **اصلاح بازگردانی اسکرول:** بازگردانی «یک‌باره» کافی نبود؛ صفحهٔ مقصد اول اسکلتون/محتوای موقت نشان می‌دهد و بعد محتوای واقعی جایش را می‌گیرد، ارتفاع سند عوض می‌شود و مرورگر موقعیت را به انتهای صفحهٔ کوتاه‌تر قُلِنج می‌دهد (پرش بعد از بک). حالا در `ScrollToTop` موقعیت هدف تا «آرام شدن چیدمان» (۳۰۰ms بدون تغییر ارتفاع سند، سقف ۴ ثانیه) روی هر فریم دوباره اعمال می‌شود؛ اگر صفحهٔ مقصد کوتاه‌تر از موقعیت قبلی باشد تا انتهای ممکن می‌رود و همان‌جا آرام می‌گیرد؛ موقعیت پایانی هنگام `stop` ذخیره می‌شود. در حالت dev یک خط `[scroll]` در Console نوع ناوبری/کلید/موقعیت ذخیره‌شده را چاپ می‌کند (برای تشخیص) |
| 1.37 | 2026-11-22 | **بازگردانی پیش از paint:** هر دو شاخهٔ `ScrollToTop` (پرش به بالا و بازگردانی) به `useLayoutEffect` منتقل شدند تا موقعیت قبل از اولین نقاشی اعمال شود و کاربر «بالای صفحه» را به‌صورت لحظه‌ای نبیند (لاگ `[scroll]` نشان داد `saved` درست بود ولی `y` در زمان افکت ۰ و ارتفاع ۴۰۵۳ — یعنی پرش بعد از paint). هم‌چنین ذخیرهٔ موقعیت در `stop()` حذف شد؛ آن لحظه DOM صفحهٔ بعدی نشسته است و عدد قُلِنج‌شدهٔ اشتباه ذخیره می‌شد. لاگ `[scroll] stop` (فقط dev) `target` و `y` پایانی را چاپ می‌کند |
| 1.38 | 2026-11-22 | **تشخیص fallback صفحه در بازگردانی:** fallback مربوط به `Suspense` در `App.tsx` نشانهٔ `data-route-fallback` گرفت و `ScrollToTop` تا زمانی که آن روی صفحه است چیدمان را «آرام» نمی‌داند؛ وگرنه ارتفاع کوتاه fallback باعث می‌شد بازگردانی همان‌جا تمام شود و بعد از رسیدن chunk صفحه بپرد (رفتار متفاوت در بخش‌های مختلف) |
| 1.39 | 2026-11-22 | **بازنویسی آدرس همان صفحه (REPLACE) و بازگردانی:** صفحهٔ `/products` با افکت نرمال‌سازی پارامترها روی mount هم `setSearchParams(..., { replace: true })` می‌زد؛ کلید ورودی تاریخچه عوض می‌شد و موقعیت ذخیره‌شده یتیم می‌ماند (لاگ مرورگر: `type: 'REPLACE'` با کلید تازه، `saved: undefined` → پرش به بالا). دو اصلاح: (۱) همان افکت اگر رشتهٔ کوئری تغییری نکرده باشد بازنویسی نمی‌کند؛ (۲) `ScrollToTop` در REPLACE با همان `pathname` و در پنجرهٔ بازگردانی، موقعیت را از کلید قبلی به کلید تازه منتقل می‌کند و بازگردانی را ادامه می‌دهد (به‌جای پرش به بالا). تغییر فیلترها همچنان از بالا باز می‌شود |
| 1.40 | 2026-11-22 | **حذف لرزش «بالا-پایین» بازگردانی اسکرول:** چون بازگردانی هر فریم هر اختلاف ≥۲ پیکسلی را اصلاح می‌کرد و در همین حال `overflow-anchor` مرورگر هنگام رسیدن محتوای بالای صفحه خودش موقعیت را جا‌به‌جا می‌کرد، صفحهٔ مقصد نوسان می‌کرد. اکنون در `ScrollToTop`: بازگردانی **یک‌جهته** است (فقط وقتی ارتفاع سند زیاد شد و هدفِ قابل‌دسترس بزرگ‌تر شد به پایین می‌رویم؛ اصلاح رو به بالا هرگز انجام نمی‌شود)، آستانهٔ حرکت `JUMP_THRESHOLD_PX = 4` است و تا تغییر معنادار بعدی هیچ نوشتنی روی اسکرول نمی‌شود، `documentElement.style.overflowAnchor = "none"` در حین بازگردانی (بازگشت مقدار قبلی در `stop`)، پرش با `behavior: "instant"` (نه `"auto"` که از `scroll-behavior` CSS تبعیت می‌کند) و `readScrollY` از `window.scrollY` می‌خواند (`Math.max` سه‌گانه مقدار کهنه برمی‌گرداند). هم‌چنین شنونده‌های `wheel/touchstart/keydown` با مرجع درست (`abort`) برداشته می‌شوند — پیش‌تر با مرجع `stop` برداشته می‌شدند و بعد از چند Back چند حلقه/شنونده روی هم جمع می‌شد |
| 1.42 | 2026-11-23 | **نوشتن زودهنگام هدف، موقعیت را جلو می‌انداخت:** لاگ واقعی (`saved: 2442`, `savedHeight: 5686`, `height` اولیه `4053`) نشان داد ملاک «قابل‌دسترس بودن هدف» کافی نیست: صفحهٔ ناقص هرچند از هدف بلندتر بود، بخش‌های بالایی‌اش هنوز نرسیده بودند؛ نوشتنِ ۲۴۴۲ روی آن هندسه، و بعد رسیدن بنرها بالای ناحیهٔ دید، `overflow-anchor` مرورگر را وادار کرد اسکرول را ۱۶۳۳px جابه‌جا کند و پایان کار روی `y: 4075` نشست. اکنون نوشتن فقط وقتی مجاز است که ارتفاع سند به ارتفاع ذخیره‌شده برگشته باشد (`HEIGHT_READY_RATIO = 0.96`) و `min(saved, maxScroll)` یک‌بار اعمال می‌شود؛ اگر ارتفاع صفحه تا `CONTENT_WAIT_MS = 2000` برنگشت، یک‌بار بهترین حالت ممکن نوشته و کار تمام می‌شود. `documentHeight`/`maxScroll` سطح ماژول ماندند |
| 1.43 | 2026-11-23 | **تأیید نهایی موقعیت بعد از نوشتن:** لاگ دوم (`saved: 2147`, `savedHeight: 5686`, پایان `y: 2792`) نشان داد نوشتن دیگر زودهنگام نیست، ولی **بعد از** نوشتن چیدمان بالای ناحیهٔ دید عوض شده (بنر بالا بعد از اندازه‌گیری ارتفاع واقعی گرفته) و anchor مرورگر موقعیت را ۶۴۵px جلو برده است. حالا: (۱) نوشتن فقط وقتی انجام می‌شود که چیدمان ۳۰۰ms آرام مانده باشد (در فریم اول اگر صفحه از قبل کامل است، بی‌درنگ)، و بعد از هر نوشتن «آرام‌شدن» از نو شمرده می‌شود؛ (۲) در لحظهٔ پایان، اگر `y` از `min(saved, maxScroll)` بیش از ۴px فاصله داشته باشد یک **اصلاح آگاهانه** انجام می‌شود و حداکثر ۳ بار تکرار می‌شود (`MAX_CORRECTIONS`) تا به پرش بالا-پایین تبدیل نشود؛ لاگ `[scroll] stop` هم تعداد اصلاح‌ها را نشان می‌دهد |
| 1.44 | 2026-11-23 | **حذف فلشِ «هدر» در برگشت با Back:** بعد از اصلاح ۱.۴۳ موقعیت درست بود ولی کاربر «کسری از ثانیه» بالای صفحه را می‌دید، چون `Home` همهٔ داده را در `useEffect` می‌گرفت و رندر اول تقریباً خالی بود (ارتفاع ۴۰۵۳ در برابر ۵۶۸۶). حالا آخرین دادهٔ صفحهٔ اصلی در `homeSnapshot` (سطح ماژول، فقط حافظهٔ همین نشست) کش می‌شود و `useState`ها از آن مقدار اولیه می‌گیرند؛ برگشت با Back همان محتوا را فوراً رندر می‌کند، ارتفاع از رندر اول درست است و بازگردانیِ `ScrollToTop` پیش از اولین paint انجام می‌شود (بدون فلش و بدون نیاز به اصلاح). درخواست‌ها مثل قبل اجرا و کش را تازه می‌کنند |
| 1.45 | 2026-11-23 | **پایهٔ آنالیتیکس (GA4/GTM):** `utils/analytics.ts` تنها درگاه رویداد شد (`initAnalytics`, `trackEvent`, `trackPageView`) و `components/AnalyticsTracker.tsx` داخل `BrowserRouter` با هر تغییر مسیر `page_view` می‌فرستد؛ در `initAnalytics` مقدار `send_page_view:false` است تا بازدید اولیه دوبار شمرده نشود و مسیرهای `/admin` ثبت نمی‌شوند. شناسه‌ها از `VITE_GA4_ID`/`VITE_GTM_ID` می‌آیند: بدون شناسه هیچ اسکریپتی دانلود و هیچ درخواستی ارسال نمی‌شود؛ اگر GTM تنظیم شده باشد GA4 مستقیم بارگذاری نمی‌شود (رویدادها به `dataLayer`) تا شمارش دوباره رخ ندهد. نقشهٔ راه سئو/آنالیتیکس/ادز/انبار در `SEO_ANALYTICS_PLAN.md` ثبت شد |
| 1.61 | 2026-11-29 | **آماده‌سازی استقرار واقعی (Railway) — بخش کد:** `trustProxies(at: '*')` به `backend/bootstrap/app.php` اضافه شد تا پشت پروکسی ابری، اسکیم `https` و IP واقعی کلاینت درست تشخیص داده شود (بدون آن آدرس‌های مطلق http ساخته می‌شد و rate limit همهٔ کاربران را یک IP می‌دید)؛ قفل‌شده با دو تست جدید در `TrustedProxyTest`. اسکریپت `frontend/scripts/generate-sitemap.mjs` اصلاح شد: `robots.txt` و `dist/_redirects` حالا **همیشه** ساخته می‌شوند (قبلاً بدون `VITE_SITE_URL` هیچ‌کدام نوشته نمی‌شد و سایت زنده robots نداشت) و `_redirects` علاوه بر ریدایرکت‌های ۳۰۱ خط fallback اسپا `/*  /index.html  200` را دارد تا رفرش مسیرهای عمیق ۴۰۴ ندهد؛ `sitemap.xml` مثل قبل فقط با `VITE_SITE_URL` ساخته می‌شود و ارجاع `Sitemap:` در robots هم شرطی شد. سند جدید `DEPLOY.md` (دو سرویس API/سایت با Root Directory درست، Volume روی `backend/storage/app/public`، Pre-Deploy شامل `migrate --force` + `storage:link` + `optimize`، Healthcheck `/up`، سرویس Cron برای `schedule:run`، نام متغیرهای هر سرویس، هشدار «`db:seed` فقط یک‌بار»، اسموک تست ۱۰ موردی و جدول عیب‌یابی) + ردیف آن در نقشهٔ `AGENTS.md` و §۴ سند. تولید اسکریپت: `_redirects`=۱ فایل، `robots.txt`=۱ فایل؛ کل تست بک‌اند ۶۰۰ تست/۳۰۲۷ assertion سبز، `npm run build` سبز (2.16s) و `oxlint` ۰ خطا/۲۲۴ فایل |
| 1.62 | 2026-12-02 | **انتقال «کارت محصول» به بخش محصولات + تفکیک قیمت/صرفه‌جویی/ارزش افزوده + صفحهٔ محصول:** بخش تنظیمات کارت از انتهای «تنظیمات فروشگاه» به صفحهٔ جدید `/admin/product-cards` (`pages/AdminProductCards.tsx`) منتقل شد؛ مسیر با گارد `settings.manage`، آیتم سایدبار «کارت محصول» بعد از «محصولات» (`adminNavItems.ts` + `adminSidebarLayout.ts`، گروه فروشگاه) و دکمهٔ میان‌بر در سرصفحهٔ `AdminProducts`؛ در `AdminSettings` فقط یک لینک راهنما ماند. سه سوییچ مستقل `savings` و `vat` به گروه‌های `grid`/`home`/`rail` بک‌اند (`StoreSetting::PRODUCT_CARD_DEFAULTS` + `AdminProductCardController`) و فرانت (`services/storeSettings.ts`: اینترفیس، پیش‌فرض، نرمال‌سازی) اضافه شد و گروه پنجم `detail` (ردیف قیمت صفحهٔ `/product/{slug}`) با گیت `product_card.detail` در `ProductDetail` اعمال می‌شود؛ `ProductCard` (`GridPrice`/`HomePrice`) پراپ‌های `showSavings`/`showVat` گرفت و ریل با `showVat={card.vat}` کار می‌کند (پیش‌فرض `rail.vat=false` برای حفظ رفتار امروز)؛ پیش‌نمایش زنده تب چهارم «صفحهٔ محصول» با نمای فشردهٔ ردیف قیمت (`DetailPricePreview`) گرفت. تست: ۱ تست جدید بک‌اند در `ProductCardSettingsTest`، ۲ تست جدید `ProductCard.test.tsx` و ۱ تست جدید `AdminProductCardSettings.test.tsx`؛ کل بک‌اند ۶۴۸ پاس (۳۲۰۹ assertion)، فرانت ۱۲۹ تست/۲۱ فایل، `tsc` پاک، `oxlint` ۰ خطا/۲۳۷ فایل، `build` سبز (2.15s) |
| 1.63 | 2026-12-02 | **پیش‌نمایش واقعی و تمام‌عرض «کارت محصول» (بازخورد مالک):** پیش‌نمایش از ستون ۳۲۰ پیکسلی به **بالای صفحه و تمام‌عرض** منتقل شد و به‌جای یک کارت تک، چند محصول واقعی با همان ظرف‌های سایت رندر می‌شود (شبکهٔ صفحهٔ محصولات `grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3`، صفحهٔ اصلی `grid-cols-2 … lg:grid-cols-4`، ریل `auto-cols-[70%] sm:auto-cols-[44%] lg:auto-cols-[calc((100%-3rem)/4)]`) تا عرض و ارتفاع دقیقاً اندازهٔ فروشگاه باشد. ردیف قیمت صفحهٔ محصول به کامپوننت مشترک `components/ProductPriceSummary.tsx` استخراج شد و `ProductDetail` و پیش‌نمایش هر دو از آن استفاده می‌کنند (کپی دستی `DetailPricePreview` حذف شد)؛ بخش «دادهٔ آزمایشی کارت» با ویرایش نام/قیمت/قیمت قبل/درصد تخفیف/موجودی/دسته/سایز/توضیح/مشمول‌مالیات و ساخت چهار کارت (تخفیف‌دار، بدون تخفیف، ناموجود، بدون ارزش افزوده) اضافه شد؛ فرم تنظیمات در `xl` دو ستونه شد و دکمهٔ «دیدن پیش‌نمایش» (`#card-preview`) به نوار ذخیرهٔ چسبیده آمد. تست: ۱ کیس جدید در `AdminProductCardSettings.test.tsx`؛ فرانت ۱۳۰ تست/۲۱ فایل، `tsc` پاک، `oxlint` ۰ خطا/۲۳۸ فایل، `build` سبز (2.50s) |
| 1.74 | 2026-12-06 | **لایهٔ درگاه پرداخت + «کارت به کارت» (پرداخت آنلاین بدون درگاه بانکی):** مهاجرت `2026_12_06_120000_create_payments_table` جدول `payments` (سفارش، `gateway`، `status`، `amount`، `ref_id`، `authority`، `callback_token`، `payer_reference`، `failure_reason`، `payload`، `claimed_at`/`paid_at`) و ستون `orders.payment_gateway` را افزود. قرارداد `App\Services\Payments\PaymentGateway` (`key/label/isEnabled/initiate/confirm`) + `PaymentGatewayManager` (از `config('payment.gateways')`؛ `active()`/`onlineEnabled()`/`enabledOptions()`) + `PaymentService` (`start`/`claim`/`settle`/`fail`/`openPayment`/`cancelOpen`؛ هر سفارش فقط یک تراکنش باز، `settle` idempotent، اعلان پنل هنگام اعلام پرداخت) ساخته شد؛ دو درایور: `ManualGateway` (کارت به کارت با `PAYMENT_CARD_NUMBER`/`PAYMENT_CARD_HOLDER`/`PAYMENT_MANUAL_DEADLINE_MINUTES`؛ تایید با `PATCH /admin/orders/{n}/payment` و `ref_id` اختیاری) و `FakeGateway` (پایهٔ تست بازگشت از درگاه؛ در production هارد-بلاک). `config/payment.php` کلیدهای `gateway`/`gateways` را گرفت. مسیرها: `POST /orders/{n}/pay` حالا `payment_url` (انتقال به درگاه)، `instructions` (کارت به کارت) یا حالت demo محلی را برمی‌گرداند و بدون درگاه فعال همان `403` قبلی با پیام «پرداخت آنلاین فروشگاه فعال نیست.»؛ `POST /orders/{n}/pay/manual/claim` (اعلام «پرداخت کردم»)، `GET /payments/callback/{gateway}` (عمومی، امنیت با `callback_token` + تایید سمت سرور، ریدایرکت به `/payment/{n}?result=success|failed`) و `GET /payments/{payment}/fake/start` (فقط غیر production). `payment_online_enabled` در `GET /store-settings` از «درایور فعال یا `payment.mode=demo`» ساخته می‌شود. `orders:release-abandoned` سفارشی که تراکنش باز دارد را لغو نمی‌کند. فرانت: `services/payments.ts` (`normalizeStartPaymentResponse`/`paymentResultFromQuery`/`paymentErrorMessage`/`startOrderPayment`/`claimManualPayment`)، صفحهٔ `Payment.tsx` با بنر نتیجهٔ درگاه، کارت «پرداخت کارت به کارت» (شمارهٔ کارت، کپی، مبلغ، مهلت، ورودی پیگیری، «پرداخت کردم»، حالت «در انتظار تایید») و `AdminOrders.tsx` دکمهٔ «ثبت دریافت وجه» را برای سفارش آنلاین هم نشان می‌دهد. تست: ۱۱ کیس جدید `tests/Feature/PaymentGatewayTest.php` (شامل idempotency بازگشت دوبار از درگاه و بلاک production) و ۱۰ تست `services/payments.test.ts`؛ کل بک‌اند **۶۸۱ تست/۳۳۷۶ assertion**، فرانت **۲۴ فایل/۱۶۲ تست**، `tsc` پاک، `oxlint` ۰ خطا (۲۴۴ فایل) و `build` سبز (2.99s). مستندات: DEPLOY.md (envهای کارت به کارت + `config:cache`)، SITE_GUIDE (روش تایید کارت به کارت)، APPEARANCE_MAP (کارت پرداخت دستی) و `.env.example` |
| 1.73 | 2026-12-06 | **ورود و ثبت‌نام با پیامک (OTP) + حفظ ورود با رمز:** مسیرهای عمومی `POST /auth/otp/request` و `POST /auth/otp/verify` با کنترلر جدید `App\Http\Controllers\Api\OtpAuthController` اضافه شد — کد ۶ رقمی تصادفی با TTL ۱۲۰ ثانیه که فقط **هش** آن در کش می‌ماند، حداکثر ۵ تلاش، cooldown ۶۰ ثانیه‌ای، سقف ۱۰ ارسال در شبانه‌روز برای هر شماره، limiter تازهٔ `otp` (۵/دقیقه به ازای شماره) و ارسال با همان `MessagingManager::driver('sms')` (بدون ثبت در `outbound_messages`)؛ `verify` حسابِ همان `users.phone` را وارد می‌کند و اگر نبود حساب تازه (بدون ایمیل/رمز) می‌سازد و `phone_verified_at` را ثبت می‌کند، سپس توکن Sanctum با همان ساختار `{user, token}` ورود معمولی برمی‌گرداند (`registered: true/false`)؛ نبود پیامک فعال = `503` با `sms_unavailable`. مهاجرت `2026_12_06_000000_add_phone_auth_to_users_table` ستون `phone_verified_at` را افزود، `email`/`password` را NULLپذیر کرد و `users.phone` را یکتا کرد (با پاک‌سازی مقدار خالی و مهار خطای دادهٔ تکراری). `AuthController` اکنون از trait مشترک `App\Support\PresentsAuthUser` استفاده می‌کند، `update` ایمیل را اختیاری می‌داند و `changePassword` برای حسابِ بدون رمز «رمز فعلی» نمی‌خواهد. فرانت: `services/otpAuth.ts` (`normalizeMobileInput` با ارقام فارسی/عربی-هندی و پیش‌شمارهٔ `+98`/`0098`، `isValidMobile`، `formatCountdown` با رقم فارسی، `requestOtp`/`verifyOtp`)، صفحهٔ `/login` دو تب «ورود با پیامک» (پیش‌فرض) و «ورود با رمز» با ورودی شماره، ورودی ۶ رقمی `dir=ltr`، شمارش معکوس ارسال مجدد و «تغییر شماره»، و `/register` یک نشانی به ورود پیامکی گرفت. چیدمان بدون پرش: هر دو پنل ورود و هر دو مرحلهٔ پیامک در یک سلول گرید (`grid` + `col-start-1 row-start-1`) روی هم رندر می‌شوند و پنل غیرفعال `invisible pointer-events-none` + `inert` + `aria-hidden` است، پس ارتفاع کارت وسط‌چین با تغییر تب/مرحله ثابت می‌ماند. تست: ۱۰ کیس جدید `tests/Feature/OtpAuthTest.php` و ۱۲ تست `services/otpAuth.test.ts`؛ کل بک‌اند **۶۷۰ تست/۳۳۳۲ assertion** سبز، فرانت **۲۳ فایل/۱۵۲ تست**، `tsc` پاک، `oxlint` ۰ خطا (۲۴۲ فایل) و `npm run build` سبز (2.59s) |
| 1.72 | 2026-12-06 | **نشانگر مینیمال مراحل خرید (Checkout Progress):** کامپوننت مشترک `components/CheckoutProgress.tsx` با چهار مرحلهٔ «سبد خرید → اطلاعات و ارسال → پرداخت → تأیید سفارش» ساخته شد و در سه صفحهٔ مسیر خرید (`Cart` با `current="cart"`، `Checkout` با `"details"`، `Payment` با `"payment"` و برای سفارش پرداخت‌شده/COD با `"done"`) بالای گرید محتوا و زیر سرصفحه رندر می‌شود. ظاهر مینیمال: دایره‌های ۲۴px با خط مویی ۱px بین آن‌ها — انجام‌شده = دایرهٔ توپر `brand-600` + تیک سفید، جاری = دایرهٔ تورفته با `ring-[3px] ring-brand-100` و برچسب `font-black`، بعدی = `border-line-strong` + متن `muted-soft`؛ همه با `transition-colors duration-300` و فاصله‌های منطقی (`ms-2`/`mx-2 sm:mx-3`) که در RTL درست می‌نشینند (کلاس رنگ/چیدمان از ادعای مالک: فقط با Tailwind موجود، بدون CSS جدید). زیر `sm` برچسب‌ها پنهان می‌شوند و سطر «مرحلهٔ ۲ از ۴» + عنوان همان مرحله با رقم فارسی (`toPersianDigits`) بالای ریل می‌آید تا ریل در موبایل شلوغ نشود. دسترس‌پذیری: `nav[aria-label="مراحل خرید"]`، `aria-current="step"` تنها روی مرحلهٔ جاری، خطوط اتصال `aria-hidden` و متن پنهان `sr-only` «انجام شد» برای مراحل تکمیل‌شده. تست: ۶ کیس جدید در `CheckoutProgress.test.tsx`؛ فرانت ۲۲ فایل/۱۴۰ تست سبز، `tsc` پاک، `oxlint` ۰ خطا (۲۴۰ فایل)، `build` 1.71s و وجود `.ring-[3px]`/`.ms-2`/`.ring-brand-100` در CSS بیلد چک شد. بک‌اند دست‌نخورده |
| 1.71 | 2026-12-03 | **تصویر جدا برای موبایل و دسکتاپ کارت‌های «دسته‌بندی محصولات» (تکمیل ۱.۷۰):** چون کارت در موبایل/تبلت عریض (~۲:۱) و در دسکتاپ (`lg` +) مربع ۱:۱ رندر می‌شود، یک فایل در هر دو نسبت کادر درستی نمی‌داد. کلید دوم `home_category_cards_mobile` (پیش‌فرض `{}`) به `store_settings` اضافه شد و `StoreSetting::homeCategoryCardImages($variant)`/`saveHomeCategoryCardImages($images, $variant)` نسخه‌دار شدند (`HOME_CATEGORY_CARD_VARIANTS = ['desktop','mobile']`؛ مقدار ناشناخته = دسکتاپ). `POST /admin/content/category-cards/image` فیلد اختیاری `variant` گرفت (نبودن = دسکتاپ) و فایل قبلی فقط همان نسخه پاک می‌شود؛ `DELETE /admin/content/category-cards/{slug}?variant=mobile` تنها تصویر موبایل را حذف می‌کند؛ پاسخ `index` حالا `mobile_image`/`mobile_url` هم دارد و `GET /store-settings` هر دو نقشه را برمی‌گرداند. فرانت: `services/homeCategoryCards.ts` (نوع `HomeCategoryCardVariant`، فیلدهای `mobile_image`/`mobile_url`)، `services/storeSettings.ts` (کلید `home_category_cards_mobile` + تابع صادرشدهٔ `normalizeCategoryCardImages` که هر دو نقشه را — حتی به‌شکل رشتهٔ JSON در کش قدیمی — نرمال می‌کند)، تب «کارت‌های دسته‌بندی» (`AdminHomeCategoryCardsPanel`) برای هر کارت دو کادر پیش‌نمایش/آپلود/حذف جدا شد (دسکتاپ مربع ۱۶۰۰×۱۶۰۰، موبایل عریض ۱۲۰۰×۶۰۰) و `CategoryCard` در `Home.tsx` با `<picture>` + `<source media="(min-width: 1024px)">` فقط فایل همان اندازه را دانلود می‌کند؛ خالی‌بودن نسخهٔ موبایل یعنی همان تصویر دسکتاپ (سازگار با تنظیم فعلی). تست: ۷ تست جدید در `AdminHomeCategoryCardTest`؛ کل بک‌اند ۶۶۰ تست/۳۲۷۷ assertion سبز، فرانت ۱۳۴ تست/۲۱ فایل (۴ تست جدید `normalizeCategoryCardImages`)، `tsc` پاک، `oxlint` ۰ خطا (۲۳۸ فایل)، `build` سبز (2.05s) و وجود `.aspect-[2/1]` در CSS بیلد چک شد |
| 1.70 | 2026-12-03 | **بازنگری ۱.۶۹ به درخواست مالک («موبایل عریض و تمام‌عرض باشد، دسکتاپ طرح دیگری»):** موبایل به حالت قبل برگشت — تک‌ستونه و کل عرض (`grid-cols-1 gap-4`)، کارت‌ها بدون نسبت ثابت و با `min-h-[176px]` (نسبت ≈۲:۱ مثل بنر)، متن/آیکن هم به اندازه‌های قبلی (عنوان `font-black leading-7`، توضیح `text-sm leading-6`، آیکن `h-11 w-11`، پدینگ `p-5`)؛ فقط `line-clamp-2` برای جلوگیری از سرریز ماند. ردیف تمام‌عرض «همه محصولات» موبایل (`sm:hidden`) برگشت و لینک سرصفحه به `sm:inline-flex` (زیر `sm` فقط یک نقطهٔ ورود). کاشی ۳:۴ حذف شد. **دسکتاپ چیدمان «بنتو»:** `lg:grid-cols-4 lg:grid-rows-2` با کارت «سوتین» به‌صورت `lg:col-span-2 lg:row-span-2` (کارت بزرگ) و چهار کارت دیگر `lg:aspect-square`؛ چون ردیف‌ها را مربع‌های ۲۳۲px (۱۰۲۴px) و ۲۹۶px (۱۲۸۰px) می‌سازند، کارت بزرگ هم دقیقاً ۴۸۰×۴۸۰ و ۶۰۸×۶۰۸ می‌شود (یک نسبت ۱:۱ برای همه، دو اندازه). `CategoryCard` برای همین کار پراپ `className` گرفت. تبلت (`sm`) دوستونه با کارت‌های عریض ماند. تأیید: `tsc` پاک، `oxlint` ۰ خطا (۲۳۸ فایل)، ۱۳۰ تست/۲۱ فایل، `build` 2.53s و وجود `aspect-ratio:1`، `grid-template-rows:repeat(2` و `min-height:0` در CSS بیلد چک شد |
| 1.69 | 2026-12-03 | **هم‌اندازه‌شدن کارت‌های «دسته‌بندی محصولات» صفحهٔ اصلی (بازخورد مالک: «عکس‌ها در موبایل عریض‌ترند»):** ریشه این بود که کارت نسبت ثابت نداشت و ارتفاعش از محتوا (`min-h-[176px]`) می‌آمد؛ با عرض ۳۴۳px موبایل نسبت ۱.۹۵:۱ و با عرض ۲۳۷px در `xl` نسبت ۱.۳۵:۱ می‌شد و `object-cover` عکس را در هر اندازه متفاوت می‌برید. حالا `CategoryCard` با `aspect-[3/4]` رندر می‌شود (به‌جای `min-h-[176px]`/`h-full`) و موبایل دوستونه شد: `grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5` (تعداد ستون‌ها طوری انتخاب شد که با نسبت ۳:۴ ارتفاع کارت در هر اندازه معقول بماند: ۱۶۵×۲۲۰ موبایل، ۱۸۹×۲۵۲ تبلت، ۲۳۷×۳۱۶ دسکتاپ). چون ۵ دسته در چیدمان زوج یک خانهٔ خالی می‌گذاشت، کاشی لینک «همهٔ محصولات» با همان نسبت داخل گرید اضافه شد (`lg:hidden`)؛ در عوض ردیف تمام‌عرض «همه محصولات» بالای گرید که فقط در موبایل دیده می‌شد حذف و لینک سرصفحه از `sm` به `lg` منتقل شد تا در هر اندازه فقط یک نقطهٔ ورود باشد. متن‌ها برای کارت باریک‌تر تنظیم شد: عنوان `text-[15px] sm:text-base`، توضیح `text-xs sm:text-sm`، هر دو `line-clamp-2`، پدینگ/گپ `p-4 sm:p-5` و آیکن `h-10 sm:h-11`؛ `justify-between` هم همیشه فعال است تا آیکن بالا و متن پایین کارت بنشیند. تأیید: `tsc` پاک، `oxlint` ۰ خطا (۲۳۸ فایل)، ۱۳۰ تست/۲۱ فایل، `build` سبز (2.08s) و وجود `aspect-ratio:3/4` و `-webkit-line-clamp:2` در CSS بیلد چک شد؛ `APPEARANCE_MAP.md` §۴ به‌روز شد |
| 1.68 | 2026-12-03 | **دکمهٔ «افزودن به سبد» در موبایل تک‌خطی و وسط‌چین شد:** برچسب دکمه به `size="md"` (`px-5`) با عرض کم موبایل می‌شکست و در ارتفاع ثابت `h-12` بیرون می‌زد. حالا `size="sm"` (پدینگ افقی کمتر، همان `text-sm`) با `className="h-12"` و برچسب داخل `<span className="whitespace-nowrap break-keep">` قرار گرفت تا هرگز به خط دوم نرود؛ وسط‌چینی افقی/عمودی از `items-center`/`justify-center` خودِ `Button` می‌آید و آیکن زیر ۳۶۰px پنهان می‌ماند تا جا باز شود. تأیید: `tsc` پاک، `oxlint` ۰ خطا (۲۳۸ فایل)، `npm run test` ۱۳۰ تست/۲۱ فایل، `build` سبز (2.20s) و وجود `white-space:nowrap` در CSS بیلد چک شد. APPEARANCE_MAP §۸ به‌روز شد (تصمیم زیرساخت ۱.۶۸ بدون تغییر کد فقط در `Start.txt` است) |
| 1.67 | 2026-12-03 | **هم‌ترازی و بازطراحی ردیف «تعداد + افزودن به سبد» در صفحهٔ محصول:** ریشهٔ ناهم‌ترازی این بود که جعبهٔ تعداد `h-11` (۴۴px داخلی) + ۲px بوردر = ۴۶px بود ولی دکمهٔ `Button` با `size="md"` (`px-5 py-3` + خط ۲۰px) ۴۴px می‌شد؛ `items-stretch` فقط ستون سمت دکمه را ۴۶ می‌کرد و خودِ دکمه ۴۴ می‌ماند. حالا هر دو ستون `h-12` (۴۸px) و هم‌لبه‌اند؛ `−`/`+` متنی با آیکن‌های `Minus`/`Plus` (lucide، `strokeWidth=3`) عوض شد تا وسط‌چینِ نوری درست باشد، عدد در خانهٔ `min-w-10` با `bg-cream/60`، `border-x` و `tabular-nums` نشست، عرض دکمه‌ها `w-9` شد و `hover:` با `enabled:hover:` جایگزین شد (در حالت `disabled` هم اثر نمی‌گذاشت باشد)، `focus-visible:ring-inset`، `aria-label` («کاهش/افزایش تعداد»)، `role="group" aria-label="تعداد"` و `aria-live` روی عدد اضافه شد؛ فاصلهٔ بالای ردیف `mt-3 → mt-4`. برای صفحه‌های باریک‌تر از ۳۶۰px آیکن سبد پنهان می‌شود (`min-[360px]:inline-flex`) تا متن «افزودن به سبد خرید» نشکند. ردیف در `APPEARANCE_MAP.md` §۸ ثبت شد. تأیید: `tsc` پاک، `oxlint` ۰ خطا (۲۳۸ فایل)، `npm run test` ۱۳۰ تست/۲۱ فایل، `build` سبز (2.24s) و وجود کلاس `min-[360px]` در CSS بیلد بررسی شد |
| 1.66 | 2026-12-02 | **تکمیل دادهٔ ناقص محصولات (رفع ریشهٔ «صفحهٔ محصول خالی»):** ریشهٔ شکایت مالک در ۱.۶۴ (دیده‌نشدن برند/سایز/رنگ/کد کالا) نبودِ داده بود، نه نقص صفحه (`ProductDetail` ردیف‌ها را شرطی رندر می‌کند). کامند جدید `php artisan products:fill-missing [--all] [--dry-run]` فقط فیلدهای **خالی** را پر می‌کند و هیچ مقدار موجودی را بازنویسی نمی‌کند: کد کالا به الگوی `{برند}-{دسته}-{شمارهٔ محصول}` (مثل `LNA-SLP-018`)، برند از نام محصول، وزن پیش‌فرض دسته به کیلوگرم (برای هزینهٔ ارسال)، توضیح کوتاه/کامل الگویی فارسی (با سایزها و رنگ‌ها)، رنگ‌های مشکی/نود/سفید و تنوع‌های سایز (سوتین: 75B/80B/85B، بقیه: S/M/L/XL) با تقسیم موجودی فعلی محصول بین سایزها (جمع موجودی ثابت می‌ماند تا `OrderStockService` دچار اختلاف نشود)، و تصویر جایگزین از `database/seeders/assets/product-placeholders/{slug}.jpg` برای محصول بی‌تصویر. رنگ/سایز فقط برای دسته‌های کاتالوگ لباس زیر (`PurgeLegacyCatalog::CATEGORY_SLUGS`) ساخته می‌شود و تصویر واقعی/برند نامعلوم در گزارش «باقی‌مانده» می‌آید. `StoreSeeder` هم حالا پالت رنگ هر محصول را idempotent سید می‌کند (`COLOR_PALETTE`؛ پیش‌تر هیچ رنگی seed نمی‌شد) تا نصب تازه صفحهٔ کامل داشته باشد. ۵ تست جدید در `FillMissingProductDataTest` (کل بک‌اند ۶۵۳ تست سبز)؛ اجرای محلی: ۱ محصول تکمیل شد (بستهٔ سه‌عددی شورت نخی بهرنگ رنگ گرفت) |
| 1.65 | 2026-12-02 | **برگشت تب «صفحهٔ محصول» به نمای سبک (بازخورد مالک: «زیاد جالب و کاربردی نشد»):** نسخهٔ ۱.۶۴ این تب را با `iframe` از کل صفحهٔ محصول نشان می‌داد؛ چون تنظیمات این گروه فقط ردیف قیمت را کنترل می‌کند، فایده‌اش کم بود و هزینه داشت (بارگذاری کل SPA داخل فریم، کلیک‌های واقعی مثل افزودن به سبد روی مرورگر خودِ مدیر، و یک پل `localStorage` برای تنظیمات ذخیره‌نشده). حالا `DetailPricePreview` برگشت (همان جعبهٔ قیمت/گارانتی/موجودی با `ProductPriceSummary` و پیام خاموش‌بودن قیمت) و کنارش دکمهٔ «دیدن صفحهٔ کامل محصول در تب جدید» به `/product/{slug}` لینک می‌دهد (در حالت «دادهٔ آزمایشی» جایش پیام «دادهٔ آزمایشی محصول واقعی ندارد» می‌آید). کل پل حذف شد: `PRODUCT_CARD_PREVIEW_PARAM`/`isProductCardPreviewFrame`/`readProductCardPreviewSettings`/`writeProductCardPreviewSettings` از `services/storeSettings.ts`، `STORAGE_KEYS.productCardPreview` از `utils/storageKeys.ts` و override در `hooks/useStoreSettings.ts` (هوک دقیقاً مثل قبل شد). تست `AdminProductCardSettings.test.tsx` بازنویسی شد (ردیف قیمت + `href` لینک + پیام دادهٔ آزمایشی)؛ فرانت ۱۳۰ تست/۲۱ فایل، `tsc` پاک، `oxlint` ۰ خطا/۲۳۶ فایل. درس ثبت‌شده در `Start.txt`: پیش‌نمایش باید فقط همان چیزی را بسازد که تنظیماتش کنترل می‌کند؛ «نمایش کل صفحه» کار این صفحه نیست و نبودِ اطلاعات در صفحهٔ واقعی معمولاً یعنی دادهٔ محصول ناقص است، نه نقص پیش‌نمایش |
| 1.64 | 2026-12-02 | **تب «صفحهٔ محصول» = خودِ صفحهٔ واقعی سایت (بازخورد مالک: «اطلاعات صفحه محصول و تصویرش ناقص است»):** نمای خلاصهٔ قبلی (فقط جعبهٔ قیمت) حذف شد و به‌جایش `AdminProductCardSettingsPreview` یک `iframe` از `/product/{slug}?card-preview=1` نشان می‌دهد تا گالری تصویر، برند، دسته، کد کالا، وزن، ویژگی‌ها، رنگ‌ها، تنوع‌ها و نشان‌های اعتماد هم دیده شوند. برای زنده‌بودن پیش از ذخیره: کلید جدید `STORAGE_KEYS.productCardPreview` (`behrang-shop-product-card-preview`) + توابع `isProductCardPreviewFrame`/`readProductCardPreviewSettings`/`writeProductCardPreviewSettings` در `services/storeSettings.ts`؛ فرم با هر تغییر آن را می‌نویسد، `useStoreSettings` فقط داخل همان فریم (پارامتر `card-preview` + `window.parent !== window`) آن را روی `product_card` سوار می‌کند و با رویداد `storage` به‌روز می‌ماند، و با خروج از تب کلید پاک می‌شود (سایت بیرون پنل دست‌نخورده). سه دکمهٔ عرض (۳۷۵/۷۶۸/تمام‌عرض، فقط `maxWidth` بدون لود دوباره) + لینک «باز کردن در تب جدید»؛ در حالت دادهٔ آزمایشی فریم رندر نمی‌شود و پیام توضیحی می‌آید. تست `AdminProductCardSettings.test.tsx` بازنویسی شد (src فریم + همگام‌سازی کلید Storage بدون `PUT`)؛ فرانت ۱۳۰ تست/۲۱ فایل، `tsc` پاک، `oxlint` ۰ خطا/۲۳۶ فایل، `build` سبز (2.35s)؛ بک‌اند تغییر نکرد |
| 1.60 | 2026-11-29 | **تصویر پشت متن کارت‌های «دسته‌بندی محصولات» + مدیریتش در محتوا + هم‌ترازی سرصفحهٔ بخش:** پنج کارت ثابت صفحهٔ اول حالا می‌توانند تصویر پس‌زمینه داشته باشند؛ کلید `home_category_cards` در `store_settings` (JSON: slug → مسیر فایل، اسلاگ‌های مجاز `HOME_CATEGORY_CARD_SLUGS`: bra/panties/lingerie-sets/sleepwear/shapewear) با متدهای `StoreSetting::homeCategoryCardImages`/`saveHomeCategoryCardImages` و کنترلر جدید `AdminHomeCategoryCardController` (`GET/POST /admin/content/category-cards[/image]` + `DELETE /admin/content/category-cards/{slug}`، مجوز همان `banners.manage`) — آپلود در پوشهٔ `category-cards` (WebP مثل بقیه)، فایل قبلی هنگام تعویض/حذف پاک می‌شود و کش تنظیمات عمومی تازه؛ `GET /store-settings` همان نقشه را برمی‌گرداند و `services/storeSettings.ts` آن را در `StorefrontSettings.home_category_cards` نرمال می‌کند (شیء یا JSON رشته از کش قدیمی). تب جدید «کارت‌های دسته‌بندی» در `pages/AdminContent.tsx` + `components/AdminHomeCategoryCardsPanel.tsx` (پیش‌نمایش، افزودن/تغییر/حذف، نام کارت از دستهٔ هم‌اسلاگ) و در `Home.tsx` کارت `CategoryCard` با `backgroundImage` تصویر + لایهٔ گرادیان و متن سفید رندر می‌شود (بدون تصویر، همان کارت سادهٔ قبلی). هم‌ترازی: تیتر «دسته‌بندی محصولات» و لینک «همه محصولات» در یک ردیف `flex` قرار گرفتند (قبلاً لینک نسبت به کل بلوک شامل خط «استایل زنانه» وسط‌چین بود و هم‌راستا دیده نمی‌شد). ۱۰ تست بک‌اند جدید در `AdminHomeCategoryCardTest` (شامل بررسی نقشه در `GET /store-settings`؛ کل ۵۹۸ تست/۳۰۲۱ assertion سبز)؛ `tsc` سبز، `oxlint` ۰ خطا/۲۲۴ فایل و `build` سبز (1.73s) |
| 1.59 | 2026-11-28 | **خروج داخل منوی حساب + انتقال منو به لبهٔ چپ هدر + رفع بیرون‌زدن منوی موبایل:** «خروج از حساب کاربری» از هدر حذف و به **تهٔ منوی حساب** منتقل شد (prop اختیاری `onLogout` در `components/AccountNameMenu.tsx`، آیتم `role="menuitem"` با آیکن `LogOut`، حالت `disabled`/«در حال خروج…» تا پایان درخواست و بسته‌شدن منو بعد از خروج؛ صفحهٔ `/account` که دکمهٔ خروج خودش را دارد این prop را نمی‌گیرد) تا هدر خلوت‌تر شود؛ ترتیب نوارهای هدر هم عوض شد: منوی حساب **آخرین آیتم و بعد از سبد خرید** است (موبایل و دسکتاپ) و دکمهٔ «ورود» نیز همان‌جا برای مهمان می‌نشیند. چون دکمه از لبهٔ راست به لبهٔ چپ رفت، قاعدهٔ لنگر منو یک‌دست شد: `start-0` فقط برای دکمهٔ نام‌دار سربرگ کارت `/account` (باز شدن به چپ) و `end-0` برای دکمه‌های هدر (باز شدن به راست، داخل صفحه) — همان جابه‌جایی که باعث می‌شد منو در موبایل از لبهٔ راست بیرون بزند؛ عرض منوی آیکنی موبایل `calc(100vw-2.5rem)` شد تا تقریباً تمام عرض صفحه را بگیرد و وسط‌چین زیر هدر دیده شود (منوهای نام‌دار همان `w-72`). ۲ تست جدید در `AccountNameMenu.test.tsx` (آیتم خروج فقط با `onLogout` و فراخوانی/بسته‌شدن)؛ `tsc` سبز و `oxlint` ۰ خطا/۲۲۰ فایل؛ کل تست فرانت همچنان به بلاکر Vitest/Vite (§۱۴ بند ۱۶) نمی‌رسد |
| 1.58 | 2026-11-28 | **رفع سرریز افقی کارت‌ها در موبایل (ثبت‌نام/حساب) + جای‌گیری منوی حساب:** ریشه با اندازه‌گیری headless پیدا شد: شبکهٔ بیرونی `Register.tsx` ستون صریح نداشت، پس در موبایل ستون «خودکار» می‌ساخت و عرض آن از **min-content** محتوا می‌آمد؛ کارت `StoreChannelsSection` متن `truncate` (یعنی `white-space: nowrap`) دارد و ستون را در ویوپورت ۳۹۰px به ۴۲۳px می‌رساند (سند: `scrollWidth=404`، `body.scrollWidth=439`) — هر دو کارت ۳۳px از صفحه بیرون می‌زدند و `min-w-0` روی فرزندان کافی نبود چون سهم min-content کاهش نمی‌یابد. اصلاح: `grid-cols-1` (یعنی `repeat(1, minmax(0,1fr))`) در به‌علاوهٔ `grid-cols-1` روی شبکه‌های داخلی فرم‌ها و شبکهٔ کارت‌های سفارش (`AccountOrders`)، و در `Account.tsx` `grid-cols-1` + `min-w-0`/`shrink-0` روی ردیف‌های آیکن‌دار + `break-words` نام و `break-all` ایمیل/موبایل؛ منوی نام حساب هم در حالت راست‌به‌چپ برعکس لنگر می‌شد (`end-0` برای دکمهٔ نام‌دار = رشد به راست و بیرون‌زدن از کارت/صفحه): حالا `start-0` برای حالت‌های نام‌دار و `end-0` برای آیکن هدر موبایل، عرض `w-72` (۲۸۸px، داخل کارت ۳۰۳px در ۳۷۵px) و توضیح‌های میان‌بر از `truncate` به `leading-5` تغییر کرد تا کامل دیده شوند؛ نام هم در صورت بلندبودن می‌شکند؛ `tsc` سبز، `oxlint` ۰ خطا/۲۲۲ فایل و `build` سبز (1.99s)؛ اندازه‌گیری دوباره در ۳۲۰/۳۷۵/۳۹۰px: `scrollWidth == clientWidth` (بدون سرریز) | 
| 1.57 | 2026-11-27 | **بازبینی ظاهری قوس + شیشه‌ای‌شدن منوی پایین موبایل:** (۱) با فعال‌شدن تب کنار قوس، گوشهٔ مستطیل تب داخل بریدگی می‌رفت چون شعاع قوس (۴۴px) از نیم‌عرض جای خالی (۳۸px) بزرگ‌تر بود: حالا شعاع از خود دکمه ساخته می‌شود (`--mobile-nav-fab: 56px` + `--mobile-nav-fab-ring: 6px` → `--mobile-nav-notch: 34px`)، هاب دکمه طوری جابه‌جا شد که مرکزش روی خط بالای نوار بنشیند (حلقهٔ ۶px یکنواخت دور دکمه) و جای خالی با `--mobile-nav-slot: 72px` و `flex: 0 0 auto` از تب‌ها جدا شد؛ تب‌ها هم `margin: 4px 2px` + `border-radius: 16px` گرفتند تا پس‌زمینهٔ تب فعال به لبهٔ نوار نچسبد؛ (۲) نوار به دو `mobile-nav-group` هم‌عرض تقسیم شد و `Math.floor` جای `Math.ceil` آمد تا با ۳ میان‌بر هم دکمه دقیقاً وسط بماند (قبلاً نیم‌آیتم جابه‌جا می‌شد و روی تب کنارش می‌افتاد)؛ (۳) شیشه‌ای: `background: color-mix(in srgb, var(--color-surface) 82%, transparent)` + `backdrop-filter: blur(16px) saturate(150%)` روی `.mobile-nav-surface`؛ `filter: drop-shadow` از `.mobile-nav-shell` برداشته شد چون هر `filter`/`mask` روی والد یک «backdrop root» می‌سازد و شیشه را بی‌اثر می‌کند — سایهٔ نرم حالا با گرادیان خطی + هالهٔ دایره‌ای روی `.mobile-nav-shell::before` است — `tsc` سبز، `oxlint` ۰ خطا/۲۲۲ فایل و `build` سبز (۲۲۱۴ ماژول)؛ بازبینی چشمی ۳۲۰/۳۷۵/۴۱۴px و دارک‌مود باقی است |
| 1.56 | 2026-11-27 | **نوار پایین موبایل قابل ویرایش از پنل + دکمهٔ شناور با لوگو و قوس وسط:** هفت کلید تازه در `StoreSetting::DEFAULTS` — `mobile_nav_enabled`، `mobile_nav_items` (JSON آرایه‌ای ۲–۴ ردیف با `label`/`url`/`icon`/`badge`)، `mobile_nav_quick_links` (JSON آرایه‌ای تا ۶ ردیف با `label`/`hint`/`url`/`icon`)، `mobile_nav_fab_mode` (`panel`/`link`)، `mobile_nav_fab_url`، `mobile_nav_fab_logo`؛ `HeaderFooterController` اعتبارسنجی/رمزگذاری JSON، فهرست آیکن مجاز (`NAV_ICONS`، ۲۰ آیکن)، رد حالت `link` بدون نشانی با `422`، پاک‌سازی مقدار خراب، متد آپلود `POST /admin/header-footer/mobile-logo` (پوشهٔ `mobile-nav` دیسک public، WebP اختیاری، مجوز `settings.manage`) و حذف فایل لوگوی قبلی هنگام تعویض (`deleteReplacedNavLogo`) گرفت؛ `config/media.php` پوشهٔ `mobile-nav` را به `webp.directories` اضافه کرد و ثبت شد که نقشهٔ `media:prune` مقادیر `store_settings` را پوشش نمی‌دهد (بدهی ۱۷ در §۱۴)؛ فرانت: `services/headerFooter.ts` (`MOBILE_NAV_ICONS`، `MOBILE_NAV_ITEMS_MIN/MAX`، `MOBILE_NAV_QUICK_LINKS_MAX`، `MOBILE_NAV_BADGES`، نرمال‌سازی ردیف‌ها)، `MobileBottomNav` از `useHeaderFooter` می‌خواند (نقشهٔ آیکن `NAV_ICON_COMPONENTS`، هایلایت با `isNavItemActive`، نشان cart/wishlist از همان Context، ردیف‌های ثابت جست‌وجو و ۱۸+، نشانی `/account` برای مهمان → `/login`، خاموش‌شدن کامل با `mobile_nav_enabled`)، دکمهٔ شناور لوگوی آپلودی را نشان می‌دهد و در حالت `link` خودش لینک می‌شود، `Layout` جای خالی انتهای محتوا را با همان تنظیم هم‌گام کرد؛ طراحی: قوس نیم‌دایره‌ای وسط نوار با `mask-image` روی `.mobile-nav-surface` و سایهٔ `filter: drop-shadow` روی `.mobile-nav-shell` (`--mobile-nav-notch: 44px`)، هاب دکمهٔ شناور شفاف شد و دکمه داخل قوس از مستطیل جدا دیده می‌شود؛ پنل «هدر و فوتر» بخش «منوی پایین موبایل» گرفت (چک‌باکس نمایش، حالت دکمه، آپلود/حذف/پیش‌نمایش لوگو و دو ویرایشگر ردیفی با آیکن و نشان) — ۶ تست جدید `HeaderFooterTest` (۱۵ پاس/۱۰۷ assertion) و ۴ تست جدید `MobileBottomNav.test.tsx`؛ کل تست‌های بک‌اند ۵۸۸ پاس (۲۹۸۶ assertion)؛ `tsc` سبز، `oxlint` ۰ خطا/۲۲۲ فایل و `npm run build` سبز (۲۲۱۴ ماژول) |
| 1.55 | 2026-11-27 | **رفع پس‌زمینهٔ روشن پشت بنرها در حالت تاریک:** `BANNER_SECTION_SURFACE_CLASS` در `frontend/src/utils/bannerGrid.ts` از `bg-white` به `bg-surface` تغییر کرد. سفید Tailwind از توکن‌های `@theme` نمی‌آید و در `styles/dark-mode.css` عمداً دست‌نخورده مانده (تا `text-white` روی دکمه‌های توپُر روشن بماند)؛ بنابراین سطح پشت هر پنج بخش بنر صفحهٔ اول (هیرو دسکتاپ، بنر بالای موبایل، نوار بنرهای کوتاه، بخش چندستونه و بنر وسط موبایل) در حالت تاریک روشن می‌مانْد و با بنر کوچک‌تر (`fit=contain` و کادر `w-fit`) به‌صورت نوار روشن پشت و اطراف بنر دیده می‌شد. با `--color-surface` رنگ در حالت روشن همان سفید قبلی (بدون تغییر ظاهری) و در تاریک سطح تیرهٔ سایت (`#151d19`، هم‌رنگ هدر/فوتر) است؛ `tsc`/`oxlint` و `build` سبز |
| 1.54 | 2026-11-26 | **منوی دسته‌بندی موبایل لب‌به‌لب + تصویر دسته از پنل:** پنل `CategoryMenu` در موبایل با `-mx-4 px-4 sm:-mx-6 sm:px-6` از کانتینر بیرون می‌زند (پس‌زمینه تا لبهٔ صفحه، متن‌ها هم‌تراز صفحه) و دکمهٔ «دسته‌بندی محصولات» تمام‌عرض شد؛ در هر ردیف (دسته و زیردستهٔ پنل موبایل و زیردستهٔ دراپ‌داون دسکتاپ) تصویر کوچک سمت راست نام نشان داده می‌شود با کامپوننت محلی `CategoryThumb` (اندازه‌های md/sm/xs، جانشین حرف اول برای دستهٔ بدون تصویر، `getStorageUrl`، `loading="lazy"`) و ردیف «همه محصولات» بالای پنل موبایل با همان قالب ردیف‌های دسته هم‌تراز شد؛ در صفحهٔ اصلی («دسته‌بندی محصولات») دکمهٔ سرصفحه در موبایل با `hidden sm:inline-flex` پنهان و یک ردیف تمام‌عرض هم‌تراز کارت‌ها (`sm:hidden`) جای آن آمد؛ بکاند: مسیر `POST /admin/categories/image` (`AdminCategoryController@uploadImage` با `admin.permission:categories.manage`) — پوشهٔ `categories/` دیسک public، تبدیل اختیاری WebP و برگشت `path`/`url`/ابعاد + پاک‌کردن کش فروشگاه؛ `config/media.php` پوشهٔ `categories` را به تبدیل WebP و نقشهٔ `media:prune` (جدول `categories` ستون `image`) اضافه کرد؛ پنل: دکمهٔ «بارگذاری تصویر» + «حذف تصویر» + پیش‌نمایش در فرم دسته (فیلد مسیر دستی هم ماند) و `image` در `StorefrontCategory`؛ ستون `categories.image` از قبل بود (مایگریشن ۲۰۲۶_۰۹_۱۴) و در پاسخ عمومی `/categories` می‌آید — ۴ تست جدید `AdminCategoryTest` (۱۲ پاس) + `MediaPruneTest` ۶ پاس؛ `tsc`/`oxlint` (۰ خطا/۲۲۲ فایل) و `build` سبز (۲۲۱۴ ماژول) |
| 1.53 | 2026-11-26 | **ناوبری پایین موبایل + دکمهٔ شناور (FAB):** کامپوننت جدید `components/MobileBottomNav.tsx` (فقط `md:hidden`) در `Layout` بعد از فوتر و ابزار تم رندر می‌شود: چهار میان‌بر «خانه» `/`، «فروشگاه» `/products` (روی `/product/:slug` هم فعال)، «علاقه‌مندی» `/wishlist` و «سبد خرید» `/cart` با نشان تعداد از همان Context هدر (`useCart`/`useWishlist`) و آیتم فعال با `useLocation` + `aria-current="page"`؛ دکمهٔ شناور وسط (هاب سفید + گرادیان متحرک برند→آلو→صورتی با `@keyframes mobile-fab-flow`/`mobile-fab-sweep` در `styles/storefront-extras.css`) پنل «دسترسی سریع» را باز می‌کند: فوکوس کادر جست‌وجوی هدر (شناسهٔ مشترک `HEADER_SEARCH_INPUT_ID` که از `HeaderSearch` اکسپورت شد)، حساب کاربری (`/account` برای کاربر واردشده و `/login` برای مهمان)، پیگیری سفارش `/track-order`، راهنمای سایز `/size-guide`، مقالات `/articles` و بخش ویژهٔ ۱۸+ `/adult` (گرادیان رز)؛ بستن پنل با دکمه، `Esc`، کلیک روی پس‌زمینهٔ تار و هر تغییر مسیر. ارتفاع نوار در متغیر `--mobile-nav-height` نگه داشته می‌شود و `.mobile-nav-spacer` در `Layout` فضای انتهای محتوا را جبران می‌کند؛ کارت نصب PWA، ابزار تم و ویجت پشتیبانی در موبایل بالای نوار منتقل شدند (همه رنگ‌ها از توکن‌های `--color-*` و `env(safe-area-inset-bottom)` رعایت شده). تأیید: `npx tsc --noEmit` سبز، `oxlint` روی چهار فایل دست‌خورده ۰ خطا، `npm run build` سبز (۲۲۱۴ ماژول) — **تست فرانت اجرا نشد:** محیط فعلی با بلاکر نسخهٔ Vitest/Vite (بند ۱۶ §۱۴ و بند ۱۷ `Start.txt`) حتی فایل‌های دست‌نخورده را هم سقوط می‌دهد؛ ۷ تست جدید در `components/MobileBottomNav.test.tsx` نوشته شد و پس از رفع بلاکر باید اجرا شود |
| 1.52 | 2026-11-25 | **بخش ویژهٔ بزرگسالان (۱۸+):** ستون `products.is_adult` (مایگریشن `2026_12_06`، پیش‌فرض false) + فیلد در `Product`؛ `ProductController@listingQuery` همیشه کوئری را به پرچم `adult` درخواست مقید می‌کند (بدون آن فقط کالاهای عادی) و `featured`/`newest` همچنین؛ صفحهٔ دسته (`CategoryController@show`)، صفحهٔ برند (`BrandController@show`)، شمارش sitemap (`AdminSeoController`) و فید Google Merchant کالاهای ۱۸+ را حذف می‌کنند؛ پنل: تیک «کالای ویژهٔ بزرگسالان» در فرم محصول (`AdminProductController` + `pages/AdminProductForm.tsx`)، فیلتر `adult=yes|no` در `GET /admin/products` و برچسب «۱۸+» در فهرست/کارت‌ها؛ فرانت: صفحهٔ `/adult` (`pages/AdultProducts.tsx`) با جست‌وجو/مرتب‌سازی/چیپ دسته/صفحه‌بندی و تم تیره-رز، دروازهٔ سنی `components/AdultGate.tsx` + `utils/adultGate.ts` + `hooks/useAdultConsent.ts` (کلید `behrang-shop-adult-consent`، فقط مرورگر، بدون سرور) که محصول ۱۸+ در `ProductDetail` هم تا تأیید رندر نمی‌شود؛ `CategoryMenu` آیتم «بخش ویژه ۱۸+» را جدا و متمایز نشان می‌دهد، `robots.txt` (`Disallow: /adult`) و `noindex` صفحه اضافه شد و `/products?adult=1` به `/adult` ریدایرکت می‌شود؛ `ProductImportService` ستون «۱۸+» را هم می‌خواند؛ ۹ تست `AdultProductsTest` (۵۷۷ تست بک‌اند، ۲۹۱۸ assertion) + ۶ تست `adultGate` (۹۳ تست فرانت) و `tsc`/`oxlint` سبز؛ در بازبینی ظاهری نوار دسته‌بندی دسکتاپ **تک‌ردیفه** شد (حذف `flex-wrap`، فشرده‌سازی فاصله/اندازه تب‌ها، `truncate` روی نام دسته و `ms-auto shrink-0` روی گروه راهنما) و دکمهٔ «بخش ویژه ۱۸+» کلاس `adult-nav-button` (گرادیان متحرک + درخشش در `frontend/src/styles/storefront-extras.css`، با احترام به `prefers-reduced-motion`) گرفت |
| 1.51 | 2026-11-24 | **داشبورد تحلیل کمپین‌ها (تسک ۵ نقشهٔ راه):** مجوز جدید `analytics.view` (مدیر ارشد + مدیر سفارش‌ها) در `AdminRole` و `adminPermissions.ts`؛ `AdminAnalyticsController@traffic` روی `GET /admin/analytics/traffic?days=30` فقط از ستون‌های انتساب سفارش (`utm_*` و `referrer`) می‌خواند — خلاصه (درآمد/سفارش/میانگین/سهم UTM/سهم ترافیک شناسایی‌شده/مستقیم) + پنج گروه‌بندی (منبع، نوع، کمپین، محتوا، دامنهٔ referrer) با `orders_count`، `revenue`، `average_order_total` و `revenue_share`؛ مقادیر خالی/NULL در ردیف `(direct)` ادغام و دامنه‌ها بدون `www` یکسان‌سازی می‌شوند؛ سفارش لغوشده و خارج از بازه حذف است (همان تعریف گزارش فروش) و بدون وابستگی به GA4/جدول رویداد؛ فرانت `pages/AdminAnalytics.tsx` + `services/analytics.ts` با مسیر `/admin/analytics`، آیتم منو «تحلیل کمپین‌ها» در گروه «گزارشات» و کارت‌های خلاصه/جدول‌های سهم؛ ۹ تست `AdminAnalyticsTest` + به‌روزرسانی `AdminPermissionTest` |
| 1.50 | 2026-11-24 | **فید Google Merchant + راهنمای UTM:** مسیر عمومی `GET /feed/google-merchant.xml` (در `routes/web.php`، بیرون از `/api/v1`) با `App\Http\Controllers\Api\MerchantFeedController` — RSS 2.0 با `xmlns:g` و `Content-Type: application/xml`؛ برای هر محصول فعال: `g:id`, `g:title` (سقف ۱۵۰)، `g:description` (متن ساده، سقف ۵۰۰۰، اول `description` بعد `short_description` بعد نام)، `g:link` = `${FRONTEND_URL}/product/{slug}`، `g:image_link` + حداکثر ۱۰ `g:additional_image_link` (مسیر دیسک public → `url('storage/...')`، مسیر `/...` فرانت → دامنهٔ SPA، فیلد خالی ساخته نمی‌شود)، `g:price`/`g:sale_price` به **ریال** (تومان×۱۰)، `g:availability` (`in_stock`/`out_of_stock`)، `g:brand` (بی‌برند = نام فروشگاه)، `g:mpn` از `sku` + `g:identifier_exists=no` (GTIN نداریم)، `g:condition=new`، `g:product_type` = نام دسته و `g:shipping` (کشور IR، همان قاعدهٔ `OrderController@resolveShippingCost`: فعال + آستانه>0 + قیمت≥آستانه → 0)؛ کش ۳۰ دقیقه‌ای `storefront:feed:google-merchant` که `StorefrontCache::flushCatalog/flushSettings` پاک می‌کند (Observer هم خودکار) — ۴ تست `MerchantFeedTest` و راهنمای قرارداد UTM کمپین در `SEO_ANALYTICS_PLAN.md` |
| 1.49 | 2026-11-24 | **اعلام فعال‌بودن پرداخت آنلاین به چک‌اوت:** `GET /store-settings` فیلد جدید `payment_online_enabled` را از `config('payment.mode') !== 'disabled'` برمی‌گرداند (در production بدون درگاه واقعی `false`)؛ `services/storeSettings.ts` آن را نرمال می‌کند (فقط `false` صریح = خاموش تا کش قدیمی رفتار قبلی را داشته باشد) و `Checkout` گزینهٔ «پرداخت آنلاین» را غیرفعال، «پرداخت در محل» را پیش‌فرض و علت را نشان می‌دهد — پیش‌تر مشتری لاگین‌کرده پیش‌فرض «آنلاین» را می‌دید، سفارش `pending/unpaid` ثبت می‌شد و در صفحهٔ پرداخت `403` می‌گرفت. اگر هم‌زمان سقف `COD_MAX_TOTAL` رد شود و آنلاین هم بسته باشد، دکمهٔ ثبت غیرفعال و پیام «تماس با پشتیبانی» نمایش داده می‌شود (گارد در `handleSubmit` هم هست)؛ تست `AdminStoreSettingTest::test_public_store_settings_report_online_payment_availability` |
| 1.48 | 2026-11-23 | **رویدادهای فروش GA4 + انتساب سفارش (UTM):** شش ستون اختیاری `utm_source/utm_medium/utm_campaign/utm_content/utm_term/referrer` روی `orders` (مایگریشن `2026_12_05`)؛ `OrderController@store` payload اختیاری `utm` را اعتبارسنجی و با `sanitizeAttribution` پاک‌سازی می‌کند (حذف تگ/کنترل‌کاراکتر، برش ۱۸۰/۵۰۰، خالی→NULL) — `purchase` با `transaction_id` = شمارهٔ سفارش و `currency` = `IRR` (تبدیل تومان→ریال فقط در `utils/analytics.ts`) می‌دهد: `view_item`+`view_item_list` (فهرست محصولات)، `add_to_cart`/`remove_from_cart` (سبد)، `begin_checkout`/`add_shipping_info`/`add_payment_info` (تسویه)، `purchase` (COD در لحظهٔ ثبت، آنلاین پس از پرداخت) و `refund` (لغو مشتری/مهمان)؛ `utils/attribution.ts` انتساب اول-تماس نشست را در `sessionStorage` (کلید `behrang-shop-attribution`) نگه می‌دارد و `AnalyticsTracker` با هر تغییر مسیر آن را تازه می‌کند؛ ۴ تست `OrderAttributionTest` (۵۵۴ تست بک‌اند، ۲۷۵۲ assertion) |
| 1.47 | 2026-11-23 | **هشدار موجودی کم + شمارش انبار:** ستون `low_stock_threshold` روی `products`/`product_variants` (NULL = پیش‌فرض) با مایگریشن `2026_12_04`، `config/inventory.php` (`INVENTORY_LOW_STOCK_THRESHOLD` پیش‌فرض ۵، `INVENTORY_LOW_STOCK_NOTIFY_COOLDOWN_HOURS` پیش‌فرض ۲۴) و `App\Services\Inventory\LowStockService` (شمارش فعال‌ها، اعلان با بازهٔ خنک‌شدن)؛ مسیرهای `GET /admin/inventory`، `GET /admin/inventory/summary`، `PATCH /admin/inventory/{kind}/{id}/threshold`، `POST /admin/inventory/stocktake` و `POST /admin/inventory/notify` زیر مجوز `products.manage`؛ نوع `stocktake` در `StockMovement` (اصلاح موجودی با شمارش، بدون دست‌زدن به `OrderStockService`)، نوع `low_stock` در `AdminNotification`، کامند `inventory:notify-low-stock` (روزانه ۰۸:۳۰) و کارت/میان‌بر «موجودی و انبار» در داشبورد؛ صفحهٔ `pages/AdminInventory.tsx` + `services/inventory.ts` با دو حالت «رو به اتمام/همهٔ کالاها»، ویرایش آستانه، فرم شمارش و دکمهٔ اعلان؛ ۱۱ تست `AdminInventoryTest` (۵۵۰ تست بک‌اند، ۲۷۳۰ assertion) و `tsc`/`oxlint`/`build` سبز |
| 1.46 | 2026-11-23 | **صفحهٔ «سلامت سئو» + مدیر ریدایرکت ۳۰۱:** مایگریشن/مدل `redirects` (`from_path` یکتا، `to_path`، `is_active`، `hits`) با نرمال‌سازی مسیر (`Redirect::normalizePath`)، `AdminSeoController` (ممیزی متای محصول/دسته/برند/صفحه برای خالی، بلندتر از ۶۰/۱۶۰ و تکراری + CRUD ریدایرکت + شمارش آدرس‌های sitemap) زیر مجوز جدید `seo.manage` (مدیر ارشد و مدیر محصولات)؛ `SeoController` عمومی `GET /seo/redirects` (کش ۱۰ دقیقه، پاک‌سازی در هر تغییر) و `POST /seo/redirects/hit`؛ فرانت `pages/AdminSeo.tsx` (کارت‌های خلاصه، فیلتر نوع، پیش‌نمایش نتیجهٔ گوگل، جدول صفحه‌بندی‌شده؛ تب ریدایرکت با فرم/جست‌وجو/فعال‌سازی/حذف و `ConfirmDialog`)، `components/RedirectGate.tsx` + `services/redirects.ts` برای ۳۰۱ داخل SPA، و `scripts/generate-sitemap.mjs` حالا `dist/_redirects` و `dist/redirects.conf` را از همان API می‌نویسد؛ ۱۰ تست `AdminSeoTest` (ممیزی، اعتبارسنجی، کش، hit، مجوزها) — `tsc` و `oxlint` (۰ خطا) سبز، تست فرانت به بلاکر Vitest (بند ۱۷ `Start.txt`) خورد |
| 1.41 | 2026-11-23 | **Back به صفحهٔ اصلی (و هر صفحهٔ داده‌محور) از بالا باز می‌شد:** صفحهٔ `/` همهٔ محتوایش را در `useState` نگه می‌دارد و با افکت‌های async پر می‌کند؛ پس در اولین رندر بعد از Back ارتفاع سند کوتاه است و موقعیت ذخیره‌شده **قابل‌دسترس نیست**. حلقهٔ بازگردانی همان عدد قلنج‌شده (نزدیک صفر) را اعمال می‌کرد و چون چیدمان چند فریم ثابت می‌ماند، «آرام‌شده» حساب می‌شد و متوقف می‌شد؛ بعد محتوا می‌رسید و صفحه تا نزدیک بالا می‌ماند. اکنون `positions` عدد نیست، `{ y, height }` است: ارتفاع سند در لحظهٔ ذخیره هم نگه داشته می‌شود و بازگردانی تا وقتی هدف در ارتفاع فعلی **قابل‌دسترس** نشده هیچ نوشتنی نمی‌کند (سبک `deny`)، فقط صبر می‌کند؛ «آرام شدن» هم فریم‌شمار نیست، زمان‌محور است (`SETTLE_MS = 300`، و برای صفحه‌ای که ارتفاعش تا `CONTENT_WAIT_MS = 2000` برنگشت، پایان با مهلت) و `HEIGHT_READY_RATIO = 0.96` برای تشخیص برگشتن محتوا. هم‌چنین `overflow-anchor` دیگر خاموش نمی‌شود: با نوشتنِ یک‌باره، anchor مرورگر کمک می‌کند محتوا هنگام رسیدن بخش‌های بالایی نپرد (خاموش‌کردنش در نسخهٔ ۱.۴۰ باعث می‌شد بخش دیرهنگامِ بالای صفحه، هدف را جابه‌جا کند)؛ `maxScroll`/`documentHeight` به سطح ماژول رفتند و `maxScroll` در محیط بدون چیدمان (jsdom) بی‌نهایت است تا تست معنا داشته باشد — `tsc`/`oxlint` (۰ خطا) و `build` سبز |
| 1.21 | 2026-11-19 | **شکستن فایل‌های بزرگ (بدهی ۱ — مرحلهٔ دوم):** `pages/AdminDashboard.tsx` (۲٬۵۸۵ خط) به پوستهٔ ۱٬۱۲۷ خطی (دریافت داده، آمار، `renderBlock`) + `components/admin/dashboard/` شکسته شد: `dashboardShared.ts` (۲۲۰: انواع `DashboardData`/`SalesTrend*`/`SalesChannelItem`، قالب‌بندهای فارسی عدد/قیمت/تاریخ، `quickLinks`، `channelPresentation`)، `dashboardStyles.ts` (۳۱۷: استایل تزریقی)، `SalesTrendChart.tsx` (۵۰۸: نمودار SVG تعاملی + `buildSmoothPath`)، `SalesChannelsChart.tsx` (۲۳۰: دونات/فهرست کانال‌ها)، `useDashboardLayout.ts` (۳۰۳: چیدمان شخصی هر مدیر، پنهان/ترتیب/کشیدن، میان‌برهای منو)؛ بدون تغییر رفتار (tsc/lint با ۰ خطا، ۶۴ تست، build سبز) |
| 1.22 | 2026-11-19 | **موجودی هر رنگ + ارزش افزودهٔ کارت محصول:** ستون nullable `product_colors.stock` (مایگریشن `2026_11_19_120000`) با فیلد «موجودی این رنگ» در فرم محصول پنل (`colors.*.stock`، `NULL` = ثبت نشده) — فقط اطلاعاتی و بدون دخالت در موجودی سفارش؛ `utils/price.ts::calculateVatAmount` + نمایش «ارزش افزوده (٪): مبلغ» زیر قیمت `ProductCard` (grid/home) بر اساس `vat_enabled`/`vat_percent` فروشگاه و `is_taxable` کالا؛ ۲ تست بک‌اند (`ProductColorTest`) و ۴ تست فرانت (`price.test.ts`) — ۴۹۷ تست بک‌اند و ۶۸ تست فرانت سبز |
| 1.23 | 2026-11-19 | **جست‌وجوی سراسری پنل + فرم تمام‌عرض محصول:** دیالوگ جست‌وجوی `AdminLayout` بازنویسی شد — فهرست نتایج از `utils/adminSearchIndex.ts` (آیتم‌های منوی مجاز + زیرصفحهٔ «افزودن محصول»)، ناحیهٔ نتایج مستقل اسکرول‌شونده، نمایش «والد/گروه» و برچسب «زیرمنو» برای هر نتیجه، جست‌وجو با نرمال‌سازی فارسی (ي/ك، نیم‌فاصله، کشیده، ارقام) و پیمایش با ↑↓/Enter/Esc؛ عنوان گروه‌ها به `ADMIN_SIDEBAR_GROUP_LABELS` در `adminSidebarLayout.ts` منتقل شد. فرم محصول (`AdminProductForm`) تمام‌عرض شد، نوار دکمهٔ چسبان گرفت و «ذخیره تغییرات و ادامه» پس از ذخیره در همان صفحه می‌ماند (پیام موفقیت + لینک فهرست)؛ «ذخیره و بازگشت به فهرست» جدا شد و «ثبت محصول و ادامه» محصول تازه را در صفحهٔ ویرایش باز می‌کند — ۹ تست فرانت `adminSearchIndex.test.ts` (۷۷ تست فرانت سبز) |
| 1.24 | 2026-11-19 | **رفع خطای تکراری‌بودن رنگ (`SQLSTATE[23000] ... Duplicate entry`) در «ذخیره و ادامه»:** `AdminProductController::syncColors` ردیف بدون شناسه را با رنگ هم‌نام موجود به‌روزرسانی می‌کند (کلید `colorNameKey`: ی/ي، ک/ك، نیم‌فاصله، کشیده، اعراب)، شناسهٔ رنگ محصول دیگر را با `422` رد می‌کند و خطای یکتایی را به پیام اعتبارسنجی تبدیل می‌کند؛ `AdminProductForm::syncSavedRowIds` پس از هر ذخیرهٔ بدون خروج شناسهٔ رنگ/تنوع‌های تازه را از پاسخ سرور برمی‌گرداند — ۳ تست بک‌اند جدید در `ProductColorTest` (۵۰۰ تست بک‌اند، ۷۷ تست فرانت سبز) |
| 1.25 | 2026-11-20 | **حذف محصول از فهرست + مدیریت محصولات داخل دسته‌بندی:** دکمهٔ «حذف» (با تأیید و نمایش پیام `409` سفارش‌دار) در `AdminProducts`؛ شمارندهٔ «محصولات» هر دسته در `/admin/categories` پنل `components/admin/categories/CategoryProductsPanel` را باز می‌کند: فهرست/جست‌وجوی محصولات دسته (+`include_children=1` برای زیردسته‌ها)، دیالوگ «افزودن محصول» با انتخاب چندتایی از سایر دسته‌ها، «انتقال به دستهٔ...»، «حذف محصول» و «+ محصول جدید» با پیش‌انتخاب دسته در فرم (`?category_id=`). API جدید `POST /admin/products/assign-category` (حداکثر ۲۰۰ شناسه، به‌روزرسانی مدل‌محور برای اجرای `StorefrontCacheObserver`) و پارامتر `include_children` در `GET /admin/products`؛ ۴ تست بک‌اند جدید در `AdminCategoryProductsTest` (۵۰۴ تست بک‌اند، ۷۷ تست فرانت سبز) |
| 1.26 | 2026-11-20 | **ماتریس موجودی سایز×رنگ + ارزش افزودهٔ صفحهٔ محصول:** جدول `product_variant_colors` (مایگریشن `2026_11_27_000000`، مدل `ProductVariantColor`، رابطهٔ `variantColors` روی محصول/تنوع/رنگ)؛ فرم محصول پنل ماتریس را به‌صورت `variant_colors: [{variant_index, color_index, stock}]` می‌فرستد و `AdminProductController::syncVariantColors` ایندکس‌ها را به شناسهٔ واقعی تنوع/رنگ نگاشت می‌کند (پاسخ ادمین/عمومی هم `variant_colors` دارد)؛ جدول «موجودی هر رنگ در هر سایز» در `AdminProductForm` (کلید ایندکس‌محور با اصلاح جابه‌جایی هنگام حذف رنگ)؛ `ProductDetail` موجودی رنگ انتخابی در سایز انتخابی را نشان می‌دهد و برای ترکیب با عدد صفر، «افزودن به سبد خرید» را غیرفعال می‌کند + خط «ارزش افزوده (٪): مبلغ» برای کالای `is_taxable`؛ موجودی رسمی سفارش دست‌نخورده ماند — ۳ تست بک‌اند جدید در `ProductColorTest` (۵۰۷ تست بک‌اند سبز)؛ `tsc`/`oxlint`/`build` فرانت سبز. **تست‌های فرانت اجرا نشدند:** محیط نصب فعلی با خطای `Vitest failed to find the current suite` (Vitest ۵.۱.۰ + Vite ۸.۳.۰) حتی برای فایل دست‌نخوردهٔ `src/utils/price.test.ts` هم سقوط می‌کند؛ رفع آن نیازمند هم‌ترازکردن نسخهٔ Vitest/Vite در تسکی جداست |
| 1.27 | 2026-11-20 | **کاروسل «محصولات ویژهٔ» صفحهٔ اصلی + کارت فشردهٔ ریل:** بخش ویژه از شبکهٔ چهارستونه (۱۲ محصول در سه ردیف) به ریل افقی یک‌ردیفه با `snap-x`، اسکرول نرم و دکمه‌های قبلی/بعدی تبدیل شد (`FeaturedProductsRail` در `pages/Home.tsx`؛ نمایش/پنهان‌شدن دکمه‌ها با اندازه‌گیری `scrollWidth`/`scrollLeft` و `ResizeObserver`)؛ نمای سوم `rail` در `ProductCard` (تصویر مربعی، بدون چیپ سایز، بدون خط ارزش افزوده، بدون ارتفاع رزروشده، دکمهٔ هم‌تراز با `mt-auto`) و دو پراپ `showVat`/`compact` در `HomePrice`؛ «جدیدترین محصولات» بدون تغییر ماند — `npx tsc --noEmit`، `npm run lint` (۰ خطا) و `npm run build` سبز |
| 1.28 | 2026-11-20 | **اصلاح کاروسل و یک‌شکل‌شدن کارت‌های صفحهٔ اصلی:** ریل ویژه از `flex` به گرید تک‌ردیفهٔ `grid-flow-col` با `auto-cols` (۷۰٪ موبایل، ۴۴٪ تبلت، ۴ کارت دسکتاپ) رفت تا ارتفاع همهٔ کارت‌ها یکسان بماند و عرض کارت از کانتینر بیاید؛ منطق دکمه‌ها از `scrollLeft` (که در RTL بین مرورگرها علامتش فرق می‌کند و باعث یک‌طرفه‌شدن فلش‌ها و کارنکردن کلیک می‌شد) به محاسبهٔ `getBoundingClientRect` روی اولین/آخرین کارت و جابه‌جایی با `scrollIntoView` (جهت‌آگاه) تغییر کرد؛ فلش‌ها دوطرفه و در موبایل هم دیده می‌شوند (کوچک‌تر، `bg-white/95`)؛ شبکهٔ «جدیدترین محصولات» در موبایل دوستونه با فاصلهٔ کمتر شد و کارت `home` در موبایل فشرده‌تر رندر می‌شود (تایپوگرافی/پدینگ واکنش‌گرا) — `npx tsc --noEmit`، `npm run lint` (۰ خطا) و `npm run build` سبز |
| 1.29 | 2026-11-21 | **رفع باگ‌های مدیریت محتوا (بنر/اسلاید):** تعویض تب بنرها دیگر «محل نمایش» بنر در حال ویرایش را بی‌صدا عوض نمی‌کند (تنظیم موقعیت فقط در حالت افزودن انجام می‌شود) و موقعیت فعلی بنر به گزینه‌های انتخاب اضافه می‌شود؛ دکمهٔ «ویرایش محتوا» در تب اسلایدر شناسهٔ همان اسلاید را می‌فرستد (`onManageBanners(bannerId)` + `?tab=banners&edit=<id>`) و `AdminBanners` با پراپ‌های `initialEditId`/`onEditRequestHandled` فرم ویرایش را باز و پارامتر آدرس را پاک می‌کند؛ وضعیت ذخیرهٔ تنظیمات هر بخش مستقل شد (`BannerSectionPosition \| null`) تا ذخیرهٔ هم‌زمان دو کارت، دومی را نادیده نگیرد؛ هشدار «بنر فعال بیشتر از جایگاه» در `AdminBannerSectionCard` (`capacity`/`visibleCount`)؛ `GET /admin/banners` مثل فروشگاه ترتیب می‌دهد (id صعودی در تساوی `sort_order`)، `store` بنر بدون ترتیب را انتهای همان بخش می‌گذارد و `reorder` بنرهای خارج از فهرست ارسالی را حفظ و پیوسته شماره‌گذاری می‌کند — ۳ تست بک‌اند جدید در `ContentManagementTest` (۵۱۰ تست/۲۵۵۷ assertion سبز)؛ `tsc`، `oxlint` (۰ خطا/۱۹۸ فایل) و `build` سبز |
| 1.30 | 2026-11-21 | **رسانهٔ امن پنل (بستهٔ ۲):** حذف/تعویض تصویر بنر حالا فایل را هم از دیسک پاک می‌کند (`App\Services\Media\MediaCleaner` با بررسی ارجاع در `banners.image`/`banners.mobile_image`؛ مسیرهای فرانت مثل `/images/…` و مسیرهای خارج از پوشهٔ `banners/` هرگز حذف نمی‌شوند)؛ endpoint جدید `POST /admin/banners/images/discard` آپلودهای ذخیره‌نشده را دور می‌ریزد (حداکثر ۱۰ مسیر، فقط فایل‌های بدون ارجاع) و `AdminBanners` با `pendingUploads` هنگام بستن/انصراف/تعویض تصویر آن را صدا می‌زند؛ کامند جدید `media:prune` (پیش‌فرض گزارش، `--apply` برای حذف، `--days=1` محافظت از فایل‌های تازه، `--dir=` محدودکردن پوشه) با نقشهٔ ارجاع در `config/media.php` (تطابق مسیر و نام فایل؛ اگر جدول/ستون نباشد آن پوشه دست‌نخورده می‌ماند) — ۱۲ تست بک‌اند (AdminBannerTest ۱۷ + MediaPruneTest ۶)، اجرای خشک روی دادهٔ محلی: ۴۲ فایل یتیم در `banners` و ۷ در `stories` (هنوز حذف نشده‌اند)؛ `tsc` و `oxlint` سبز |





---

> این سند جای «خواندن کد» را نمی‌گیرد؛ نقشهٔ راه است. برای جزئیات هر بخش،
> فایل‌های اشاره‌شده منبع حقیقت هستند.
