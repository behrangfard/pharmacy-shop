import type { WishlistProduct } from "../services/wishlist";

/**
 * متن نمایشی کارت محصول.
 *
 * مدیر در فرم محصول می‌تواند عنوان/زیرعنوان کوتاه‌تری برای کارت ثبت کند
 * (`products.card_title` و `card_subtitle`)؛ اگر خالی باشد، نام و توضیح
 * کوتاه خود محصول استفاده می‌شود تا رفتار قبلی سایت حفظ شود. نام واقعی
 * محصول در صفحهٔ محصول، سئو و نام اقلام سبد خرید دست‌نخورده می‌ماند.
 */
export function productCardTitle(product: WishlistProduct): string {
  const custom = product.card_title?.trim();

  return custom && custom.length > 0 ? custom : product.name;
}

/** زیرعنوان کارت؛ خالی یعنی کارت زیرعنوان ندارد. */
export function productCardSubtitle(product: WishlistProduct): string {
  const custom = product.card_subtitle?.trim();

  if (custom && custom.length > 0) {
    return custom;
  }

  return product.short_description?.trim() ?? "";
}
