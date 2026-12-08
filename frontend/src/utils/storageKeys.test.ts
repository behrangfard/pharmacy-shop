import { describe, expect, it } from "vitest";
import { STORAGE_KEYS } from "./storageKeys";

/**
 * همهٔ کلیدهای ذخیره‌سازی محلی باید پیشوند برند فروشگاه را داشته باشند تا
 * هیچ کلید بی‌نام/متفرقه‌ای در مرورگر کاربر نوشته نشود.
 */
describe("STORAGE_KEYS", () => {
  it("uses the behrang-shop- prefix for every key", () => {
    Object.values(STORAGE_KEYS).forEach((key) => {
      expect(key.startsWith("behrang-shop-")).toBe(true);
    });
  });

  it("keeps the keys unique", () => {
    const keys = Object.values(STORAGE_KEYS);

    expect(new Set(keys).size).toBe(keys.length);
  });
});
