import { useEffect, type RefObject } from "react";

/**
 * عنصرهایی که با Tab فوکوس می‌گیرند؛ همان فهرست استاندارد «فوکوس‌پذیر».
 * عنصرهای `tabindex="-1"` عمداً بیرون‌اند چون با Tab انتخاب نمی‌شوند.
 */
const FOCUSABLE_SELECTOR = [
  "a[href]",
  "area[href]",
  "button:not([disabled])",
  "input:not([disabled]):not([type='hidden'])",
  "select:not([disabled])",
  "textarea:not([disabled])",
  "iframe",
  "audio[controls]",
  "video[controls]",
  "[contenteditable]:not([contenteditable='false'])",
  "[tabindex]:not([tabindex='-1'])",
].join(",");

/**
 * نگه‌داشتن فوکوس کیبورد داخل یک لایهٔ مودال.
 *
 * چرا: `aria-modal="true"` به‌تنهایی فوکوس را حبس نمی‌کند و با Tab کاربر وارد
 * محتوای پنهانِ پشت مودال می‌شود. این هوک با Tab/Shift+Tab فوکوس را دور
 * عنصرهای داخل مودال می‌چرخاند، هنگام باز شدن فوکوس را به اولین عنصر
 * فوکوس‌پذیر می‌برد و در پایان فوکوس را به عنصر مبدأ برمی‌گرداند.
 *
 * نکته: ظرف مودال باید `tabIndex={-1}` داشته باشد تا وقتی هیچ عنصر
 * فوکوس‌پذیری ندارد، خودش فوکوس بگیرد.
 */
export function useFocusTrap(
  ref: RefObject<HTMLElement | null>,
  active = true,
): void {
  useEffect(() => {
    const container = ref.current;

    if (!active || !container) {
      return;
    }

    const previouslyFocused =
      document.activeElement instanceof HTMLElement
        ? document.activeElement
        : null;

    // نام غیرتهی برای استفاده داخل کالبک‌ها (TypeScript narrowing را داخل
    // کالبک حفظ نمی‌کند).
    const node: HTMLElement = container;

    const focusable = () =>
      Array.from(node.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR))
        // عنصرهای پنهان (display:none یا داخل والد پنهان) انتخاب نمی‌شوند.
        .filter((element) => element.getClientRects().length > 0);

    if (!node.contains(document.activeElement)) {
      (focusable()[0] ?? node).focus();
    }

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key !== "Tab") {
        return;
      }

      const items = focusable();

      if (items.length === 0) {
        event.preventDefault();
        node.focus();
        return;
      }

      const first = items[0];
      const last = items[items.length - 1];
      const current = document.activeElement as HTMLElement | null;

      if (!current || !node.contains(current)) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
        return;
      }

      if (event.shiftKey && current === first) {
        event.preventDefault();
        last.focus();
        return;
      }

      if (!event.shiftKey && current === last) {
        event.preventDefault();
        first.focus();
      }
    }

    document.addEventListener("keydown", handleKeyDown, true);

    return () => {
      document.removeEventListener("keydown", handleKeyDown, true);

      if (previouslyFocused && document.contains(previouslyFocused)) {
        previouslyFocused.focus();
      }
    };
  }, [ref, active]);
}

export default useFocusTrap;
