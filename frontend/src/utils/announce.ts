/**
 * اعلام پیام‌های کوتاه به صفحه‌خوان‌ها.
 *
 * خیلی از تغییرهای رابط (افزودن به سبد، اعمال کد تخفیف، خطای فرم) فقط
 * بصری‌اند؛ برای کاربر صفحه‌خوان هیچ اتفاقی نمی‌افتد. با `announce()` پیام به
 * ناحیهٔ زندهٔ سراسری (`LiveAnnouncer`) می‌رود و خوانده می‌شود.
 *
 * - `polite` (پیش‌فرض): بعد از پایان جملهٔ جاری خوانده می‌شود (پیام موفقیت).
 * - `assertive`: فوراً قطع می‌کند (خطاهای مهم).
 */

export type AnnouncementPoliteness = "polite" | "assertive";

/** نام رویداد سراسری؛ `LiveAnnouncer` به آن گوش می‌دهد. */
export const ANNOUNCEMENT_EVENT = "behrang:announce";

export interface AnnouncementDetail {
  message: string;
  politeness: AnnouncementPoliteness;
}

/** ارسال پیام به ناحیهٔ زندهٔ صفحه. */
export function announce(
  message: string,
  politeness: AnnouncementPoliteness = "polite",
): void {
  if (typeof window === "undefined") {
    return;
  }

  const text = message.trim();

  if (!text) {
    return;
  }

  window.dispatchEvent(
    new CustomEvent<AnnouncementDetail>(ANNOUNCEMENT_EVENT, {
      detail: { message: text, politeness },
    }),
  );
}
