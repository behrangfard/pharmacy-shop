import { fireEvent, render, screen, waitFor } from "@testing-library/react";
import type { AxiosResponse } from "axios";
import { beforeEach, describe, expect, it, vi } from "vitest";

import AdminProductCardSettings from "./AdminProductCardSettings";
import { adminApi } from "../../../services/api";
import { DEFAULT_PRODUCT_CARD_SETTINGS } from "../../../services/storeSettings";

/**
 * بخش «کارت محصول» در پنل (فاز ۳: UX).
 *
 * تست‌ها سه رفتاری را قفل می‌کنند که مدیر مستقیماً می‌بیند:
 * ۱) سوییچی که بدون سوییچ والد اثری ندارد غیرفعال و توضیح‌دار است.
 * ۲) تا تغییری ذخیره نشده، دکمهٔ ذخیره غیرفعال است (جلوگیری از ذخیرهٔ بیهوده).
 * ۳) ذخیره، payload همان گروه‌ها را به `PUT /admin/settings/product-card` می‌فرستد.
 */
vi.mock("../../../services/api", () => ({
  adminApi: { get: vi.fn(), put: vi.fn() },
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
});
