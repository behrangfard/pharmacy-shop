import type { AuthUser } from "../context/AuthContext";
import { toEnglishDigits, toPersianDigits } from "../utils/jalali";

import api from "./api";

/** الگوی شمارهٔ موبایل ایران (۱۱ رقم، شروع با ۰۹). */
const MOBILE_PATTERN = /^09\d{9}$/;

export interface OtpRequestResponse {
  success: boolean;
  message: string;
  /** مدت اعتبار کد (ثانیه) — پیش‌فرض سرور ۱۲۰. */
  expires_in?: number;
  /** فاصلهٔ مجاز تا ارسال دوبارهٔ کد (ثانیه) — پیش‌فرض ۶۰. */
  resend_in?: number;
  /** ثانیهٔ باقی‌مانده وقتی درخواست پیش از پایان شمارش معکوس تکرار شود. */
  retry_after?: number;
  /** سرویس پیامک فروشگاه تنظیم نشده است (۵۰۳). */
  sms_unavailable?: boolean;
}

export interface OtpVerifyResponse {
  message: string;
  token: string;
  user: AuthUser;
  /** حساب با همین کد تازه ساخته شد. */
  registered: boolean;
}

/**
 * بخش داخلی: ارقام را لاتین می‌کند، پیش‌شمارهٔ `+98`/`0098`/`98` را برمی‌دارد و
 * صفر ابتدای شمارهٔ ۱۰ رقمی را اضافه می‌کند. طول را محدود نمی‌کند.
 */
function toLocalDigits(value: string): string {
  let digits = toEnglishDigits(value)
    // ارقام عربی-هندی (٠–٩) که برخی صفحه‌کلیدها تولید می‌کنند.
    .replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - 0x0660))
    .replace(/\D+/g, "");

  if (digits.startsWith("0098")) {
    digits = digits.slice(4);
  } else if (digits.startsWith("98") && digits.length >= 12) {
    digits = digits.slice(2);
  }

  // 9121234567 → 09121234567
  if (digits.startsWith("9") && digits.length === 10) {
    digits = `0${digits}`;
  }

  return digits;
}

/**
 * ورودی کاربر را به شکل استاندارد موبایل ایران نرمال می‌کند: ارقام فارسی/عربی
 * به لاتین، حذف فاصله/خط تیره/پرانتز و تبدیل پیش‌شمارهٔ `+98`/`0098`/`98`.
 * حداکثر ۱۱ رقم نگه داشته می‌شود تا ورودی از طول مجاز رد نشود.
 */
export function normalizeMobileInput(value: string): string {
  return toLocalDigits(value).slice(0, 11);
}

/** آیا مقدار واردشده یک موبایل معتبر ایران است؟ */
export function isValidMobile(value: string): boolean {
  return MOBILE_PATTERN.test(toLocalDigits(value));
}

/** شمارش معکوس ارسال مجدد با رقم فارسی (مثلاً «۰۱:۰۵»). */
export function formatCountdown(seconds: number): string {
  const safe = Math.max(0, Math.floor(seconds));
  const minutes = Math.floor(safe / 60);
  const rest = safe % 60;

  return toPersianDigits(
    `${String(minutes).padStart(2, "0")}:${String(rest).padStart(2, "0")}`,
  );
}

/** درخواست ارسال کد یک‌بارمصرف به شمارهٔ موبایل. */
export function requestOtp(phone: string) {
  return api.post<OtpRequestResponse>("/auth/otp/request", {
    phone: normalizeMobileInput(phone),
  });
}

/** تایید کد پیامکی؛ در صورت نبود حساب، سرور آن را می‌سازد و توکن می‌دهد. */
export function verifyOtp(phone: string, code: string) {
  return api.post<OtpVerifyResponse>("/auth/otp/verify", {
    phone: normalizeMobileInput(phone),
    code: code.trim(),
  });
}
