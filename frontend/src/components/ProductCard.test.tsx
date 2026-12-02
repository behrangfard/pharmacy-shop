import { render, screen } from "@testing-library/react";
import { MemoryRouter } from "react-router-dom";
import { afterEach, describe, expect, it, vi } from "vitest";

import ProductCard from "./ProductCard";
import { DEFAULT_PRODUCT_CARD_SETTINGS } from "../services/storeSettings";
import type { WishlistProduct } from "../services/wishlist";

/**
 * دکمه‌های شناور کارت محصول (علاقه‌مندی و نمایش سریع).
 *
 * این تست یک باگ واقعی را قفل می‌کند: وقتی کلاس `relative` در پایهٔ دکمهٔ
 * علاقه‌مندی بود، ترتیب خروجی Tailwind (`absolute` پیش از `relative`) باعث
 * می‌شد `relative` غالب شود و دکمه از جای مطلقش بیرون بیفتد؛ نتیجه اینکه یک
 * دکمه پایین کارت و دیگری بالا می‌نشست. پس هر دو دکمهٔ شناور باید `absolute`
 * باشند و `relative` نداشته باشند.
 */

vi.mock("../context/WishlistContext", () => ({
  useWishlist: () => ({ isWishlisted: () => false, toggle: vi.fn() }),
}));

/** وضعیت مالیات در تست‌ها؛ فقط تست «ارزش افزوده» آن را روشن می‌کند. */
const storeVat = vi.hoisted(() => ({ enabled: false, percent: 0 }));

vi.mock("../hooks/useStoreSettings", async () => {
  // تنظیمات پیش‌فرض کارت محصول: همهٔ بلوک‌ها روشن‌اند (رفتار فعلی سایت).
  const { DEFAULT_PRODUCT_CARD_SETTINGS } = await import(
    "../services/storeSettings"
  );

  return {
    useStoreSettings: () => ({
      vat_enabled: storeVat.enabled,
      vat_percent: storeVat.percent,
      product_card: DEFAULT_PRODUCT_CARD_SETTINGS,
    }),
  };
});

afterEach(() => {
  storeVat.enabled = false;
  storeVat.percent = 0;
});

vi.mock("./QuickViewModal", () => ({
  default: () => null,
}));

const product: WishlistProduct = {
  id: 1,
  name: "کرم مرطوب‌کننده",
  slug: "cream",
  price: 120000,
  compare_price: null,
  discount_percent: 10,
  short_description: "مناسب پوست خشک",
  stock: 4,
  thumbnail: null,
  is_taxable: true,
  images: [],
  variants: [{ id: 1, name: "متوسط", size: "M", stock: 2, is_active: true }],
};

function positionTokens(className: string): string[] {
  return className
    .split(/\s+/)
    .filter((token) =>
      /^(static|fixed|absolute|relative|sticky)$/.test(token),
    );
}

function renderCard() {
  return render(
    <MemoryRouter>
      <ProductCard product={product} />
    </MemoryRouter>,
  );
}

describe("ProductCard overlay buttons", () => {
  it("keeps both overlay buttons absolutely positioned", () => {
    renderCard();

    const wishlist = screen.getByRole("button", {
      name: "افزودن به علاقه‌مندی‌ها",
    });
    const quickView = screen.getByRole("button", {
      name: `نمایش سریع ${product.name}`,
    });

    // دقیقاً یک توکن موقعیت داشته باشند؛ وجود هر دو یعنی تضاد کلاس‌ها.
    expect(positionTokens(wishlist.className)).toEqual(["absolute"]);
    expect(positionTokens(quickView.className)).toEqual(["absolute"]);
  });

  it("stacks the two overlays in one column with the same left offset", () => {
    renderCard();

    const wishlist = screen.getByRole("button", {
      name: "افزودن به علاقه‌مندی‌ها",
    });
    const quickView = screen.getByRole("button", {
      name: `نمایش سریع ${product.name}`,
    });

    const leftOf = (className: string) =>
      className
        .split(/\s+/)
        .filter((token) => token.startsWith("left-"))
        .sort();

    expect(leftOf(wishlist.className)).toEqual(leftOf(quickView.className));
  });
});

/**
 * متن اختصاصی کارت (فاز ۲): عنوان/زیرعنوان ثبت‌شده در فرم محصول بر نام و
 * توضیح کوتاه اولویت دارد، ولی وقتی خالی است رفتار قبلی سایت برمی‌گردد.
 */
describe("ProductCard card text", () => {
  function renderWith(overrides: Partial<WishlistProduct>) {
    return render(
      <MemoryRouter>
        <ProductCard product={{ ...product, ...overrides }} />
      </MemoryRouter>,
    );
  }

  it("prefers the custom card title and subtitle", () => {
    renderWith({
      card_title: "کرم شب ضدچروک",
      card_subtitle: "مناسب پوست خشک و حساس",
    });

    expect(
      screen.getByRole("heading", { name: "کرم شب ضدچروک" }),
    ).toBeInTheDocument();

    // نام و توضیح اصلی نباید روی کارت ظاهر شوند (سئو/صفحهٔ محصول دست‌نخورده است).
    expect(screen.queryByText(product.name)).not.toBeInTheDocument();
    expect(
      screen.getByText("مناسب پوست خشک و حساس"),
    ).toBeInTheDocument();
    expect(screen.queryByText(product.short_description!)).not.toBeInTheDocument();
  });

  it("falls back to the product name and short description", () => {
    renderWith({ card_title: null, card_subtitle: null });

    expect(
      screen.getByRole("heading", { name: product.name }),
    ).toBeInTheDocument();
    expect(screen.getByText(product.short_description!)).toBeInTheDocument();
  });

  it("ignores whitespace-only card text", () => {
    renderWith({ card_title: "   ", card_subtitle: "  " });

    expect(
      screen.getByRole("heading", { name: product.name }),
    ).toBeInTheDocument();
    expect(screen.getByText(product.short_description!)).toBeInTheDocument();
  });
});

/**
 * تنظیمات جایگزین کارت: پیش‌نمایش زندهٔ پنل تنظیمات ذخیره‌نشده را با همین prop
 * می‌فرستد تا مدیر پیش از ذخیره نتیجه را ببیند؛ بدون آن، تنظیمات فروشگاه
 * (در این تست‌ها همه‌روشن) استفاده می‌شود.
 */
describe("ProductCard settings override", () => {
  it("renders with the given settings instead of the store settings", () => {
    render(
      <MemoryRouter>
        <ProductCard
          product={product}
          settingsOverride={{
            ...DEFAULT_PRODUCT_CARD_SETTINGS,
            grid: {
              ...DEFAULT_PRODUCT_CARD_SETTINGS.grid,
              category: false,
              description: false,
              sizes: false,
              price: false,
              stock: false,
              stock_count: false,
              discount_badge: false,
              wishlist: false,
              quick_view: false,
            },
          }}
        />
      </MemoryRouter>,
    );

    // همهٔ بلوک‌های گروه «صفحهٔ محصولات» خاموش شده‌اند.
    expect(
      screen.queryByText(product.short_description!),
    ).not.toBeInTheDocument();
    expect(
      screen.queryByRole("button", { name: "افزودن به علاقه‌مندی‌ها" }),
    ).not.toBeInTheDocument();
    expect(
      screen.queryByRole("button", { name: `نمایش سریع ${product.name}` }),
    ).not.toBeInTheDocument();

    // عنوان کارت همیشه نمایش داده می‌شود.
    expect(
      screen.getByRole("heading", { name: product.name }),
    ).toBeInTheDocument();
  });

  it("hides the savings and VAT lines when their switches are off", () => {
    storeVat.enabled = true;
    storeVat.percent = 10;

    render(
      <MemoryRouter>
        <ProductCard
          product={product}
          settingsOverride={{
            ...DEFAULT_PRODUCT_CARD_SETTINGS,
            grid: {
              ...DEFAULT_PRODUCT_CARD_SETTINGS.grid,
              savings: false,
              vat: false,
            },
          }}
        />
      </MemoryRouter>,
    );

    // قیمت و تخفیف سر جایشان‌اند؛ فقط این دو خط مستقل حذف شده‌اند.
    expect(screen.queryByText(/صرفه‌جویی/)).not.toBeInTheDocument();
    expect(screen.queryByText(/ارزش افزوده/)).not.toBeInTheDocument();
  });

  it("shows the savings and VAT lines when their switches are on", () => {
    storeVat.enabled = true;
    storeVat.percent = 10;

    render(
      <MemoryRouter>
        <ProductCard product={product} />
      </MemoryRouter>,
    );

    expect(screen.getByText(/صرفه‌جویی/)).toBeInTheDocument();
    expect(screen.getByText(/ارزش افزوده/)).toBeInTheDocument();
  });
});

