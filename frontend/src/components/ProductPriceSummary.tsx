import type { ProductCardDetailSettings } from "../services/storeSettings";

/**
 * ردیف قیمت صفحهٔ اختصاصی محصول (`/product/{slug}`).
 *
 * تنها نقطهٔ رندر این بلوک: هم صفحهٔ واقعی محصول (`pages/ProductDetail.tsx`) و
 * هم «پیش‌نمایش زندهٔ» پنل (`AdminProductCardSettingsPreview`) از همین کامپوننت
 * استفاده می‌کنند. قبلاً پیش‌نمایش یک کپی دستی از این مارک‌آپ بود و با تغییر
 * ظاهر صفحهٔ محصول، از سایت جدا می‌شد؛ اکنون امکان واگرایی وجود ندارد.
 *
 * هر سه بخش مستقل خاموش می‌شوند: قیمت، خط «… تومان صرفه‌جویی» و خط ارزش افزوده.
 * «صرفه‌جویی» و «ارزش افزوده» فقط وقتی معنا دارند که خودِ قیمت روشن باشد.
 */
export interface ProductPriceSummaryProps {
  finalPrice: number;
  originalPrice: number;
  discountPercent: number;
  discountAmount: number;
  hasDiscount: boolean;
  vatPercent: number;
  vatAmount: number;
  /** خط ارزش افزوده فقط وقتی مالیات فعال باشد و کالا مشمول باشد. */
  showVat: boolean;
  settings: ProductCardDetailSettings;
}

export default function ProductPriceSummary({
  finalPrice,
  originalPrice,
  discountPercent,
  discountAmount,
  hasDiscount,
  vatPercent,
  vatAmount,
  showVat,
  settings,
}: ProductPriceSummaryProps) {
  if (!settings.price) {
    return null;
  }

  return (
    <>
      <div className="mt-2 flex flex-wrap items-end gap-2" dir="ltr">
        <span className="text-2xl font-black leading-8 text-brand-600">
          {finalPrice.toLocaleString("fa-IR")}
          <span className="mr-1 text-xs font-bold text-muted">تومان</span>
        </span>

        {hasDiscount && (
          <>
            <span className="rounded-md bg-discount px-1.5 py-0.5 text-[11px] font-bold text-white">
              {discountPercent}%
            </span>

            <span className="text-sm text-muted-soft line-through">
              {originalPrice.toLocaleString("fa-IR")}
            </span>
          </>
        )}
      </div>

      {settings.savings && hasDiscount && (
        <p className="mt-1 text-[11px] font-bold text-stock">
          {discountAmount.toLocaleString("fa-IR")} تومان صرفه‌جویی
        </p>
      )}

      {/* ارزش افزودهٔ همین کالا؛ همان عددی که چک‌اوت محاسبه می‌کند */}
      {settings.vat && showVat && (
        <p className="mt-1 text-[11px] font-medium text-muted-soft">
          ارزش افزوده ({vatPercent.toLocaleString("fa-IR")}٪):{" "}
          {vatAmount.toLocaleString("fa-IR")} تومان
        </p>
      )}
    </>
  );
}
