/**
 * دیالوگ تأیید «سراسری» به‌صورت Promise.
 *
 * جای `window.confirm` می‌نشیند: ظاهر خود سایت را دارد، RTL و فونت فارسی
 * درست است، Esc کار می‌کند و متن دکمه‌ها قابل تعیین است.
 *
 * استفاده:
 * ```ts
 * if (!(await confirmAction({ title: "حذف شود؟", tone: "danger" }))) return;
 * ```
 *
 * `ConfirmActionHost` (یک‌بار در `Layout` و یک‌بار در `AdminLayout`) به این
 * درخواست گوش می‌دهد و دیالوگ را رندر می‌کند. اگر هیچ میزبانی سوار نشده باشد
 * (مثلاً در تست)، برای اینکه Promise معلق نماند به `window.confirm` برمی‌گردیم.
 */

export type ConfirmTone = "default" | "danger";

export interface ConfirmOptions {
  /** عنوان کوتاه؛ باید جملهٔ پرسشی روشن باشد. */
  title: string;
  /** توضیح تکمیلی (پیامد کار). */
  description?: string;
  confirmLabel?: string;
  cancelLabel?: string;
  /** `danger` دکمهٔ تأیید را قرمز می‌کند؛ برای حذف/لغو برگشت‌ناپذیر. */
  tone?: ConfirmTone;
}

export interface ConfirmRequestDetail {
  options: ConfirmOptions;
  resolve: (confirmed: boolean) => void;
}

/** نام رویداد سراسری؛ `ConfirmActionHost` به آن گوش می‌دهد. */
export const CONFIRM_DIALOG_EVENT = "behrang:confirm";

/** میزبان سوار است؟ (برای برگشت به `window.confirm` در نبود میزبان) */
let confirmHostMounted = false;

/** فقط `ConfirmActionHost` صدا می‌زند. */
export function markConfirmHostMounted(mounted: boolean): void {
  confirmHostMounted = mounted;
}

/** پرسیدن تأیید؛ `true` یعنی کاربر تأیید کرد. */
export function confirmAction(options: ConfirmOptions): Promise<boolean> {
  if (typeof window === "undefined") {
    return Promise.resolve(false);
  }

  if (!confirmHostMounted) {
    const fallback = [options.title, options.description]
      .filter(Boolean)
      .join("\n\n");

    return Promise.resolve(window.confirm(fallback));
  }

  return new Promise<boolean>((resolve) => {
    window.dispatchEvent(
      new CustomEvent<ConfirmRequestDetail>(CONFIRM_DIALOG_EVENT, {
        detail: { options, resolve },
      }),
    );
  });
}
