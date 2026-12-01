# نقشهٔ تغییر ظاهر سایت (APPEARANCE_MAP)

> برای مالک فروشگاه: «می‌خواهم فلان چیز ظاهری را عوض کنم — کدام فایل؟»
> همهٔ مسیرها نسبت به `frontend/` هستند و **شمارهٔ خط‌ها تقریبی‌اند**
> (با هر تغییر جابه‌جا می‌شوند)؛ برای پیدا کردن، همان عبارتی که در ستون
> «با جست‌وجوی» آمده را در VS Code سرچ کنید.

---

## ۰) چرخهٔ ۳۰ ثانیه‌ای کار

```powershell
cd frontend; npm run dev     # تغییر را زنده ببین (HMR، بدون رفرش دستی)
```

قبل از کامیت، چهار دستور (به همین ترتیب):

```powershell
cd frontend
npx tsc --noEmit     # گارد اصلی تایپ
npm run lint         # oxlint
npm run test         # vitest (الان ۱۱۳ تست)
npm run build        # بیلد واقعی + بررسی حجم چانک
```

بعد: `git add` → `git commit -m "style: ..."` → `git push origin main`
(اگر سرویس Railway به GitHub وصل باشد، خودش دیپلوی می‌کند).

### سه قانون طلایی

1. **هیچ‌وقت رنگ هگز داخل JSX ننویس** (`text-[#4f7754]` ❌). همیشه از توکن
   استفاده کن: `text-brand-600`، `bg-cream`، `border-line`…
2. **آبشار (cascade) عمدی است:** ترتیب ایمپورت فایل‌های CSS در
   `src/main.tsx:17-33` را عوض نکن؛ اگر قاعدهٔ جدید می‌نویسی، در همان فایلی
   بگذار که موضوعش هست (جدول بخش ۱۵).
3. بعد از هر تغییر، **موبایل ۳۷۵px + حالت تاریک** را هم ببین (بخش ۱۶).

---

## ۱) رنگ‌ها — فقط سه فایل (بقیهٔ پروژه فقط نام توکن را می‌شناسد)

| پالت | فایل | انتخاب‌گر | دامنه |
|---|---|---|---|
| روشن (پیش‌فرض) | `src/index.css` (بلوک `@theme`، خطوط ۳۰–۹۸) | `:root` | همه‌جا (فروشگاه + پنل) |
| تاریک | `src/styles/dark-mode.css:16` | `html[data-mode="dark"] .sf-theme` | فقط فروشگاه |
| اقیانوس (تم جایگزین) | `src/styles/theme-preview.css:20` | `html[data-theme="ocean"]` | فقط فروشگاه |

> یعنی تغییر یک رنگ برای «همه حالت‌ها» = سه فایل. اگر فقط سایت روشن را
> می‌خواهید، همان `index.css` کافی است.

### کدام توکن برای چه چیزی است؟ (روی هر رنگ کلیک کنید → «Find All References»)

| می‌خواهم عوض کنم | توکن(ها) | خط در `index.css` | نمونهٔ کلاس |
|---|---|---|---|
| سبز اصلی سایت (دکمه، لینک، آیکن) | `--color-brand-500/550/600/700` | ۳۹–۴۲ | `bg-brand-600` `text-brand-700` |
| سبز خیلی روشن (پس‌زمینهٔ چیپ/بج) | `--color-brand-50/75/100/200/250` | ۳۲–۳۶ | `bg-brand-100` |
| سبز خیلی تیره (تیتر/فوتر) | `--color-brand-800/900` | ۴۳–۴۴ | `text-brand-800` |
| پس‌زمینهٔ کلی صفحه و کارت‌ها | `--color-cream`, `--color-cream-deep`, `--color-surface`, `--color-surface-soft` | ۴۷–۵۱ | `bg-cream` `bg-surface` |
| خط‌ها و حاشیه‌ها | `--color-line`, `--color-line-soft`, `--color-line-strong` | ۵۲–۵۴ | `border-line` |
| متن اصلی / کم‌رنگ | `--color-ink`, `--color-ink-soft`, `--color-muted`, `--color-muted-soft` | ۵۷–۶۰ | `text-ink` `text-muted` |

---

## ۲) فونت و تایپوگرافی

| می‌خواهم عوض کنم | فایل | چه چیزی |
|---|---|---|
| خانوادهٔ فونت کل سایت | `src/index.css:3-8` (ایمپورت `@fontsource/vazirmatn`) + `src/styles/base.css:22-25` و `:72` (`font-family: Vazirmatn, …`) | هر دو جا با هم عوض شود |
| وزن‌های بارگذاری‌شده | `src/index.css:3-8` (۴۰۰ تا ۹۰۰) | کم‌کردن = باندل سبک‌تر |
| فونت بنرها | پنل → «محتوای سایت» (هوک `useBannerFonts`) | سمت سرور، در کد لازم نیست |
| اندازهٔ متن یک بخش | همان کامپوننت، کلاس‌های `text-xs/sm/base/lg` + `sm:text-*` | الگوی پروژه: موبایل کوچک، دسکتاپ بزرگ |

---

## ۳) شعاع گوشه‌ها و سایه‌ها

| موضوع | کجا |
|---|---|
| شعاع کارت‌های فروشگاه | `src/index.css:97` → `--radius-card: 1.5rem` (با `rounded-card`) |
| گوشهٔ معمول کارت‌ها/دکمه‌ها | کلاس‌های `rounded-xl` / `rounded-2xl` / `rounded-3xl` در همان کامپوننت |
| گوشهٔ بنرها و اسلایدر | پنل → محتوا (`banner_radius` در `store_settings`) |
| سایهٔ کارت‌ها | `shadow-sm` / `hover:shadow-lg` در همان کامپوننت (`ProductCard`، `HomeCard`) |

---

## ۴) فاصله‌ها و عرض صفحه

| می‌خواهم | کجا | عبارت جست‌وجو |
|---|---|---|
| عرض محتوای صفحه‌ها | `max-w-7xl` در هدر/فوتر/صفحه‌ها | `max-w-7xl` |
| فاصلهٔ عمودی بخش‌های صفحهٔ اصلی | `src/pages/Home.tsx` (بخش‌ها `py-12 sm:py-14`) | `py-12 sm:py-14` |
| فاصلهٔ بالای فوتر | `src/components/Footer.tsx:239` (`mt-10 sm:mt-16`) | `mt-10` |
| فاصلهٔ افقی موبایل | `px-3`/`px-4` در همان صفحه | `px-4 sm:px-6` |

---

## ۵) هدر (`src/components/Header.tsx`)

| می‌خواهم | خط تقریبی | چه چیزی |
|---|---|---|
| ارتفاع هدر کم/زیاد شود | ۴۵ | `px-3 py-2 sm:px-6 sm:py-4` → `py-1.5` / `py-3` |
| آیکن‌های موبایل (قلب/سبد/کاربر) | ۷۵، ۸۹، ۱۱۳ | `h-11 w-11 -my-2` + `text-blush-500` / `text-brand-600` / `text-ink-soft`. **۴۴px را کم نکن**؛ برای کوچک‌تر دیده‌شدن، رنگ/آیکن را عوض کن نه اندازه را |
| جای جست‌وجو | ۱۲۳ | `order-3 w-full sm:order-2 sm:max-w-xl` |
| ارتفاع کادر جست‌وجو | `src/components/HeaderSearch.tsx` → `py-2.5 sm:py-3` | `py-2.5` |
| منوی دسکتاپ و آیکن‌های سمت چپ | ۱۶۲، ۱۸۱ | `h-11 w-11` |
| دکمهٔ CTA هدر | پنل → «هدر و فوتر» (`header_cta_*`) | — |
| چسبان‌بودن هدر | `src/components/Layout.tsx` (پشتهٔ sticky + `--sticky-header-offset`) | `sticky` |

---

## ۶) فوتر (`src/components/Footer.tsx`)

| می‌خواهم | خط تقریبی | چه چیزی |
|---|---|---|
| فشردگی کلی فوتر | ۲۳۹–۲۴۲ | `mt-10 … sm:mt-16` و `px-4 py-7 sm:px-6 sm:py-12` |
| تعداد ستون‌ها | ۲۴۲ | `grid-cols-1 … sm:grid-cols-2 md:grid-cols-4` |
| فهرست «دسترسی سریع» | ۲۷۳ | `grid-cols-2 gap-x-4 gap-y-2.5 … sm:block sm:space-y-3.5` |
| شبکه‌های اجتماعی | ۳۹۸–۴۲۲ | `h-11 w-11` با `bg-plum-100` / `bg-info-100` / `bg-brand-100` |
| باکس «خریدی آسان…» | ۴۵۸ | `rounded-3xl border-line bg-surface` |
| نوار پایانی/کپی‌رایت | ۵۰۱ | `border-t border-brand-100 pt-4 sm:pt-6` |
| متن‌ها و لینک‌ها | پنل → «هدر و فوتر» | `footer_*` |

---

## ۷) کارت محصول — مهم‌ترین فایل: `src/components/ProductCard.tsx`

سه نمایش دارد: `grid` (صفحهٔ محصولات)، `home` (صفحهٔ اصلی)، `rail` (ریل افقی).

| می‌خواهم | خط تقریبی | چه چیزی |
|---|---|---|
| اندازهٔ دکمهٔ علاقه‌مندی/نمایش سریع | ۶۹۳ (grid)، ۷۷۰ (home)، ۹۱۵ (rail) | `h-8 w-8` (۳۲px). حلقهٔ لمسی با `after:-inset-1.5` تا ۴۴px باز می‌ماند — **دست نزن** |
| فاصلهٔ عمودی این دو دکمه | ۷۰۷ / ۷۸۲ / ۹۲۷ | `top-[54px]` / `top-[52px]` و `sm:top-14` |
| ⚠️ موقعیت این دکمه‌ها | `WishlistButton` پایه (~۲۵۵–۲۷۰) | هرگز `relative` به پایه اضافه نکن (ترتیب Tailwind ← باگ قبلی) |
| نسبت تصویر | ۵۹۲ (grid)، ۷۴۲ (home)، ۸۷۷ (rail) | `aspect-[4/5]` → مثلاً `aspect-square` |
| پدینگ داخل قاب تصویر | ۶۰۴ (grid) | `object-contain p-2 … sm:p-3` |
| چیپ سایزها | `SizeChips` (~۲۸۴–۳۱۰) | `h-5 min-w-6 … sm:h-6 sm:min-w-7` |
| ردیف موجودی | ۶۵۷ | `mt-1.5 … min-h-4` |
| دکمهٔ «مشاهده محصول» | ۶۷۲–۶۷۳ | `min-h-11 … bg-brand-100 hover:bg-brand-600` |
| برچسب تخفیف روی عکس | ۶۰۲ | `bg-discount … px-2 py-1` |
| قیمت | `GridPrice` (~۳۸۲–۴۴۴) | `text-lg … sm:text-2xl` |

---

## ۸) صفحهٔ محصول (`src/pages/ProductDetail.tsx`، ~۲۲۴۰ خط)

| می‌خواهم | عبارت جست‌وجو | نکته |
|---|---|---|
| دکمه‌های شناور روی گالری (اشتراک/علاقه‌مندی) | `h-10 w-10 … rounded-full` | ۴ دکمه، ~۱۳۰۷–۱۳۴۵ |
| اندازهٔ تصویر گالری | `aspect-` داخل بخش گالری | نسبت را با کارت هماهنگ نگه دار |
| دکمهٔ خرید/افزودن به سبد | `bg-brand-600` / `Button` | از کامپوننت `Button` استفاده می‌کند؛ رنگ را از توکن عوض کن |
| تب‌های توضیح/نظرات/سایزبندی | `role="tab"` | الگوی تب مثل `AdminContent.tsx:133` |
| راهنمای سایز | `src/components/SizeGuide.tsx` | جدول و رنگ‌ها همین‌جا |

---

## ۹) صفحهٔ محصولات و فیلترها

| می‌خواهم | فایل: خط | چه چیزی |
|---|---|---|
| تعداد ستون و فاصلهٔ شبکه | `src/pages/Products.tsx:1364` | `grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3` → مثلاً `xl:grid-cols-4` |
| اسکلتون بارگذاری | `src/pages/Products.tsx:1291-1309` | `aspect-square animate-pulse bg-brand-50` |
| پنل فیلترها | `src/components/ProductFilterPanel.tsx` | ارتفاع دکمه‌ها `h-8/h-9` — برای لمس ۴۴px نگه دار |
| مرتب‌سازی/چیدمان بالای لیست | `src/pages/Products.tsx` | `flex … justify-between` |

---

## ۱۰) سبد خرید و تسویه

| می‌خواهم | فایل | نکته |
|---|---|---|
| کارت خلاصهٔ سفارش (چسبان دسکتاپ) | `src/pages/Cart.tsx` (`lg:sticky`) و `src/pages/Checkout.tsx` (`lg:sticky`) | هر دو با `lg:` — موبایل چسبان نیست |
| دکمهٔ «ثبت سفارش» | کامپوننت `Button` (variant primary) | رنگ از `brand-600` |
| مراحل تسویه (stepper) | `src/pages/Checkout.tsx` | کلاس‌های `rounded-full bg-brand-*` |
| اعلان «به سبد اضافه شد» | `src/context/CartContext.tsx` + `components/LiveAnnouncer.tsx` | متن‌ها اینجا؛ رنگ در `Layout` |

---

## ۱۱) نوار پایین موبایل و دکمهٔ شناور

| می‌خواهم | کجا |
|---|---|
| ارتفاع نوار / قوس وسط / دکمهٔ شناور | `src/styles/storefront-extras.css` — متغیرهای `--mobile-nav-height`، `--mobile-nav-fab`، `--mobile-nav-fab-ring`، `--mobile-nav-notch`، `--mobile-nav-slot` |
| آیتم‌ها، آیکن، برچسب، نشان | پنل → «هدر و فوتر» → بخش «منوی پایین موبایل» (بدون کد) |
| فاصله از پایین صفحه (iPhone) | `storefront-extras.css` → `env(safe-area-inset-bottom)` (۳ نقطه ≈ ۲۸۷، ۷۱۱، ۷۱۹) — حذف نکن |
| جای خالی انتهای محتوا | `src/components/Layout.tsx` → `.mobile-nav-spacer` |

---

## ۱۲) پنل ادمین

| می‌خواهم | فایل |
|---|---|
| دکمه‌ها، کارت‌ها، فیلدها، جدول‌ها، بج‌ها | `src/styles/admin-components.css` (`.admin-btn` خط ۱۸۵، `.admin-card` ۶۸، `.admin-input` ۱۲۶، `.admin-page*` ۵–۳۷) |
| رنگ‌های پنل | همان توکن‌های `brand-*`/`ink`/`line` — پنل توکن جدا ندارد |
| عرض صفحه‌ها | `src/styles/admin-page-widths.css` |
| سایدبار و آیکن‌ها | `admin-sidebar.css` / `admin-sidebar-icons.css` / `admin-sidebar-custom.css` |
| چیدمان ریسپانسیو پنل | `admin-responsive.css` / `admin-responsive-wide.css` |
| نام و ترتیب آیتم‌های سایدبار | `src/utils/adminNavItems.ts` + `adminSidebarLayout.ts` (+ گارد در `App.tsx`) |

---

## ۱۳) حالت تاریک و تم رنگی

| موضوع | فایل / هوک |
|---|---|
| توکن‌های تاریک | `src/styles/dark-mode.css` (انتخاب‌گر `html[data-mode="dark"] .sf-theme`) |
| چه کسی `data-mode` را ست می‌کند | `src/utils/colorMode.ts:17` (`COLOR_MODE_ATTRIBUTE`) + دکمهٔ ابزار تم |
| چه کسی `data-theme` (sage/ocean) را ست می‌کند | `src/utils/theme.ts:14` (`StorefrontTheme`) — پیش‌نمایش با `?theme=ocean` |
| پوستهٔ فروشگاه (`.sf-theme`) کجاست | `src/components/Layout.tsx:115`, `QuickViewModal.tsx:219`, `StorefrontPopup.tsx:289`, `StoryViewer.tsx:204` |
| نکتهٔ مهم | پنل ادمین `.sf-theme` ندارد → دارک‌مود رویش اثر نمی‌گذارد؛ اگر رنگ روشن را عوض کنی، باید `dark-mode.css` را هم بازبینی کنی |

---

## ۱۴) متن‌های ثابت روی صفحه (نه از پنل)

| متن | فایل |
|---|---|
| تیتر/متن بخش‌های صفحهٔ اصلی | `src/pages/Home.tsx` |
| برچسب‌های کارت محصول («موجود در انبار»، «مشاهده محصول») | `src/components/ProductCard.tsx` |
| متن دکمه‌ها/پیام‌ها | همان صفحه در `src/pages/*` |
| متن‌های حقوقی (درباره ما، قوانین…) | پنل → «صفحات سایت» (`App\Support\LegalPages` در بک‌اند) |
| نام فروشگاه/شعار/تلفن/شبکه‌ها | پنل → «تنظیمات فروشگاه» |

---

## ۱۵) هفت چیزی که نباید بشکنی

1. **۴۴px ناحیهٔ لمس:** دکمه‌های آیکنی حداقل `h-11 w-11` (یا حلقهٔ `after:-inset-*`)
   باشند؛ کوچک‌کردن دیداری فقط با حلقهٔ نامرئی مجاز است.
2. **کنتراست ≥ ۴٫۵** برای هر متنی که رنگش را عوض می‌کنی (روی `cream` و
   `surface`). اگر رنگ روشن‌تر شد، همان متن را به سایهٔ تیره‌تر ببر
   (`brand-600` به‌جای `brand-400`).
3. **`safe-area-inset-bottom`** در نوار پایین موبایل و FAB.
4. **RTL:** برای فاصله‌های منطقی از `ps-*`/`pe-*`/`start-*`/`end-*` استفاده کن
   (به‌جای `pl-*`/`pr-*`).
5. **موقعیت دکمه‌های شناور:** فقط `absolute`؛ به پایهٔ کامپوننت `relative` اضافه
   نکن (ترتیب CSS تیلویند `relative` را برنده می‌کند — باگ واقعی قبلی).
6. **`sf-theme`** را از پوسته‌های سراسری (Layout/مودال/پاپ‌آپ/استوری) برندار،
   وگرنه دارک‌مود آن لایه از کار می‌افتد.
7. **حالت‌های تعاملی:** هر رنگ `hover:` داری، `focus-visible:` و
   `motion-reduce:` را هم چک کن (الگوی خود پروژه).

---

## ۱۶) چک‌لیست تأیید چشمی (قبل از کامیت)

| عرض | چه چیزی را ببین |
|---|---|
| ۳۷۵px | هدر (آیکن‌ها ۴۴px و بدون هم‌پوشانی)، کارت محصول (دکمه‌ها زیر هم)، فوتر، نوار پایین + FAB |
| ۷۶۸px | شبکهٔ دو ستونه، فیلترها، فوتر دو ستونه |
| ۱۲۸۰px | شبکهٔ سه/چهار ستونه، منوی دسکتاپ، سبد/تسویه چسبان |
| دارک‌مود | همان سه عرض + مودال/پاپ‌آپ |
| دسترسی | با `Tab` حرکت کن؛ حلقهٔ فوکوس دیده شود؛ `Esc` مودال را ببندد |

مسیرهای پیشنهادی: `/` · `/products` · یک `/product/...` · `/cart` ·
`/checkout` · `/wishlist` · `/admin` (پنل).

---

## ۱۷) کی این تغییر را به «کلید تنظیمات» تبدیل کنیم؟

اگر تغییری را **بیش از دو بار** خواستید (مثل فشردگی هدر، اندازهٔ دکمه‌های کارت،
رنگ برند)، بهتر است به‌جای کد، کلید تنظیمات شود تا خودتان از پنل عوض کنید:

1. کلید جدید در `backend/app/Models/StoreSetting.php` → `DEFAULTS` (مثل
   الگوی `banner_radius` یا `announcement_bar_bg_color`).
2. اعتبارسنجی در همان کنترلرِ موضوع (`AdminStoreSettingController` برای
   `/admin/settings` یا کنترلر اختصاصی).
3. تحویل به سایت: اگر کلید عمومی باشد، به پاسخ `GET /store-settings` اضافه
   شود (`backend/app/Http/Controllers/Api/StoreSettingController.php`) و در
   `frontend/src/services/storeSettings.ts` تایپ شود.
4. مصرف در فرانت با `useStoreSettings()` (کش مشترک، بدون درخواست اضافه).
5. مصرف در پنل: فیلد در `src/pages/AdminSettings.tsx` (یا صفحهٔ اختصاصی) +
   `invalidateStoreSettingsCache()` بعد از ذخیره.

> اگر تعداد این کلیدها زیاد شد، همان «پنل ظاهر و طراحی» که پیشنهاد دادم
> جایگزین ویرایش کد می‌شود؛ تا آن موقع همین نقشه کافی است.


| قرمز تخفیف، سبز موجودی، صرفه‌جویی | `--color-discount(-700)`, `--color-stock(-700)`, `--color-save` | ۶۳–۶۷ | `text-discount` |
| رز (علاقه‌مندی) | `--color-blush-50/100/200/400/500/600` | ۷۰–۷۵ | `text-blush-500` |
| بنفش (سبد/پشتیبانی) | `--color-plum-50…700` | ۷۸–۸۴ | `bg-plum-100` |
| آبی اطلاع‌رسانی | `--color-info`, `--color-info-100/200` | ۸۷–۸۹ | `text-info` |
| طلایی (هشدار ملایم/برچسب) | `--color-gold`, `--color-gold-50/100` | ۹۰–۹۴ | `text-gold` |

**قید کنتراست:** توکن‌هایی که به‌عنوان **متن** استفاده می‌شوند باید روی سطحی
که می‌نشینند ≥ ۴٫۵ باشند (`brand-600`، `muted`، `gold` و…). توکن‌های سطح
(`cream`, `line*`, `brand-50/100`) فقط پس‌زمینه‌اند. کامنت بالای `@theme`
(`index.css:22-27`) نسبت‌های سنجیده‌شده را دارد — اگر رنگی را عوض کردی، همان
کامنت را هم به‌روز کن.

### اگر رنگ را در یک نقطهٔ خاص می‌خواهی (نه کل سایت)
توکن اصلی را دست نزن؛ در همان کامپوننت یک `style` یا کلاس جدید بگذار، ولی
ترجیحاً **کلاس توکن موجود را عوض کن** (`bg-brand-100` → `bg-brand-50`).
تغییر مؤثرترین جای دکمه‌ها: `src/components/Button.tsx:39-58` (نگاشت
`variant` → کلاس‌ها).
