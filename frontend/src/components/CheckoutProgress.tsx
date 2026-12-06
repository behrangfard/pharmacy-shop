import { Check } from "lucide-react";

import { toPersianDigits } from "../utils/jalali";

/**
 * نشانگر مینیمال مراحل خرید («سبد خرید → اطلاعات و ارسال → پرداخت → تأیید»).
 *
 * - مرحلهٔ انجام‌شده: دایرهٔ توپر برند + تیک؛ مرحلهٔ جاری: دایرهٔ تورفته با
 *   هایلایت ظریف و برچسب پررنگ؛ مرحلهٔ بعدی: خط مویی و متن محو.
 * - زیر `sm` برچسب‌ها پنهان می‌شوند و به‌جای آن یک سطر «مرحلهٔ ۲ از ۴» + عنوان
 *   همان مرحله بالای ریل نمایش داده می‌شود تا ریل در موبایل فشرده نماند.
 * - دسترس‌پذیری: ریشه `nav` با `aria-label`، مرحلهٔ جاری `aria-current="step"` و
 *   متن پنهان «انجام شد» برای مراحل تکمیل‌شده.
 */
export type CheckoutStepKey = "cart" | "details" | "payment" | "done";

export const CHECKOUT_STEPS: { key: CheckoutStepKey; label: string }[] = [
  { key: "cart", label: "سبد خرید" },
  { key: "details", label: "اطلاعات و ارسال" },
  { key: "payment", label: "پرداخت" },
  { key: "done", label: "تأیید سفارش" },
];

interface CheckoutProgressProps {
  /** مرحله‌ای که کاربر همین حالا در آن است. */
  current: CheckoutStepKey;
  /** کلاس‌های چیدمان بیرونی (مثل فاصلهٔ پایین). */
  className?: string;
}

export default function CheckoutProgress({
  current,
  className = "",
}: CheckoutProgressProps) {
  const currentIndex = Math.max(
    0,
    CHECKOUT_STEPS.findIndex((step) => step.key === current),
  );

  return (
    <nav
      aria-label="مراحل خرید"
      className={`w-full ${className}`.trim()}
    >
      <p className="mb-3 flex items-baseline justify-between gap-3 sm:hidden">
        <span className="text-[11px] font-bold text-muted">
          مرحلهٔ {toPersianDigits(currentIndex + 1)} از{" "}
          {toPersianDigits(CHECKOUT_STEPS.length)}
        </span>

        <span className="text-xs font-black text-ink">
          {CHECKOUT_STEPS[currentIndex].label}
        </span>
      </p>

      <ol className="flex items-center">
        {CHECKOUT_STEPS.map((step, index) => {
          const isDone = index < currentIndex;
          const isCurrent = index === currentIndex;
          const isLast = index === CHECKOUT_STEPS.length - 1;

          return (
            <li
              key={step.key}
              aria-current={isCurrent ? "step" : undefined}
              className={`flex items-center ${isLast ? "shrink-0" : "flex-1"}`}
            >
              <span
                className={[
                  "grid h-6 w-6 shrink-0 place-items-center rounded-full border text-[10px] font-bold transition-colors duration-300",
                  isDone
                    ? "border-brand-600 bg-brand-600 text-white"
                    : isCurrent
                      ? "border-brand-600 bg-surface text-brand-700 ring-[3px] ring-brand-100"
                      : "border-line-strong bg-surface text-muted-soft",
                ].join(" ")}
              >
                {isDone ? <Check size={12} strokeWidth={3} /> : toPersianDigits(index + 1)}

                {isDone && <span className="sr-only">انجام شد</span>}
              </span>

              <span
                className={[
                  "ms-2 hidden text-xs transition-colors duration-300 sm:inline",
                  isDone
                    ? "font-bold text-ink-soft"
                    : isCurrent
                      ? "font-black text-ink"
                      : "font-medium text-muted-soft",
                ].join(" ")}
              >
                {step.label}
              </span>

              {!isLast && (
                <span
                  aria-hidden="true"
                  className={[
                    "mx-2 h-px flex-1 transition-colors duration-300 sm:mx-3",
                    isDone ? "bg-brand-500" : "bg-line-strong",
                  ].join(" ")}
                />
              )}
            </li>
          );
        })}
      </ol>
    </nav>
  );
}
