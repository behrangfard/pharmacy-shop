import { useEffect, useMemo, useState } from "react";
import type { MouseEvent as ReactMouseEvent, ReactNode } from "react";
import { ShieldCheck } from "lucide-react";

import ProductCard, { type ProductCardVariant } from "../../ProductCard";
import ProductPriceSummary from "../../ProductPriceSummary";
import { api } from "../../../services/api";
import type {
  ProductCardDetailSettings,
  ProductCardSettings,
} from "../../../services/storeSettings";
import type {
  WishlistProduct,
  WishlistProductVariant,
} from "../../../services/wishlist";
import { useStoreSettings } from "../../../hooks/useStoreSettings";
import {
  calculateProductPrice,
  calculateVatAmount,
} from "../../../utils/price";

/**
 * پیش‌نمایش زندهٔ «کارت محصول» در پنل.
 *
 * سه قاعده‌ای که این کامپوننت رعایت می‌کند:
 * ۱) کارت‌ها همان کامپوننت واقعی سایت (`ProductCard`) با «تنظیمات جایگزین»
 *    فرمِ ذخیره‌نشده‌اند؛ هیچ مارک‌آپ دستی از کارت این‌جا نیست.
 * ۲) چیدمان و عرض هم همان کلاس‌های صفحه‌های واقعی است (شبکهٔ صفحهٔ محصولات،
 *    شبکهٔ صفحهٔ اول و ریل افقی) تا کارت‌ها دقیقاً به اندازهٔ سایت دیده شوند.
 * ۳) ردیف قیمت صفحهٔ محصول از `ProductPriceSummary` می‌آید — همان کامپوننتی
 *    که `pages/ProductDetail.tsx` رندر می‌کند — و برای دیدن بقیهٔ صفحه (گالری
 *    تصویر، تنوع‌ها، ویژگی‌ها) فقط یک دکمهٔ لینک به `/product/{slug}` در تب
 *    جدید هست. نسخهٔ ۱.۶۴ این صفحه را با iframe کامل نشان می‌داد؛ به‌دلیل
 *    سنگینی و کلیک‌های واقعی داخل فریم (۱.۶۵) برگشت خورد.
 *
 * محصول‌ها از API عمومی `GET /products` می‌آیند تا دادهٔ واقعی دیده شود؛ اگر
 * API در دسترس نباشد (یا مدیر بخواهد حالت‌های خاص را ببیند) «دادهٔ آزمایشی»
 * جای آن را می‌گیرد و همهٔ فیلدهایش از همین فرم قابل ویرایش است.
 */

type PreviewTabKey = ProductCardVariant | "detail";

interface PreviewTab {
  key: PreviewTabKey;
  label: string;
  hint: string;
}

const PREVIEW_TABS: PreviewTab[] = [
  {
    key: "grid",
    label: "صفحهٔ محصولات",
    hint: "همین چیدمان در فهرست محصولات، دسته‌بندی‌ها، نتایج جست‌وجو و «محصولات مشابه» پایین صفحهٔ محصول هم استفاده می‌شود.",
  },
  {
    key: "home",
    label: "صفحهٔ اصلی",
    hint: "کارت‌های بزرگ‌تر صفحهٔ اول با نشان «انتخاب ویژه»؛ همان عرض واقعی شبکهٔ صفحهٔ اصلی.",
  },
  {
    key: "rail",
    label: "ریل افقی",
    hint: "کارت‌های کوتاه کاروسل افقی صفحهٔ اول؛ در دسکتاپ چهار کارت در دید است.",
  },
  {
    key: "detail",
    label: "صفحهٔ محصول",
    hint: "جعبهٔ قیمت و خرید صفحهٔ اختصاصی محصول — عیناً همان چیزی که مشتری می‌بیند؛ برای دیدن گالری تصویر و بقیهٔ صفحه، دکمهٔ «دیدن صفحهٔ کامل محصول» را بزنید.",
  },
];

/** تعداد کارتی که در هر تب رندر می‌شود تا چیدمان واقعی دیده شود. */
const CARDS_PER_TAB: Record<ProductCardVariant, number> = {
  grid: 6,
  home: 4,
  rail: 4,
};

/**
 * ظرف واقعی هر محل نمایش؛ کلاس‌ها عیناً از صفحات سایت کپی شده‌اند:
 * - صفحهٔ محصولات: `grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3`
 * - صفحهٔ اصلی: `grid grid-cols-2 items-stretch gap-3 sm:gap-6 lg:grid-cols-4`
 * - ریل افقی: `grid-flow-col … auto-cols-[70%] sm:auto-cols-[44%]
 *   lg:auto-cols-[calc((100%-3rem)/4)]`
 */
function PreviewCanvas({
  variant,
  children,
}: {
  variant: ProductCardVariant;
  children: ReactNode;
}) {
  if (variant === "home") {
    return (
      <div className="grid grid-cols-2 items-stretch gap-3 sm:gap-6 lg:grid-cols-4">
        {children}
      </div>
    );
  }

  if (variant === "rail") {
    return (
      <div
        className="
          grid grid-flow-col grid-rows-1 items-stretch
          auto-cols-[70%] gap-3 overflow-x-auto scroll-smooth
          snap-x snap-mandatory pb-2 pt-2
          sm:auto-cols-[44%] sm:gap-4
          lg:auto-cols-[calc((100%-3rem)/4)]
          [scrollbar-width:none] [&::-webkit-scrollbar]:hidden
        "
      >
        {children}
      </div>
    );
  }

  return (
    <div className="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3">
      {children}
    </div>
  );
}

/** دادهٔ آزمایشی کارت؛ همهٔ فیلدهای مؤثر بر ظاهر کارت قابل ویرایش‌اند. */
interface SampleData {
  name: string;
  price: string;
  comparePrice: string;
  discountPercent: string;
  stock: string;
  description: string;
  category: string;
  sizes: string;
  taxable: boolean;
}

const DEFAULT_SAMPLE: SampleData = {
  name: "محصول نمونه",
  price: "480000",
  comparePrice: "600000",
  discountPercent: "20",
  stock: "12",
  description: "توضیح کوتاه نمونه برای دیدن چینش کارت.",
  category: "دستهٔ نمونه",
  sizes: "S, M, L, XL",
  taxable: true,
};

/** متن عددی فارسی/لاتین را به عدد تبدیل می‌کند؛ ورودی نامعتبر صفر می‌شود. */
function numberOrZero(value: string): number {
  const cleaned = value
    .replace(/[۰-۹]/g, (digit) => String("۰۱۲۳۴۵۶۷۸۹".indexOf(digit)))
    .replace(/[^\d.]/g, "");

  const parsed = Number(cleaned);

  return Number.isFinite(parsed) ? parsed : 0;
}

function parseSizes(value: string): string[] {
  return value
    .split(/[,،]/)
    .map((size) => size.trim())
    .filter((size) => size.length > 0);
}

/**
 * چهار کارت آزمایشی از یک داده ساخته می‌شود تا حالت‌های مؤثر بر کارت یک‌جا دیده
 * شوند: تخفیف‌دار، بدون تخفیف، ناموجود و بدون ارزش افزوده.
 */
function buildSampleProducts(data: SampleData): WishlistProduct[] {
  const price = numberOrZero(data.price);
  const comparePrice = numberOrZero(data.comparePrice);
  const discountPercent = Math.min(numberOrZero(data.discountPercent), 90);
  const stock = numberOrZero(data.stock);
  const sizes = parseSizes(data.sizes);

  const variantsFor = (sizeStock: number): WishlistProductVariant[] =>
    sizes.map((size, index) => ({
      id: index + 1,
      name: size,
      size,
      stock: sizeStock,
      is_active: true,
    }));

  const description = data.description.trim();

  const base = {
    price,
    compare_price: comparePrice > 0 ? comparePrice : null,
    discount_percent: discountPercent > 0 ? discountPercent : null,
    short_description: description === "" ? null : description,
    thumbnail: null,
    images: [],
    category: data.category.trim()
      ? { id: 0, name: data.category.trim(), slug: "card-preview-category" }
      : null,
    brand: null,
  };

  const name = data.name.trim() === "" ? "محصول نمونه" : data.name.trim();

  return [
    {
      id: -1,
      slug: "card-preview-sample",
      name,
      stock,
      is_taxable: data.taxable,
      variants: variantsFor(stock),
      ...base,
    },
    {
      id: -2,
      slug: "card-preview-sample-no-discount",
      name: `${name} — بدون تخفیف`,
      stock,
      is_taxable: data.taxable,
      variants: variantsFor(stock),
      ...base,
      compare_price: null,
      discount_percent: null,
    },
    {
      id: -3,
      slug: "card-preview-sample-sold-out",
      name: `${name} — ناموجود`,
      stock: 0,
      is_taxable: data.taxable,
      variants: variantsFor(0),
      ...base,
    },
    {
      id: -4,
      slug: "card-preview-sample-no-vat",
      name: `${name} — بدون ارزش افزوده`,
      stock,
      is_taxable: false,
      variants: variantsFor(stock),
      ...base,
    },
  ];
}

const FALLBACK_PRODUCT: WishlistProduct = buildSampleProducts(DEFAULT_SAMPLE)[0];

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
 * جعبهٔ «قیمت و خرید» صفحهٔ اختصاصی محصول، با همان مارک‌آپ و کلاس‌های
 * `pages/ProductDetail.tsx`؛ ردیف قیمت از `ProductPriceSummary` می‌آید تا این
 * پیش‌نمایش با صفحهٔ واقعی یکسان بماند.
 *
 * فقط همان چیزی ساخته می‌شود که تنظیمات این گروه کنترل می‌کند (ردیف قیمت)؛
 * بقیهٔ صفحه (گالری تصویر، برند، تنوع‌ها، ویژگی‌ها) عمداً بازسازی نمی‌شود و
 * دکمهٔ «دیدن صفحهٔ کامل محصول» آن را در تب جدید باز می‌کند.
 */
function DetailPricePreview({
  product,
  settings,
  usingSample,
}: {
  product: WishlistProduct;
  settings: ProductCardDetailSettings;
  usingSample: boolean;
}) {
  const { vat_enabled, vat_percent } = useStoreSettings();
  const vatPercent = vat_enabled
    ? Math.min(Math.max(Number(vat_percent) || 0, 0), 100)
    : 0;

  const { originalPrice, discountPercent, discountAmount, finalPrice, hasDiscount } =
    calculateProductPrice(product.price, product.discount_percent ?? undefined);

  const vatAmount = calculateVatAmount(finalPrice, vatPercent);
  const showVat = vatPercent > 0 && vatAmount > 0 && Boolean(product.is_taxable);

  return (
    <div className="mx-auto w-full max-w-[420px]">
      {settings.price ? (
        <>
          <h4 className="line-clamp-1 text-sm font-black text-ink">
            {product.name}
          </h4>

          <div className="mt-2 rounded-2xl border border-line bg-cream px-3.5 py-3">
            <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted">
              <span className="inline-flex items-center gap-1.5">
                <ShieldCheck size={13} className="text-stock" aria-hidden="true" />
                گارانتی اصالت و سلامت فیزیکی کالا
              </span>

              {product.stock > 0 && (
                <span className="font-bold text-stock-700">
                  {product.stock.toLocaleString("fa-IR")} عدد باقی مانده
                </span>
              )}
            </div>

            <ProductPriceSummary
              finalPrice={finalPrice}
              originalPrice={originalPrice}
              discountPercent={discountPercent}
              discountAmount={discountAmount}
              hasDiscount={hasDiscount}
              vatPercent={vatPercent}
              vatAmount={vatAmount}
              showVat={showVat}
              settings={settings}
            />
          </div>
        </>
      ) : (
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
      )}

      {usingSample ? (
        <p className="admin-help mt-2 text-center">
          دادهٔ آزمایشی محصول واقعی ندارد؛ برای دیدن صفحهٔ کامل، یک محصول واقعی
          انتخاب کنید.
        </p>
      ) : (
        <a
          href={`/product/${product.slug}`}
          target="_blank"
          rel="noreferrer"
          className="admin-btn admin-btn-sm mt-2 w-full justify-center"
        >
          دیدن صفحهٔ کامل محصول در تب جدید
        </a>
      )}
    </div>
  );
}

/** یک فیلد متنی دادهٔ آزمایشی؛ برچسب‌ها با برچسب سوییچ‌ها یکی نیستند. */
function SampleField({
  id,
  label,
  value,
  onChange,
  numeric = false,
}: {
  id: string;
  label: string;
  value: string;
  onChange: (value: string) => void;
  numeric?: boolean;
}) {
  return (
    <div className="admin-field">
      <label className="admin-label" htmlFor={id}>
        {label}
      </label>
      <input
        id={id}
        type="text"
        inputMode={numeric ? "numeric" : "text"}
        className="admin-input"
        value={value}
        onChange={(event) => onChange(event.target.value)}
      />
    </div>
  );
}

/**
 * ویرایش کامل دادهٔ نمونه: مدیر می‌تواند قیمت، تخفیف، موجودی، سایزها و متن کارت
 * را عوض کند و نتیجهٔ همان داده را روی کارت‌های واقعی ببیند. ویرایش هر فیلد،
 * حالت «دادهٔ آزمایشی» را روشن می‌کند تا تغییر فوراً دیده شود.
 */
function SampleDataPanel({
  data,
  active,
  onChange,
  onToggle,
}: {
  data: SampleData;
  active: boolean;
  onChange: (patch: Partial<SampleData>) => void;
  onToggle: (active: boolean) => void;
}) {
  return (
    <details className="mt-3 rounded-xl border border-line bg-cream p-3">
      <summary className="cursor-pointer text-xs font-black text-ink">
        دادهٔ آزمایشی کارت (قیمت، تخفیف، موجودی، سایز و متن‌ها)
      </summary>

      <p className="admin-help mt-1">
        برای دیدن خط «صرفه‌جویی» و «ارزش افزوده» و حالت ناموجود، این داده را
        ویرایش کنید. چهار کارت ساخته می‌شود: تخفیف‌دار، بدون تخفیف، ناموجود و
        بدون ارزش افزوده.
      </p>

      <label className="admin-checkbox mt-2">
        <input
          type="checkbox"
          checked={active}
          onChange={(event) => onToggle(event.target.checked)}
        />
        نمایش دادهٔ آزمایشی به‌جای محصولات واقعی
      </label>

      <div className="admin-form-grid mt-2">
        <SampleField
          id="card-sample-name"
          label="نام محصول آزمایشی"
          value={data.name}
          onChange={(value) => onChange({ name: value })}
        />
        <SampleField
          id="card-sample-price"
          label="قیمت آزمایشی (تومان)"
          value={data.price}
          numeric
          onChange={(value) => onChange({ price: value })}
        />
        <SampleField
          id="card-sample-compare"
          label="قیمت قبل از تخفیف (تومان)"
          value={data.comparePrice}
          numeric
          onChange={(value) => onChange({ comparePrice: value })}
        />
        <SampleField
          id="card-sample-discount"
          label="درصد تخفیف آزمایشی"
          value={data.discountPercent}
          numeric
          onChange={(value) => onChange({ discountPercent: value })}
        />
        <SampleField
          id="card-sample-stock"
          label="موجودی آزمایشی"
          value={data.stock}
          numeric
          onChange={(value) => onChange({ stock: value })}
        />
        <SampleField
          id="card-sample-category"
          label="دسته‌بندی آزمایشی"
          value={data.category}
          onChange={(value) => onChange({ category: value })}
        />
        <SampleField
          id="card-sample-sizes"
          label="سایزهای آزمایشی (با ویرگول)"
          value={data.sizes}
          onChange={(value) => onChange({ sizes: value })}
        />
        <SampleField
          id="card-sample-description"
          label="توضیح کوتاه آزمایشی"
          value={data.description}
          onChange={(value) => onChange({ description: value })}
        />

        <div className="admin-field">
          <label className="admin-checkbox" htmlFor="card-sample-taxable">
            <input
              id="card-sample-taxable"
              type="checkbox"
              checked={data.taxable}
              onChange={(event) => onChange({ taxable: event.target.checked })}
            />
            مشمول ارزش افزوده
          </label>
          <span className="admin-help">
            برای دیدن خط ارزش افزوده، مالیات باید در «تنظیمات فروشگاه» فعال باشد.
          </span>
        </div>
      </div>
    </details>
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
  const [loadingProducts, setLoadingProducts] = useState(true);
  const [loadingSlug, setLoadingSlug] = useState(false);
  const [error, setError] = useState("");
  const [sampleMode, setSampleMode] = useState(false);
  const [sample, setSample] = useState<SampleData>(DEFAULT_SAMPLE);

  const sampleProducts = useMemo(() => buildSampleProducts(sample), [sample]);

  useEffect(() => {
    let active = true;

    const load = async () => {
      try {
        const response = await api.get("/products", {
          params: { per_page: 12 },
        });
        const list = readProductList(response.data);

        if (!active) return;

        setProducts(list);
        setSelectedSlug(list[0]?.slug ?? "");
      } catch {
        if (active) {
          setError(
            "فهرست محصولات برای پیش‌نمایش دریافت نشد؛ چهار کارت با دادهٔ آزمایشی نمایش داده می‌شود.",
          );
        }
      } finally {
        if (active) setLoadingProducts(false);
      }
    };

    void load();

    return () => {
      active = false;
    };
  }, []);

  /* بدون محصول واقعی (یا در حالت آزمایشی) همان دادهٔ نمونه مبنا است. */
  const usingSample = sampleMode || products.length === 0;
  const pool = usingSample ? sampleProducts : products;
  const cardVariant: ProductCardVariant = variant === "detail" ? "grid" : variant;
  const visibleCards = pool.slice(0, CARDS_PER_TAB[cardVariant]);
  const activeTab =
    PREVIEW_TABS.find((tab) => tab.key === variant) ?? PREVIEW_TABS[0];
  const selected =
    pool.find((item) => item.slug === selectedSlug) ??
    pool[0] ??
    FALLBACK_PRODUCT;

  /** ویرایش دادهٔ نمونه، حالت آزمایشی را روشن می‌کند تا نتیجه فوراً دیده شود. */
  function applySample(patch: Partial<SampleData>) {
    setSample((current) => ({ ...current, ...patch }));
    setSampleMode(true);
    setSelectedSlug("card-preview-sample");
    setError("");
  }

  function toggleSampleMode(next: boolean) {
    setSampleMode(next);
    setSelectedSlug(next ? "card-preview-sample" : (products[0]?.slug ?? ""));
    setError("");
  }

  /**
   * مدیر می‌تواند اسلاگ دقیق محصولی را که در `/product/{slug}` می‌بیند وارد
   * کند؛ اگر آن محصول در فهرست اول نبود، همان‌جا از API گرفته می‌شود.
   */
  async function loadBySlug() {
    const wanted = slug.trim();

    if (!wanted || loadingSlug) return;

    const existing = products.find((item) => item.slug === wanted);

    if (existing) {
      setSampleMode(false);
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
      setSampleMode(false);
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
    <div
      id="card-preview"
      className="rounded-xl border border-line bg-surface p-3 sm:p-4"
      aria-labelledby="card-preview-title"
    >
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h3 className="text-sm font-black text-ink" id="card-preview-title">
          پیش‌نمایش زنده (اندازهٔ واقعی سایت)
        </h3>
        <span className="rounded-full bg-cream px-2 py-0.5 text-[11px] font-bold text-muted ring-1 ring-line">
          بدون ذخیره هم به‌روز می‌شود
        </span>
      </div>

      <p className="admin-help mt-1">
        کارت‌ها با همان کامپوننت و همان چیدمان صفحه‌های سایت رندر می‌شوند تا عرض و
        ارتفاع، دقیقاً مثل فروشگاه باشد. تغییر هر سوییچ یا متن دکمه، همین‌جا و پیش
        از ذخیره دیده می‌شود. لینک‌های کارت غیرفعال‌اند؛ دکمه‌های قلب و نمایش سریع
        کار می‌کنند.
      </p>

      <div
        role="tablist"
        aria-label="محل نمایش کارت"
        className="mt-3 flex flex-wrap gap-1 rounded-lg bg-cream p-1"
      >
        {PREVIEW_TABS.map((tab) => (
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

      {variant === "detail" && (
        <div className="mt-3">
          <label className="admin-label" htmlFor="card-preview-product">
            محصولی که در صفحهٔ محصول دیده می‌شود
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
            {pool.map((item) => (
              <option key={item.id} value={item.slug}>
                {item.name}
              </option>
            ))}
          </select>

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
        </div>
      )}


      {/*
        بوم پیش‌نمایش: پس‌زمینهٔ کرم مثل فروشگاه، بدون محدودکردن عرض (قبلاً یک
        ستون ۳۲۰ پیکسلی کارت‌ها را کوچک و ناقص نشان می‌داد).
      */}
      <div
        className="mt-3 rounded-2xl bg-cream p-3 sm:p-4"
        /* در تب «صفحهٔ محصول» لینک «دیدن صفحهٔ کامل» باید کار کند. */
        onClickCapture={variant === "detail" ? undefined : blockLinkNavigation}
      >
        {variant === "detail" ? (
          <DetailPricePreview
            product={selected}
            settings={settings.detail}
            usingSample={usingSample}
          />
        ) : (
          <PreviewCanvas variant={cardVariant}>
            {visibleCards.map((item) => (
              <ProductCard
                key={item.id}
                product={item}
                variant={cardVariant}
                settingsOverride={settings}
              />
            ))}
          </PreviewCanvas>
        )}
      </div>

      <p className="admin-help mt-2">{activeTab.hint}</p>

      {variant !== "detail" ? (
        <p className="admin-help mt-1">
          برای دیدن پنجرهٔ «نمایش سریع» با همین تنظیمات ذخیره‌نشده، دکمهٔ چشم روی
          کارت پیش‌نمایش را بزنید.
        </p>
      ) : (
        <p className="admin-help mt-1">
          متن گارانتی و موجودی بخشی از جعبهٔ خرید صفحهٔ محصول است و با تنظیمات
          کارت کنترل نمی‌شود؛ این تب فقط ردیف قیمت را نشان می‌دهد و بقیهٔ صفحه را
          دکمهٔ «دیدن صفحهٔ کامل محصول» در تب جدید باز می‌کند.
        </p>
      )}

      {error && (
        <p className="admin-help mt-2" role="status">
          {error}
        </p>
      )}

      {!loadingProducts && !usingSample && variant !== "detail" && (
        <p className="admin-help mt-1">
          {visibleCards.length.toLocaleString("fa-IR")} محصول واقعی از فروشگاه
          نمایش داده می‌شود.
        </p>
      )}

      <SampleDataPanel
        data={sample}
        active={sampleMode}
        onChange={applySample}
        onToggle={toggleSampleMode}
      />
    </div>
  );
}

export default AdminProductCardSettingsPreview;

