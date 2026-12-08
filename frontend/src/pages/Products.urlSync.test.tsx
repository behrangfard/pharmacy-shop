import type { ReactNode } from "react";

import { act, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { Link, MemoryRouter, useLocation } from "react-router-dom";
import { describe, expect, it, vi } from "vitest";

import Products from "./Products";

/*
 * تست همگام‌سازی فیلترها با آدرس:
 *
 * صفحهٔ محصولات state فیلترها را از آدرس می‌خواند و دوباره در آدرس می‌نویسد.
 * چون state در رندر بعدی تازه می‌شود، اگر افکت «state → آدرس» در همان کامیتِ
 * ناوبری اجرا شود، مقدار *قبلی* را برمی‌گرداند و آدرس بین دو دستهٔ آخر
 * بالا-پایین می‌پرد (همان پرپر زدن گزارش‌شده). این تست همان سناریو را می‌سنجد.
 */

/* چیدمان و کارت محصول به این تست ربطی ندارند و وابستگی زیادی دارند. */
vi.mock("../components/Layout", () => ({
  default: ({ children }: { children: ReactNode }) => <>{children}</>,
}));

vi.mock("../components/ProductCard", () => ({
  default: ({ product }: { product: { name: string } }) => (
    <div>{product.name}</div>
  ),
}));

vi.mock("../utils/analytics", () => ({
  trackViewItemList: vi.fn(),
}));

vi.mock("../services/api", () => ({
  api: {
    get: vi.fn(async (url: string) => {
      if (url === "/products") {
        return { data: { data: { data: [], total: 0, last_page: 1 } } };
      }

      return { data: { data: [] } };
    }),
  },
}));

vi.mock("../services/categories", () => ({
  getCachedCategories: () => [],
  fetchCategories: async () => [],
}));

vi.mock("../services/brands", () => ({
  getCachedBrands: () => [],
  fetchBrands: async () => [],
}));

vi.mock("../services/productFilters", () => ({
  fetchProductFilters: async () => null,
}));

/** آدرس فعلی را در DOM نشان می‌دهد تا بشود پرش‌ها را شمرد. */
function UrlProbe() {
  const location = useLocation();

  return <output data-testid="url">{location.search}</output>;
}

function renderProducts(initialUrl: string) {
  return render(
    <MemoryRouter initialEntries={[initialUrl]}>
      <Products />

      <UrlProbe />

      <Link to="/products?category=sotien">برو به سوتین</Link>
    </MemoryRouter>,
  );
}

describe("Products URL sync", () => {
  it("keeps the URL on the category that was opened from the menu", async () => {
    renderProducts("/products?category=gon");

    expect(screen.getByTestId("url")).toHaveTextContent("category=gon");

    fireEvent.click(screen.getByRole("link", { name: "برو به سوتین" }));

    await waitFor(() =>
      expect(screen.getByTestId("url")).toHaveTextContent("category=sotien"),
    );

    // چند دور رندر/افکت صبر می‌کنیم: آدرس نباید به دستهٔ قبلی برگردد.
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 500));
    });

    expect(screen.getByTestId("url")).toHaveTextContent("category=sotien");
    expect(screen.getByTestId("url")).not.toHaveTextContent("category=gon");
  });

  it("keeps the sort parameter that came with the URL", async () => {
    renderProducts("/products?category=gon&sort=price-low");

    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 200));
    });

    expect(screen.getByTestId("url")).toHaveTextContent("category=gon");
    expect(screen.getByTestId("url")).toHaveTextContent("sort=price-low");
  });
});
