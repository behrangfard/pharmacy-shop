import { describe, expect, it } from "vitest";

import {
  DEFAULT_PRODUCT_CARD_SETTINGS,
  PRODUCT_CARD_LABEL_MAX,
  normalizeCategoryCardImages,
  normalizeProductCardSettings,
} from "./storeSettings";

/**
 * تنظیمات «کارت محصول»: نرمال‌سازی پاسخ `GET /store-settings`.
 *
 * این تست‌ها قرارداد کارت محصول را قفل می‌کنند: مقدار ناقص/خراب باید به
 * پیش‌فرض‌ها برگردد تا سایت همیشه قابل رندر بماند (حتی با کش localStorage
 * قدیمی) و برچسب دکمه خالی به «مشاهده محصول» برگردد.
 */
describe("normalizeProductCardSettings", () => {
  it("keeps server values and passes through the whole shape", () => {
    const result = normalizeProductCardSettings({
      grid: { price: false, cta_label: "خرید کنید" },
      quick_view: { brand: false },
    });

    expect(result.grid.price).toBe(false);
    expect(result.grid.cta_label).toBe("خرید کنید");
    expect(result.quick_view.brand).toBe(false);
    // سوییچ‌های بدون مقدار به پیش‌فرض (روشن) برمی‌گردند.
    expect(result.grid.category).toBe(true);
    expect(result.rail.stock).toBe(true);
  });

  it("falls back to defaults for missing, non-object or malformed payloads", () => {
    expect(normalizeProductCardSettings(null)).toEqual(
      DEFAULT_PRODUCT_CARD_SETTINGS,
    );
    expect(normalizeProductCardSettings("nope")).toEqual(
      DEFAULT_PRODUCT_CARD_SETTINGS,
    );
    expect(
      normalizeProductCardSettings({ grid: "nope", rail: 42 }),
    ).toEqual(DEFAULT_PRODUCT_CARD_SETTINGS);
  });

  it("keeps the rail VAT line off, matching today's storefront", () => {
    const result = normalizeProductCardSettings(null);

    // قیمت، صرفه‌جویی و ارزش افزوده برای هر کارت مستقل‌اند.
    expect(result.grid.vat).toBe(true);
    expect(result.rail.vat).toBe(false);
    expect(result.rail.savings).toBe(true);
    // گروه «صفحهٔ محصول» با پیش‌فرض روشن اضافه شده است.
    expect(result.detail).toEqual({ price: true, savings: true, vat: true });
  });

  it("coerces numeric flags and trims the cta label", () => {
    const result = normalizeProductCardSettings({
      grid: { price: 1, wishlist: 0, cta_label: "  بخر  " },
    });

    expect(result.grid.price).toBe(true);
    expect(result.grid.wishlist).toBe(false);
    expect(result.grid.cta_label).toBe("بخر");
  });

  it("falls back to the default label for empty or oversized labels", () => {
    const empty = normalizeProductCardSettings({
      grid: { cta_label: "   " },
      home: { cta_label: "" },
    });

    expect(empty.grid.cta_label).toBe(
      DEFAULT_PRODUCT_CARD_SETTINGS.grid.cta_label,
    );
    expect(empty.home.cta_label).toBe(
      DEFAULT_PRODUCT_CARD_SETTINGS.home.cta_label,
    );

    const result = normalizeProductCardSettings({
      grid: { cta_label: "د".repeat(PRODUCT_CARD_LABEL_MAX + 5) },
    });

    expect(result.grid.cta_label).toHaveLength(PRODUCT_CARD_LABEL_MAX);
  });
});

/**
 * نقشهٔ تصویر کارت‌های «دسته‌بندی محصولات» صفحهٔ اول.
 *
 * دو کلید جدا داریم (`home_category_cards` برای کارت مربع دسکتاپ و
 * `home_category_cards_mobile` برای کارت عریض موبایل) و هر دو با همین تابع
 * نرمال می‌شوند؛ مقدار خراب یا کش رشته‌ای قدیمی نباید سایت را بشکند.
 */
describe("normalizeCategoryCardImages", () => {
  it("keeps the slug → path map sent by the server", () => {
    expect(
      normalizeCategoryCardImages({
        bra: "category-cards/a.webp",
        panties: "",
      }),
    ).toEqual({ bra: "category-cards/a.webp" });
  });

  it("parses the legacy raw JSON string from the localStorage cache", () => {
    expect(
      normalizeCategoryCardImages('{"bra":"category-cards/a.webp"}'),
    ).toEqual({ bra: "category-cards/a.webp" });
  });

  it("drops missing, malformed, empty and non-string values", () => {
    expect(normalizeCategoryCardImages(null)).toEqual({});
    expect(normalizeCategoryCardImages("not-json")).toEqual({});
    expect(normalizeCategoryCardImages({ bra: 42, panties: "   " })).toEqual({});
  });

  it("trims whitespace around paths", () => {
    expect(
      normalizeCategoryCardImages({ bra: "  category-cards/a.webp  " }),
    ).toEqual({ bra: "category-cards/a.webp" });
  });
});
