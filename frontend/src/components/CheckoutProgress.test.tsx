import { render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";

import CheckoutProgress from "./CheckoutProgress";

/**
 * نشانگر مراحل خرید: چهار مرحله به ترتیب، مرحلهٔ جاری با `aria-current="step"`،
 * مراحل گذشته با تیک و متن پنهان «انجام شد» و سطر «مرحلهٔ X از Y» برای موبایل.
 */
describe("CheckoutProgress", () => {
  it("چهار مرحله را به ترتیب نمایش می‌دهد", () => {
    render(<CheckoutProgress current="cart" />);

    const items = screen.getAllByRole("listitem");

    expect(items).toHaveLength(4);
    expect(items[0]).toHaveTextContent("سبد خرید");
    expect(items[1]).toHaveTextContent("اطلاعات و ارسال");
    expect(items[2]).toHaveTextContent("پرداخت");
    expect(items[3]).toHaveTextContent("تأیید سفارش");
  });

  it("مرحلهٔ جاری را با aria-current مشخص می‌کند", () => {
    const { container } = render(<CheckoutProgress current="payment" />);

    const current = container.querySelector('[aria-current="step"]');

    expect(current).not.toBeNull();
    expect(current).toHaveTextContent("پرداخت");
    expect(container.querySelectorAll('[aria-current="step"]')).toHaveLength(1);
  });

  it("مراحل گذشته را با «انجام شد» علامت می‌زند", () => {
    render(<CheckoutProgress current="payment" />);

    // دو مرحلهٔ اول (سبد خرید، اطلاعات و ارسال) انجام شده‌اند.
    expect(screen.getAllByText("انجام شد")).toHaveLength(2);
  });

  it("در مرحلهٔ اول هیچ مرحله‌ای انجام‌شده نیست", () => {
    render(<CheckoutProgress current="cart" />);

    expect(screen.queryByText("انجام شد")).toBeNull();
  });

  it("در پایان هر سه مرحلهٔ قبل را انجام‌شده نشان می‌دهد", () => {
    const { container } = render(<CheckoutProgress current="done" />);

    expect(screen.getAllByText("انجام شد")).toHaveLength(3);
    expect(container.querySelector('[aria-current="step"]')).toHaveTextContent(
      "تأیید سفارش",
    );
  });

  it("شمارهٔ مرحله را برای موبایل با رقم فارسی نشان می‌دهد", () => {
    render(<CheckoutProgress current="details" />);

    expect(
      screen.getByText("مرحلهٔ ۲ از ۴", { exact: false }),
    ).toBeInTheDocument();
  });
});
