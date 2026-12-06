import api from "./api";

/**
 * سرویس پرداخت آنلاین.
 *
 * سرور می‌تواند سه حالت برگرداند و صفحهٔ پرداخت باید هر سه را پشتیبانی کند:
 * - `redirect`: انتقال کاربر به درگاه واقعی (`payment_url`).
 * - `manual`: «کارت به کارت» — شمارهٔ کارت و مهلت (`instructions`).
 * - `demo`: حالت آزمایشی محلی که همین لحظه سفارش پرداخت‌شده می‌شود.
 */
export interface PaymentInstructions {
  gateway: string;
  gateway_label: string;
  card_number: string;
  card_holder: string;
  amount: number;
  order_number: string;
  deadline_minutes: number;
  deadline_at: string;
}

export type PaymentMode = "redirect" | "manual" | "demo";

export interface StartPaymentResult {
  mode: PaymentMode;
  paymentUrl: string | null;
  instructions: PaymentInstructions | null;
  awaitingReview: boolean;
  alreadyPaid: boolean;
  message: string;
}

/** پاسخ `POST /orders/{orderNumber}/pay` را به شکل یکسان تبدیل می‌کند. */
export function normalizeStartPaymentResponse(payload: unknown): StartPaymentResult {
  const root = (payload ?? {}) as Record<string, unknown>;
  const data = (root.data ?? {}) as Record<string, unknown>;

  const paymentUrl =
    typeof data.payment_url === "string" && data.payment_url.trim() !== ""
      ? data.payment_url
      : null;

  const mode: PaymentMode =
    data.payment_mode === "manual" ? "manual" : paymentUrl ? "redirect" : "demo";

  const instructions =
    mode === "manual" && data.instructions
      ? (data.instructions as PaymentInstructions)
      : null;

  return {
    mode,
    paymentUrl,
    instructions,
    awaitingReview: data.awaiting_review === true,
    alreadyPaid: data.already_paid === true,
    message: typeof root.message === "string" ? root.message : "",
  };
}

/** نتیجهٔ بازگشت از درگاه از query (`?result=success|failed`). */
export function paymentResultFromQuery(value: string | null): "success" | "failed" | null {
  if (value === "success" || value === "failed") {
    return value;
  }

  return null;
}

/** متن خطای قابل نمایش از خطای axios/شبکه. */
export function paymentErrorMessage(error: unknown, fallback: string): string {
  const message = (error as { response?: { data?: { message?: unknown } } })?.response
    ?.data?.message;

  return typeof message === "string" && message.trim() !== "" ? message : fallback;
}

/** شروع پرداخت سفارش (درگاه یا کارت به کارت). */
export async function startOrderPayment(orderNumber: string): Promise<StartPaymentResult> {
  const response = await api.post(`/orders/${orderNumber}/pay`);

  return normalizeStartPaymentResponse(response.data);
}

/** اعلام «پرداخت کردم» در روش کارت به کارت. */
export async function claimManualPayment(
  orderNumber: string,
  payerReference: string,
): Promise<{ awaitingReview: boolean; message: string }> {
  const response = await api.post(`/orders/${orderNumber}/pay/manual/claim`, {
    payer_reference: payerReference.trim(),
  });

  const data = (response.data?.data ?? {}) as Record<string, unknown>;

  return {
    // بعد از اعلام، تراکنش تا تایید مدیر در انتظار بررسی می‌ماند.
    awaitingReview: data.payment !== null && data.payment !== undefined,
    message:
      typeof response.data?.message === "string"
        ? response.data.message
        : "اعلام پرداخت ثبت شد.",
  };
}
