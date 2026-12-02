import { useEffect, useState } from "react";
import type { MouseEvent as ReactMouseEvent } from "react";

import ProductCard, { type ProductCardVariant } from "../../ProductCard";
import { api } from "../../../services/api";
import {
  type ProductCardDetailSettings,
  type ProductCardSettings,
} from "../../../services/storeSettings";
import type { WishlistProduct } from "../../../services/wishlist";
import { useStoreSettings } from "../../../hooks/useStoreSettings";
import {
  calculateProductPrice,
  calculateVatAmount,
} from "../../../utils/price";

/**
 * پیش‌نمایش زندهٔ «کارت محصول» در پنل.
 *
 * چرا این‌جاست: مدیر می‌خواهد پیش از ذخیره ببیند خاموش‌کردن هر بلوک چه اثری
 * دارد. بنابراین همین کارت واقعی سایت (`ProductCard`) با «تنظیمات جایگزین»
 * فرمِ ذخیره‌نشده رندر می‌شود، نه یک کپی دستی از چیدمان؛ پس پیش‌نمایش هرگز از
 * ظاهر واقعی سایت جدا نمی‌شود.
 *
 * محصول‌ها از API عمومی `GET /products` می‌آیند تا همان داده‌ای دیده شود که
 * مشتری می‌بیند (قیمت، تخفیف، سایزها، متن اختصاصی کارت). اگر API در دسترس
 * نباشد، یک محصول نمونهٔ داخلی نمایش داده می‌شود و فرم از کار نمی‌افتد.
 */

const PREVIEW_PRODUCTS_PER_PAGE = 24;

/** محصول نمونهٔ داخلی؛ فقط برای وقتی که فهرست محصولات در دسترس نیست. */
const SAMPLE_PRODUCT: WishlistProduct = {
  id: 0,
  name: "محصول نمونه (بدون اتصال به فروشگاه)",
  slug: "card-preview-sample",
  price: 480000,
  compare_price: 600000,
  discount_percent: 20,
  short_description:
    "این یک محصول نمونه برای دیدن چیدمان کارت است؛ اعداد و متن‌ها واقعی نیستند.",
  stock: 12,
  thumbnail: null,
  is_taxable: true,
  images: [],
  variants: [
    { id: 1, name: "S", size: "S", stock: 4, is_active: true },
    { id: 2, name: "M", size: "M", stock: 8, is_active: true },
  ],
  category: { id: 0, name: "دستهٔ نمونه", slug: "card-preview-category" },
  brand: { id: 0, name: "برند نمونه", slug: "card-preview-brand" },
};

interface VariantTab {
  key: PreviewTabKey;
  label: string;
  /** عرض واقعی کارت در همان صفحه، تا نسبت‌ها گمراه‌کننده نباشند. */
  width: string;
  hint: string;
}

/** تب‌های پیش‌نمایش؛ سه کارت واقعی + نمای فشردهٔ ردیف قیمت صفحهٔ محصول. */
type PreviewTabKey = ProductCardVariant | "detail";

const VARIANT_TABS: VariantTab[] = [
  {
    key: "grid",
    label: "صفحهٔ محصولات",
    width: "max-w-[236px]",
    hint: "همین چیدمان در فهرست محصولات، دسته‌بندی‌ها، نتایج جست‌وجو و «محصولات مشابه» پایین صفحهٔ محصول هم استفاده می‌شود.",
  },
  {
    key: "home",
    label: "صفحهٔ اصلی",
    width: "max-w-[300px]",
    hint: "کارت‌های بزرگ‌تر صفحهٔ اصلی با نشان «انتخاب ویژه».",
  },
  {
    key: "rail",
    label: "ریل افقی",
    width: "max-w-[190px]",
    hint: "کارت‌های کوتاه کاروسل افقی صفحهٔ اول.",
  },
  {
    key: "detail",
    label: "صفحهٔ محصول",
    width: "max-w-[340px]",
    hint: "نمای فشردهٔ ردیف قیمت صفحهٔ اختصاصی محصول؛ خط ارزش افزوده فقط وقتی دیده می‌شود که مالیات در «تنظیمات فروشگاه» فعال باشد و کالا مشمول باشد.",
  },
];

function readProductList(payload: unknown): WishlistProduct[] {
  const data = (payload as { data?: unknown })?.data;
  const list = Array.isArray((data as { data?: unknown })?.data)
    ? ((data as { data: unknown[] }).data as WishlistProduct[])
    : Array.isArray(data)
      ? (data as WishlistProduct[])
      : [];

  return list.filter(
    (item): item is WishlistProduct =>
      Boolean(item) && typeof item.slug === "string" && item.slug.length > 0,
  );
}

/**
 * لینک‌های کارت در پیش‌نمایش غیرفعال می‌شوند تا کلیک روی کارت، مدیر را از
 * صفحهٔ تنظیمات بیرون نبرد؛ دکمه‌های قلب و نمایش سریع همچنان کار می‌کنند.
 */
function blockLinkNavigation(event: ReactMouseEvent<HTMLDivElement>) {
  if ((event.target as HTMLElement | null)?.closest("a")) {
    event.preventDefault();
    event.stopPropagation();
  }
}

/**
 * نمای فشردهٔ ردیف قیمت صفحهٔ اختصاصی محصول.
 *
 * عمداً همان ساختار و کلاس‌های ردیف قیمت در `pages/ProductDetail.tsx` را
 * تکرار می‌کند تا پیش‌نمایش با صفحهٔ واقعی یکی بماند؛ کل صفحهٔ محصول در پیش‌نمایش
 * جا نمی‌شود و فقط بخشی که این تنظیم‌ها کنترل می‌کنند نمایش داده می‌شود.
 */
function DetailPricePreview({
  product,
  settings,
}: {
  product: WishlistProduct;
  settings: ProductCardDetailSettings;
}) {
  const { vat_enabled, vat_percent } = useStoreSettings();
  const vatPercent = vat_enabled
    ? Math.min(Math.max(Number(vat_percent) || 0, 0), 100)
    : 0;

  const { originalPrice, discountPercent, discountAmount, finalPrice, hasDiscount } =
    calculateProductPrice(product.price, product.discount_percent ?? undefined);

  const vatAmount = calculateVatAmount(finalPrice, vatPercent);
  const showVat = vatPercent > 0 && vatAmount > 0 && Boolean(product.is_taxable);

  if (!settings.price) {
    return (
      <div className="rounded-2xl bg-surface p-4 text-center">
        <p className="text-xs font-bold text-muted">
          سوییچ «قیمت» در «صفحهٔ محصول» خاموش است؛ پس از ذخیره، ردیف قیمت صفحهٔ
          محصول نمایش داده نمی‌شود.
        </p>
        <p className="admin-help mt-1">
          «مبلغ صرفه‌جویی» و «خط ارزش افزوده» زیرمجموعهٔ قیمت‌اند و با آن روشن
          می‌شوند.
        </p>
      </div>
    );
  }

  return (
    <div className="rounded-2xl bg-surface p-4">
      <h4 className="line-clamp-1 text-sm font-black text-ink">
        {product.name}
      </h4>

      <div className="mt-2 flex flex-wrap items-end gap-2" dir="ltr">
        <span className="text-2xl font-black leading-8 text-brand-600">
          {finalPrice.toLocaleString("fa-IR")}
          <span className="mr-1 text-xs font-bold text-muted">تومان</span>
        </span>

        {hasDiscount && (
          <>
            <span className="rounded-md bg-discount px-1.5 py-0.5 text-[11px] font-bold text-white">
              {discountPercent}%
            </span>

            <span className="text-sm text-muted-soft line-through">
              {originalPrice.toLocaleString("fa-IR")}
            </span>
          </>
        )}
      </div>

      {settings.savings && hasDiscount && (
        <p className="mt-1 text-[11px] font-bold text-stock">
          {discountAmount.toLocaleString("fa-IR")} تومان صرفه‌جویی
        </p>
      )}

      {settings.vat && showVat && (
        <p className="mt-1 text-[11px] font-medium text-muted-soft">
          ارزش افزوده ({vatPercent.toLocaleString("fa-IR")}٪):{" "}
          {vatAmount.toLocaleString("fa-IR")} تومان
        </p>
      )}
    </div>
  );
}

interface Props {
  /** تنظیمات فعلی فرم؛ همان چیزی که ذخیره خواهد شد. */
  settings: ProductCardSettings;
}

function AdminProductCardSettingsPreview({ settings }: Props) {
  const [variant, setVariant] = useState<PreviewTabKey>("grid");
  const [products, setProducts] = useState<WishlistProduct[]>([]);
  const [selectedSlug, setSelectedSlug] = useState("");
  const [slug, setSlug] = useState("");
  const [loading, setLoading] = useState(true);
  const [loadingSlug, setLoadingSlug] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    let active = true;

    const load = async () => {
      try {
        const response = await api.get("/products", {
          params: { per_page: PREVIEW_PRODUCTS_PER_PAGE },
        });
        const list = readProductList(response.data);

        if (!active) return;

        setProducts(list);
        setSelectedSlug(list[0]?.slug ?? "");
      } catch {
        if (active) {
          setError(
            "فهرست محصولات برای پیش‌نمایش دریافت نشد؛ یک محصول نمونه نمایش داده می‌شود.",
          );
        }
      } finally {
        if (active) setLoading(false);
      }
    };

    void load();

    return () => {
      active = false;
    };
  }, []);

  const selected =
    products.find((item) => item.slug === selectedSlug) ??
    products[0] ??
    SAMPLE_PRODUCT;

  const activeTab =
    VARIANT_TABS.find((tab) => tab.key === variant) ?? VARIANT_TABS[0];

  /**
   * مدیر می‌تواند اسلاگ دقیق محصولی را که در `/product/{slug}` می‌بیند وارد
   * کند؛ اگر آن محصول در فهرست اول نبود، همان‌جا از API گرفته می‌شود.
   */
  async function loadBySlug() {
    const wanted = slug.trim();

    if (!wanted || loadingSlug) return;

    const existing = products.find((item) => item.slug === wanted);

    if (existing) {
      setSelectedSlug(existing.slug);
      setSlug("");
      setError("");
      return;
    }

    setLoadingSlug(true);
    setError("");

    try {
      const response = await api.get(`/products/${encodeURIComponent(wanted)}`);
      const item = (response.data?.data ?? response.data) as WishlistProduct;

      if (!item || typeof item.slug !== "string" || item.slug === "") {
        throw new Error("not-found");
      }

      setProducts((current) => [
        item,
        ...current.filter((entry) => entry.slug !== item.slug),
      ]);
      setSelectedSlug(item.slug);
      setSlug("");
    } catch {
      setError(
        "محصولی با این اسلاگ پیدا نشد. اسلاگ همان بخش آخر آدرس صفحهٔ محصول است.",
      );
    } finally {
      setLoadingSlug(false);
    }
  }

  return (
    <div className="rounded-xl border border-line bg-surface p-3 sm:p-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h3 className="text-sm font-black text-ink">پیش‌نمایش زنده</h3>
        <span className="rounded-full bg-cream px-2 py-0.5 text-[11px] font-bold text-muted ring-1 ring-line">
          بدون ذخیره هم به‌روز می‌شود
        </span>
      </div>

      <p className="admin-help mt-1">
        تغییر هر سوییچ یا متن دکمه، همین‌جا و پیش از ذخیره دیده می‌شود. لینک‌های
        کارت در پیش‌نمایش غیرفعال‌اند؛ دکمه‌های قلب و نمایش سریع کار می‌کنند.
      </p>

      <div className="mt-3">
        <label className="admin-label" htmlFor="card-preview-product">
          محصول نمونه
        </label>
        <select
          id="card-preview-product"
          className="admin-select mt-1"
          value={selected.slug}
          onChange={(event) => {
            setSelectedSlug(event.target.value);
            setError("");
          }}
        >
          {products.length === 0 ? (
            <option value={SAMPLE_PRODUCT.slug}>{SAMPLE_PRODUCT.name}</option>
          ) : (
            products.map((item) => (
              <option key={item.id} value={item.slug}>
                {item.name}
              </option>
            ))
          )}
        </select>
      </div>

      <div className="mt-2 flex gap-2">
        <input
          type="text"
          className="admin-input"
          value={slug}
          placeholder="یا اسلاگ محصول را بچسبانید"
          aria-label="اسلاگ محصول برای پیش‌نمایش"
          onChange={(event) => setSlug(event.target.value)}
          onKeyDown={(event) => {
            if (event.key === "Enter") {
              event.preventDefault();
              void loadBySlug();
            }
          }}
        />
        <button
          type="button"
          className="admin-btn admin-btn-sm shrink-0"
          onClick={() => void loadBySlug()}
          disabled={loadingSlug || slug.trim() === ""}
        >
          {loadingSlug ? "..." : "نمایش"}
        </button>
      </div>

      <p className="admin-help mt-1" dir="ltr">
        /product/{selected.slug}
      </p>

      <div
        role="tablist"
        aria-label="محل نمایش کارت"
        className="mt-3 flex flex-wrap gap-1 rounded-lg bg-cream p-1"
      >
        {VARIANT_TABS.map((tab) => (
          <button
            key={tab.key}
            type="button"
            role="tab"
            aria-selected={variant === tab.key}
            className={`rounded-md px-2.5 py-1 text-[11.5px] font-bold transition ${
              variant === tab.key
                ? "bg-surface text-ink shadow-sm ring-1 ring-line"
                : "text-muted hover:text-ink"
            }`}
            onClick={() => setVariant(tab.key)}
          >
            {tab.label}
          </button>
        ))}
      </div>

      <div
        className="mt-3 rounded-2xl bg-cream p-3"
        onClickCapture={blockLinkNavigation}
      >
        <div className={`mx-auto w-full ${activeTab.width}`}>
          {loading ? (
            <div
              className="h-56 animate-pulse rounded-2xl bg-surface"
              aria-hidden="true"
            />
          ) : variant === "detail" ? (
            <DetailPricePreview product={selected} settings={settings.detail} />
          ) : (
            <ProductCard
              product={selected}
              variant={variant}
              settingsOverride={settings}
            />
          )}
        </div>
      </div>

      <p className="admin-help mt-2">{activeTab.hint}</p>

      {variant !== "detail" && (
        <p className="admin-help mt-1">
          برای دیدن پنجرهٔ «نمایش سریع» با همین تنظیمات ذخیره‌نشده، دکمهٔ چشم روی
          کارت پیش‌نمایش را بزنید.
        </p>
      )}

      {error && (
        <p className="admin-help mt-2" role="status">
          {error}
        </p>
      )}
    </div>
  );
}

export default AdminProductCardSettingsPreview;

