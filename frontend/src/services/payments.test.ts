import { describe, expect, it } from "vitest";

import {
  normalizeStartPaymentResponse,
  paymentErrorMessage,
  paymentResultFromQuery,
} from "./payments";

describe("normalizeStartPaymentResponse", () => {
  it("reads a manual (card to card) response", () => {
    const result = normalizeStartPaymentResponse({
      success: true,
      message: "مبلغ را واریز کنید.",
      data: {
        payment_mode: "manual",
        payment_url: null,
        awaiting_review: false,
        already_paid: false,
        instructions: {
          gateway: "manual",
          gateway_label: "کارت به کارت",
          card_number: "6037 9912 3456 7890",
          card_holder: "بهرنگ شاپ",
          amount: 250000,
          order_number: "ORD-1",
          deadline_minutes: 120,
          deadline_at: "2026-12-06T12:00:00+00:00",
        },
      },
    });

    expect(result.mode).toBe("manual");
    expect(result.paymentUrl).toBeNull();
    expect(result.instructions?.card_number).toBe("6037 9912 3456 7890");
    expect(result.message).toBe("مبلغ را واریز کنید.");
  });

  it("reads a redirect (gateway) response", () => {
    const result = normalizeStartPaymentResponse({
      success: true,
      data: {
        payment_mode: "redirect",
        payment_url: "https://gateway.example/pay/123",
      },
    });

    expect(result.mode).toBe("redirect");
    expect(result.paymentUrl).toBe("https://gateway.example/pay/123");
    expect(result.instructions).toBeNull();
  });

  it("falls back to demo mode when the server returns only the order", () => {
    const result = normalizeStartPaymentResponse({
      success: true,
      data: { order: { order_number: "ORD-2" } },
    });

    expect(result.mode).toBe("demo");
    expect(result.paymentUrl).toBeNull();
    expect(result.awaitingReview).toBe(false);
  });

  it("treats an empty payment_url as no url", () => {
    const result = normalizeStartPaymentResponse({
      data: { payment_mode: "redirect", payment_url: "   " },
    });

    expect(result.paymentUrl).toBeNull();
    expect(result.mode).toBe("demo");
  });

  it("never exposes instructions for non-manual modes", () => {
    const result = normalizeStartPaymentResponse({
      data: {
        payment_mode: "redirect",
        payment_url: "https://gateway.example/pay",
        instructions: { card_number: "6037" },
      },
    });

    expect(result.instructions).toBeNull();
  });

  it("is safe with an empty payload", () => {
    const result = normalizeStartPaymentResponse(undefined);

    expect(result.mode).toBe("demo");
    expect(result.message).toBe("");
    expect(result.alreadyPaid).toBe(false);
  });
});

describe("paymentResultFromQuery", () => {
  it("accepts known results", () => {
    expect(paymentResultFromQuery("success")).toBe("success");
    expect(paymentResultFromQuery("failed")).toBe("failed");
  });

  it("ignores anything else", () => {
    expect(paymentResultFromQuery(null)).toBeNull();
    expect(paymentResultFromQuery("hacked")).toBeNull();
    expect(paymentResultFromQuery("")).toBeNull();
  });
});

describe("paymentErrorMessage", () => {
  it("prefers the server message", () => {
    expect(
      paymentErrorMessage(
        { response: { data: { message: "درگاه فعال نیست." } } },
        "خطای پیش‌فرض",
      ),
    ).toBe("درگاه فعال نیست.");
  });

  it("falls back when the message is missing or empty", () => {
    expect(paymentErrorMessage(new Error("network"), "خطای پیش‌فرض")).toBe(
      "خطای پیش‌فرض",
    );
    expect(
      paymentErrorMessage({ response: { data: { message: "  " } } }, "خطای پیش‌فرض"),
    ).toBe("خطای پیش‌فرض");
  });
});
