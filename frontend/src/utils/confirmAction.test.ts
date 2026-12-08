import { afterEach, describe, expect, it, vi } from "vitest";

import { ANNOUNCEMENT_EVENT, announce } from "./announce";
import {
  CONFIRM_DIALOG_EVENT,
  confirmAction,
  markConfirmHostMounted,
} from "./confirmAction";

/*
 * تست‌های زیرساخت دسترس‌پذیری:
 * - `announce` پیام را با politeness درست به ناحیهٔ زنده می‌فرستد.
 * - `confirmAction` با میزبان سوارِ صفحه به Promise تبدیل می‌شود و در نبود
 *   میزبان (مثل تست/SSR) به `window.confirm` برمی‌گردد تا معلق نماند.
 */

afterEach(() => {
  markConfirmHostMounted(false);
  vi.restoreAllMocks();
});

describe("announce", () => {
  it("پیام را با politeness پیش‌فرض polite و متن اصلاح‌شده می‌فرستد", () => {
    const handler = vi.fn();
    window.addEventListener(ANNOUNCEMENT_EVENT, handler);

    announce("  «سوتین» به سبد اضافه شد.  ");

    window.removeEventListener(ANNOUNCEMENT_EVENT, handler);

    expect(handler).toHaveBeenCalledTimes(1);
    expect((handler.mock.calls[0][0] as CustomEvent).detail).toEqual({
      message: "«سوتین» به سبد اضافه شد.",
      politeness: "polite",
    });
  });

  it("پیام خالی را ارسال نمی‌کند", () => {
    const handler = vi.fn();
    window.addEventListener(ANNOUNCEMENT_EVENT, handler);

    announce("   ");

    window.removeEventListener(ANNOUNCEMENT_EVENT, handler);

    expect(handler).not.toHaveBeenCalled();
  });

  it("پیام فوری را با politeness assertive می‌فرستد", () => {
    const handler = vi.fn();
    window.addEventListener(ANNOUNCEMENT_EVENT, handler);

    announce("موجود نیست", "assertive");

    window.removeEventListener(ANNOUNCEMENT_EVENT, handler);

    expect((handler.mock.calls[0][0] as CustomEvent).detail.politeness).toBe(
      "assertive",
    );
  });
});

describe("confirmAction", () => {
  it("در نبود میزبان به window.confirm برمی‌گردد", async () => {
    const spy = vi.spyOn(window, "confirm").mockReturnValue(true);

    await expect(
      confirmAction({ title: "حذف شود؟", description: "قابل بازگشت نیست." }),
    ).resolves.toBe(true);

    expect(spy).toHaveBeenCalledWith("حذف شود؟\n\nقابل بازگشت نیست.");
  });

  it("با میزبان سوار، پاسخ دیالوگ را برمی‌گرداند", async () => {
    markConfirmHostMounted(true);

    const handler = (event: Event) => {
      (event as CustomEvent<{ resolve: (value: boolean) => void }>).detail
        .resolve(false);
    };

    window.addEventListener(CONFIRM_DIALOG_EVENT, handler);

    const result = await confirmAction({ title: "ادامه می‌دهید؟" });

    window.removeEventListener(CONFIRM_DIALOG_EVENT, handler);

    expect(result).toBe(false);
  });
});
