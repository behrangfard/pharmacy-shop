import { fireEvent, render, screen, waitFor } from "@testing-library/react";
import type { AxiosResponse } from "axios";
import { beforeEach, describe, expect, it, vi } from "vitest";

import AdminProductCardSettings from "./AdminProductCardSettings";
import { adminApi, api } from "../../../services/api";
import { DEFAULT_PRODUCT_CARD_SETTINGS } from "../../../services/storeSettings";
import type { WishlistProduct } from "../../../services/wishlist";

/**
 * بخش «کارت محصول» در پنل (فاز ۳: UX + پیش‌نمایش زنده).
 *
 * تست‌ها رفتاری را قفل می‌کنند که مدیر مستقیماً می‌بیند:
 * ۱) سوییچی که بدون سوییچ والد اثری ندارد غیرفعال و توضیح‌دار است.
 * ۲) تا تغییری ذخیره نشده، دکمهٔ ذخیره غیرفعال است (جلوگیری از ذخیرهٔ بیهوده).
 * ۳) ذخیره، payload همان گروه‌ها را به `PUT /admin/settings/product-card` می‌فرستد.
 * ۴) پیش‌نمایش زنده، تنظیمات ذخیره‌نشده را همان لحظه نشان می‌دهد.
 */
vi.mock("../../../services/api", () => ({
  api: { get: vi.fn() },
  adminApi: { get: vi.fn(), put: vi.fn() },
}));

/**
 * کارت واقعی فروشگاه به contextهای سبد/علاقه‌مندی و Router وابسته است؛ اینجا
 * فقط سیم‌کشی «تنظیمات فرم → کارت پیش‌نمایش» مهم است، پس نمایشِ سبک جایگزین
 * می‌شود. رفتار واقعی کارت با `settingsOverride` در `ProductCard.test.tsx`
 * تست می‌شود.
 */
vi.mock("../../ProductCard", () => ({
  default: ({
    variant,
    product,
    settingsOverride,
  }: {
    variant: string;
    product: WishlistProduct;
    settingsOverride?: { grid: { description: boolean } };
  }) => (
    <div data-testid="preview-card">
      {variant} / {product.name} /{" "}
      {settingsOverride?.grid.description
        ? "توضیح کوتاه روشن"
        : "توضیح کوتاه خاموش"}
    </div>
  ),
}));

vi.mock("../../../services/storeSettings", async (importOriginal) => {
  const actual =
    await importOriginal<typeof import("../../../services/storeSettings")>();

  return {
    ...actual,
    // بدون شبکه: این تست روی رفتار فرم تمرکز دارد، نه کش تنظیمات فروشگاه.
    fetchStoreSettings: vi.fn().mockResolvedValue(null),
    invalidateStoreSettingsCache: vi.fn(),
  };
});

const mockedGet = vi.mocked(adminApi.get);
const mockedPut = vi.mocked(adminApi.put);
const mockedProductsGet = vi.mocked(api.get);

const loadedSettings = {
  ...DEFAULT_PRODUCT_CARD_SETTINGS,
  grid: { ...DEFAULT_PRODUCT_CARD_SETTINGS.grid, stock: false },
};

function renderPanel() {
  return render(<AdminProductCardSettings />);
}

describe("AdminProductCardSettings", () => {
  beforeEach(() => {
    vi.clearAllMocks();

    mockedGet.mockResolvedValue({
      data: { data: loadedSettings },
    } as unknown as AxiosResponse);

    mockedPut.mockResolvedValue({
      data: { data: loadedSettings, message: "ذخیره شد." },
    } as unknown as AxiosResponse);

    // پیش‌نمایش، محصول نمونه را از API عمومی می‌گیرد (بدون شبکه در تست).
    mockedProductsGet.mockResolvedValue({
      data: {
        data: {
          data: [
            {
              id: 7,
              name: "پیراهن ابریشمی لینا",
              slug: "lina-satin-nightgown",
              price: 890000,
              compare_price: 1010000,
              discount_percent: 12,
              stock: 5,
            },
          ],
        },
      },
    } as unknown as AxiosResponse);
  });

  it("disables a toggle whose parent switch is off and explains why", async () => {
    renderPanel();

    const stockCount = await screen.findByLabelText(
      "تعداد موجودی کنار وضعیت",
    );

    expect(stockCount).toBeDisabled();
    expect(screen.getByText(/برای تغییر این مورد/)).toBeInTheDocument();
  });

  it("enables the save button only after a change and sends the payload", async () => {
    renderPanel();

    const save = await screen.findByRole("button", {
      name: "ذخیرهٔ تنظیمات کارت محصول",
    });

    expect(save).toBeDisabled();

    fireEvent.click(screen.getByLabelText("نام دسته‌بندی بالای نام محصول"));

    expect(save).toBeEnabled();

    fireEvent.click(save);

    await waitFor(() => expect(mockedPut).toHaveBeenCalledTimes(1));

    const [url, payload] = mockedPut.mock.calls[0] as [
      string,
      { grid: { category: boolean } },
    ];

    expect(url).toBe("/admin/settings/product-card");
    expect(payload.grid.category).toBe(false);
  });

  it("restores the defaults in the form without saving them", async () => {
    renderPanel();

    await screen.findByLabelText("تعداد موجودی کنار وضعیت");

    fireEvent.click(screen.getByLabelText("نام دسته‌بندی بالای نام محصول"));
    fireEvent.click(
      screen.getByRole("button", { name: "بازگردانی پیش‌فرض‌ها" }),
    );

    // بازگردانی فقط فرم را پر می‌کند؛ ارسال خودکار نداریم.
    expect(mockedPut).not.toHaveBeenCalled();

    // «وضعیت موجودی» پیش‌فرض روشن است، پس سوییچ وابسته آزاد می‌شود.
    expect(screen.getByLabelText("تعداد موجودی کنار وضعیت")).toBeEnabled();
    expect(
      screen.getByRole("button", { name: "ذخیرهٔ تنظیمات کارت محصول" }),
    ).toBeEnabled();
  });

  it("previews unsaved changes live and switches the card placement", async () => {
    renderPanel();

    const preview = await screen.findByTestId("preview-card");

    // محصول نمونه از API عمومی آمده است.
    expect(mockedProductsGet).toHaveBeenCalledWith(
      "/products",
      expect.objectContaining({ params: expect.any(Object) }),
    );
    expect(preview).toHaveTextContent("پیراهن ابریشمی لینا");
    expect(preview).toHaveTextContent("توضیح کوتاه روشن");

    // «توضیح کوتاه محصول» در گروه «صفحهٔ محصولات» (اولین گروه) خاموش می‌شود.
    fireEvent.click(screen.getAllByLabelText("توضیح کوتاه محصول")[0]);

    expect(screen.getByTestId("preview-card")).toHaveTextContent(
      "توضیح کوتاه خاموش",
    );
    expect(mockedPut).not.toHaveBeenCalled();

    fireEvent.click(screen.getByRole("tab", { name: "صفحهٔ اصلی" }));

    expect(screen.getByTestId("preview-card")).toHaveTextContent(/^home/);
  });

  it("controls the product page price block from its own group", async () => {
    renderPanel();

    await screen.findByLabelText("تعداد موجودی کنار وضعیت");

    // قیمت/صرفه‌جویی/ارزش افزوده در سه کارت و «صفحهٔ محصول» مستقل‌اند.
    const vatToggles = screen.getAllByLabelText("خط ارزش افزوده");

    expect(vatToggles).toHaveLength(4);
    // پیش‌فرض ریل خاموش است تا کارت کم‌ارتفاع بماند (رفتار امروز سایت).
    expect(vatToggles[2]).not.toBeChecked();
    expect(vatToggles[0]).toBeChecked();

    fireEvent.click(screen.getByRole("tab", { name: "صفحهٔ محصول" }));

    // نمای فشردهٔ ردیف قیمت همان محصول انتخاب‌شده.
    expect(
      screen.getByRole("heading", { level: 4, name: "پیراهن ابریشمی لینا" }),
    ).toBeInTheDocument();
    expect(screen.getByText(/تومان صرفه‌جویی$/)).toBeInTheDocument();

    // «مبلغ صرفه‌جویی» گروه «صفحهٔ محصول» (چهارمین گروه) خاموش می‌شود.
    fireEvent.click(screen.getAllByLabelText("مبلغ صرفه‌جویی")[3]);

    expect(screen.queryByText(/تومان صرفه‌جویی$/)).not.toBeInTheDocument();

    // با خاموش‌کردن قیمت، به‌جای ردیف قیمت پیام توضیحی می‌آید.
    fireEvent.click(screen.getAllByLabelText("قیمت")[3]);

    expect(
      screen.getByText(/سوییچ «قیمت» در «صفحهٔ محصول» خاموش است/),
    ).toBeInTheDocument();
  });
});
