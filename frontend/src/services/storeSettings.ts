import api from "./api";
import { STORAGE_KEYS } from "../utils/storageKeys";

/**
 * تنظیمات عمومی فروشگاه با همان الگوی کش دسته‌بندی‌ها:
 * حافظه → localStorage → درخواست شبکه با حالت stale-while-revalidate.
 * فوتر، صفحهٔ پرداخت و صفحهٔ محصولات از این مقادیر استفاده می‌کنند تا
 * اطلاعات تماس، هزینه ارسال و مالیات از پنل مدیران قابل ویرایش باشند.
 */
/**
 * تنظیمات «چه اطلاعاتی روی کارت محصول نمایش داده شود».
 *
 * سه محل نمایش، سه ست مستقل دارند: صفحهٔ محصولات (`grid`)، صفحهٔ اول (`home`)
 * و ریل افقی (`rail`)؛ مودال نمایش سریع هم ست خودش را دارد. مقدار هر سوییچ
 * `boolean` و برچسب دکمهٔ پایین کارت متن کوتاه است.
 */
export interface ProductCardGridSettings {
  category: boolean;
  description: boolean;
  sizes: boolean;
  price: boolean;
  /** خط «X تومان صرفه‌جویی» (فقط وقتی تخفیف دارد). */
  savings: boolean;
  /** خط «ارزش افزوده (٪): مبلغ». */
  vat: boolean;
  stock: boolean;
  stock_count: boolean;
  discount_badge: boolean;
  wishlist: boolean;
  quick_view: boolean;
  cta_label: string;
}

export interface ProductCardHomeSettings {
  badge: boolean;
  description: boolean;
  sizes: boolean;
  price: boolean;
  savings: boolean;
  vat: boolean;
  wishlist: boolean;
  quick_view: boolean;
  cta_label: string;
}

export interface ProductCardRailSettings {
  discount_badge: boolean;
  price: boolean;
  savings: boolean;
  /** پیش‌فرض خاموش است تا ریل مثل امروز کم‌ارتفاع بماند. */
  vat: boolean;
  stock: boolean;
  wishlist: boolean;
  quick_view: boolean;
  cta_label: string;
}

/** ردیف قیمت صفحهٔ اختصاصی هر محصول (`/product/{slug}`). */
export interface ProductCardDetailSettings {
  price: boolean;
  savings: boolean;
  vat: boolean;
}

export interface QuickViewSettings {
  brand: boolean;
  description: boolean;
  sizes: boolean;
  stock: boolean;
  discount_badge: boolean;
}

export interface ProductCardSettings {
  grid: ProductCardGridSettings;
  home: ProductCardHomeSettings;
  rail: ProductCardRailSettings;
  quick_view: QuickViewSettings;
  detail: ProductCardDetailSettings;
}

/** حداکثر طول برچسب دکمهٔ کارت (هم‌راستا با StoreSetting::PRODUCT_CARD_LABEL_MAX). */
export const PRODUCT_CARD_LABEL_MAX = 40;

/** پیش‌فرض‌ها = رفتار فعلی سایت، تا فعال‌شدن قابلیت ظاهر را عوض نکند. */
export const DEFAULT_PRODUCT_CARD_SETTINGS: ProductCardSettings = {
  grid: {
    category: true,
    description: true,
    sizes: true,
    price: true,
    savings: true,
    vat: true,
    stock: true,
    stock_count: true,
    discount_badge: true,
    wishlist: true,
    quick_view: true,
    cta_label: "مشاهده محصول",
  },
  home: {
    badge: true,
    description: true,
    sizes: true,
    price: true,
    savings: true,
    vat: true,
    wishlist: true,
    quick_view: true,
    cta_label: "مشاهده محصول",
  },
  rail: {
    discount_badge: true,
    price: true,
    savings: true,
    // رفتار امروز ریل: خط ارزش افزوده ندارد.
    vat: false,
    stock: true,
    wishlist: true,
    quick_view: true,
    cta_label: "مشاهده محصول",
  },
  quick_view: {
    brand: true,
    description: true,
    sizes: true,
    stock: true,
    discount_badge: true,
  },
  detail: {
    price: true,
    savings: true,
    vat: true,
  },
};

/**
 * تنظیمات کارت محصول را از پاسخ سرور یا کش قدیمی می‌سازد.
 *
 * هر کلید غایب/نامعتبر به پیش‌فرض خودش برمی‌گردد؛ پس کش قدیمیِ
 * localStorage (بدون این کلید) رفتار قبلی سایت را حفظ می‌کند.
 */
export function normalizeProductCardSettings(raw: unknown): ProductCardSettings {
  let value: unknown = raw;

  if (typeof raw === "string") {
    try {
      value = JSON.parse(raw) as unknown;
    } catch {
      value = null;
    }
  }

  const source = (
    value && typeof value === "object" ? value : {}
  ) as Record<string, unknown>;

  const group = (name: string): Record<string, unknown> => {
    const entry = source[name];
    return entry && typeof entry === "object"
      ? (entry as Record<string, unknown>)
      : {};
  };

  const flag = (
    saved: Record<string, unknown>,
    key: string,
    fallback: boolean,
  ): boolean => {
    const value = saved[key];

    if (typeof value === "boolean") return value;
    // سرور PHP ممکن است بولین را ۰/۱ بفرستد؛ هر دو را بپذیر.
    if (value === 1 || value === "1") return true;
    if (value === 0 || value === "0") return false;

    return fallback;
  };

  const label = (
    saved: Record<string, unknown>,
    fallback: string,
  ): string => {
    const text = typeof saved.cta_label === "string" ? saved.cta_label.trim() : "";
    return text !== "" ? text.slice(0, PRODUCT_CARD_LABEL_MAX) : fallback;
  };

  const grid = group("grid");
  const home = group("home");
  const rail = group("rail");
  const quickView = group("quick_view");
  const detail = group("detail");

  return {
    grid: {
      category: flag(grid, "category", true),
      description: flag(grid, "description", true),
      sizes: flag(grid, "sizes", true),
      price: flag(grid, "price", true),
      savings: flag(grid, "savings", true),
      vat: flag(grid, "vat", true),
      stock: flag(grid, "stock", true),
      stock_count: flag(grid, "stock_count", true),
      discount_badge: flag(grid, "discount_badge", true),
      wishlist: flag(grid, "wishlist", true),
      quick_view: flag(grid, "quick_view", true),
      cta_label: label(grid, DEFAULT_PRODUCT_CARD_SETTINGS.grid.cta_label),
    },
    home: {
      badge: flag(home, "badge", true),
      description: flag(home, "description", true),
      sizes: flag(home, "sizes", true),
      price: flag(home, "price", true),
      savings: flag(home, "savings", true),
      vat: flag(home, "vat", true),
      wishlist: flag(home, "wishlist", true),
      quick_view: flag(home, "quick_view", true),
      cta_label: label(home, DEFAULT_PRODUCT_CARD_SETTINGS.home.cta_label),
    },
    rail: {
      discount_badge: flag(rail, "discount_badge", true),
      price: flag(rail, "price", true),
      savings: flag(rail, "savings", true),
      // پیش‌فرض ریل «خاموش» است؛ کش قدیمی بدون این کلید هم همین را می‌گیرد.
      vat: flag(rail, "vat", false),
      stock: flag(rail, "stock", true),
      wishlist: flag(rail, "wishlist", true),
      quick_view: flag(rail, "quick_view", true),
      cta_label: label(rail, DEFAULT_PRODUCT_CARD_SETTINGS.rail.cta_label),
    },
    quick_view: {
      brand: flag(quickView, "brand", true),
      description: flag(quickView, "description", true),
      sizes: flag(quickView, "sizes", true),
      stock: flag(quickView, "stock", true),
      discount_badge: flag(quickView, "discount_badge", true),
    },
    detail: {
      price: flag(detail, "price", true),
      savings: flag(detail, "savings", true),
      vat: flag(detail, "vat", true),
    },
  };
}

export interface StorefrontSettings {
  store_name: string;
  store_slogan: string;
  store_phone: string;
  store_mobile: string;
  store_email: string;
  store_address: string;
  store_working_hours: string;
  store_instagram: string;
  store_telegram: string;
  store_whatsapp: string;
  support_note: string;
  shipping_note: string;
  return_policy_days: number;
  vat_enabled: boolean;
  vat_percent: number;
  shipping_cost: number;
  free_shipping_enabled: boolean;
  free_shipping_threshold: number;
  /** سقف مبلغ سفارش «پرداخت در محل» به تومان (۰ = بدون سقف). */
  cod_max_total: number;
  /** کارمزد «پرداخت در محل» به تومان (۰ = بدون کارمزد). */
  cod_fee: number;
  /**
   * آیا پرداخت آنلاین در این نصب فعال است؟ در production بدون درگاه واقعی
   * سرور `false` می‌فرستد؛ چک‌اوت آن‌گاه گزینهٔ آنلاین را غیرفعال و
   * «پرداخت در محل» را پیش‌فرض می‌کند.
   */
  payment_online_enabled: boolean;
  /**
   * تصویر پشت کارت‌های «دسته‌بندی محصولات» صفحهٔ اول (slug → مسیر فایل روی
   * دیسک بک‌اند). اسلاگی که در نقشه نباشد یعنی کارت همان شکل سادهٔ قبلی
   * (بدون عکس) نمایش داده شود.
   */
  home_category_cards: Record<string, string>;
  /**
   * تنظیمات نمایش اطلاعات کارت محصول به تفکیک محل نمایش. با
   * `normalizeProductCardSettings` پر می‌شود تا کش قدیمی هم بی‌خطر باشد.
   */
  product_card: ProductCardSettings;
}

export const DEFAULT_STOREFRONT_SETTINGS: StorefrontSettings = {
  store_name: "بهرنگ شاپ",
  store_slogan: "فروشگاه آنلاین لباس زیر با تمرکز بر کیفیت و راحتی",
  store_phone: "",
  store_mobile: "",
  store_email: "",
  store_address: "",
  store_working_hours: "",
  store_instagram: "",
  store_telegram: "",
  store_whatsapp: "",
  support_note: "همراه شما در مسیر خرید",
  shipping_note: "",
  return_policy_days: 7,
  vat_enabled: false,
  vat_percent: 0,
  shipping_cost: 0,
  free_shipping_enabled: false,
  free_shipping_threshold: 0,
  cod_max_total: 0,
  cod_fee: 0,
  // تا پیش از رسیدن پاسخ سرور، رفتار قبلی (فعال بودن آنلاین) حفظ می‌شود.
  payment_online_enabled: true,
  home_category_cards: {},
  product_card: DEFAULT_PRODUCT_CARD_SETTINGS,
};

interface SettingsCache {
  data: StorefrontSettings;
  savedAt: number;
}

const CACHE_TTL = 6 * 60 * 60 * 1000;
const REVALIDATE_AFTER = 5 * 60 * 1000;

let memoryCache: SettingsCache | null = null;
let inFlightRequest: Promise<StorefrontSettings> | null = null;

const listeners = new Set<(settings: StorefrontSettings) => void>();

function normalize(raw: unknown): StorefrontSettings {
  const source = (raw ?? {}) as Partial<Record<keyof StorefrontSettings, unknown>>;

  const text = (value: unknown, fallback: string) =>
    typeof value === "string" && value.trim() !== "" ? value : fallback;

  const number = (value: unknown, fallback = 0) => {
    const parsed = Number(value);
    return Number.isFinite(parsed) && parsed >= 0 ? parsed : fallback;
  };

  const cardImages: Record<string, string> = {};

  /*
   * تصویر کارت‌های دستهٔ صفحهٔ اول: سرور نقشه را به‌شکل شیء می‌فرستد، اما کش
   * قدیمیِ localStorage ممکن است همان JSON خام (رشته) را داشته باشد؛ هر دو
   * حالت پذیرفته می‌شود و کلید نامعتبر نادیده گرفته می‌شود.
   */
  const rawCards: unknown = source.home_category_cards;
  let decodedCards: unknown = rawCards;

  if (typeof rawCards === "string") {
    try {
      decodedCards = JSON.parse(rawCards) as unknown;
    } catch {
      decodedCards = null;
    }
  }

  if (decodedCards && typeof decodedCards === "object") {
    for (const [slug, value] of Object.entries(
      decodedCards as Record<string, unknown>,
    )) {
      if (typeof value === "string" && value.trim() !== "") {
        cardImages[slug] = value.trim();
      }
    }
  }

  return {
    store_name: text(source.store_name, DEFAULT_STOREFRONT_SETTINGS.store_name),
    store_slogan: text(
      source.store_slogan,
      DEFAULT_STOREFRONT_SETTINGS.store_slogan,
    ),
    store_phone: text(source.store_phone, ""),
    store_mobile: text(source.store_mobile, ""),
    store_email: text(source.store_email, ""),
    store_address: text(source.store_address, ""),
    store_working_hours: text(source.store_working_hours, ""),
    store_instagram: text(source.store_instagram, ""),
    store_telegram: text(source.store_telegram, ""),
    store_whatsapp: text(source.store_whatsapp, ""),
    support_note: text(
      source.support_note,
      DEFAULT_STOREFRONT_SETTINGS.support_note,
    ),
    shipping_note: text(source.shipping_note, ""),
    return_policy_days: number(source.return_policy_days, 7),
    vat_enabled: source.vat_enabled === true,
    vat_percent: Math.min(number(source.vat_percent), 100),
    shipping_cost: number(source.shipping_cost),
    free_shipping_enabled: source.free_shipping_enabled === true,
    free_shipping_threshold: number(source.free_shipping_threshold),
    cod_max_total: number(source.cod_max_total),
    cod_fee: number(source.cod_fee),
    // فقط `false` صریح یعنی خاموش؛ کش قدیمی بدون این کلید رفتار قبلی را دارد.
    payment_online_enabled: source.payment_online_enabled !== false,
    home_category_cards: cardImages,
    product_card: normalizeProductCardSettings(source.product_card),
  };
}

function readStoredCache(): SettingsCache | null {
  if (typeof window === "undefined") return null;

  try {
    const raw = window.localStorage.getItem(STORAGE_KEYS.storefrontSettings);

    if (!raw) return null;

    const parsed = JSON.parse(raw) as SettingsCache;

    if (!parsed?.data || typeof parsed.savedAt !== "number") {
      return null;
    }

    if (Date.now() - parsed.savedAt >= CACHE_TTL) {
      return null;
    }

    return { data: normalize(parsed.data), savedAt: parsed.savedAt };
  } catch {
    return null;
  }
}

function writeStoredCache(cache: SettingsCache): void {
  try {
    window.localStorage.setItem(
      STORAGE_KEYS.storefrontSettings,
      JSON.stringify(cache),
    );
  } catch {
    // در صورت در دسترس نبودن Storage، کش حافظه‌ای کافی است.
  }
}

function notify(settings: StorefrontSettings): void {
  listeners.forEach((listener) => listener(settings));
}

export function readCachedStoreSettings(): StorefrontSettings {
  if (memoryCache) return memoryCache.data;

  const stored = readStoredCache();

  if (stored) {
    memoryCache = stored;
    return stored.data;
  }

  return DEFAULT_STOREFRONT_SETTINGS;
}

export async function fetchStoreSettings(
  force = false,
): Promise<StorefrontSettings> {
  const cached = memoryCache ?? readStoredCache();
  const isFresh =
    cached !== null && Date.now() - cached.savedAt < REVALIDATE_AFTER;

  if (!force && isFresh) {
    return cached.data;
  }

  if (inFlightRequest) {
    return inFlightRequest;
  }

  inFlightRequest = api
    .get("/store-settings")
    .then((response) => {
      const settings = normalize(response.data?.data);
      const cache: SettingsCache = { data: settings, savedAt: Date.now() };

      memoryCache = cache;
      writeStoredCache(cache);
      notify(settings);

      return settings;
    })
    .catch((error) => {
      console.error("Failed to load store settings:", error);

      const fallback = cached?.data ?? DEFAULT_STOREFRONT_SETTINGS;
      memoryCache = memoryCache ?? { data: fallback, savedAt: Date.now() };

      return fallback;
    })
    .finally(() => {
      inFlightRequest = null;
    });

  return inFlightRequest;
}

export function invalidateStoreSettingsCache(): void {
  memoryCache = null;

  try {
    window.localStorage.removeItem(STORAGE_KEYS.storefrontSettings);
  } catch {
    // نادیده گرفتن خطای Storage
  }
}

export function subscribeStoreSettings(
  listener: (settings: StorefrontSettings) => void,
): () => void {
  listeners.add(listener);

  return () => {
    listeners.delete(listener);
  };
}

/**
 * پارامتر آدرسی که پیش‌نمایش پنل به صفحهٔ محصول اضافه می‌کند
 * (`/product/{slug}?card-preview=1`). فقط داخل همان فریم، تنظیمات
 * ذخیره‌نشدهٔ فرمِ پنل روی تنظیمات سایت سوار می‌شود.
 */
export const PRODUCT_CARD_PREVIEW_PARAM = "card-preview";

/**
 * آیا این سند داخل iframe پیش‌نمایش «کارت محصول» رندر شده است؟
 *
 * دو شرط با هم: پارامتر آدرس وجود داشته باشد و سند داخل فریم باشد. بنابراین
 * باز کردن عادی `/product/{slug}?card-preview=1` در تب جدید هم بی‌خطر است و
 * تنظیمات سایت را عوض نمی‌کند (وقتی کلید Storage خالی باشد، همان تنظیمات
 * ذخیره‌شده نمایش داده می‌شود).
 */
export function isProductCardPreviewFrame(): boolean {
  if (typeof window === "undefined" || window.parent === window) {
    return false;
  }

  try {
    return new URLSearchParams(window.location.search).has(
      PRODUCT_CARD_PREVIEW_PARAM,
    );
  } catch {
    return false;
  }
}

/**
 * تنظیمات ذخیره‌نشدهٔ فرم «کارت محصول» را برای فریم پیش‌نمایش می‌خواند.
 * کلید در `STORAGE_KEYS.productCardPreview` است تا دو سند در یک مبدأ با
 * رویداد `storage` هم‌زمان بمانند.
 */
export function readProductCardPreviewSettings(): ProductCardSettings | null {
  try {
    const raw = window.localStorage.getItem(STORAGE_KEYS.productCardPreview);

    return raw === null ? null : normalizeProductCardSettings(raw);
  } catch {
    return null;
  }
}

/**
 * نوشتن (یا با `null` پاک‌کردن) تنظیمات پیش‌نمایش.
 *
 * فقط پنل آن را صدا می‌زند؛ iframe با رویداد `storage` بلافاصله به‌روز می‌شود،
 * پس با هر تغییر سوییچ، صفحهٔ واقعی محصول همان لحظه با تنظیم ذخیره‌نشده دیده
 * می‌شود.
 */
export function writeProductCardPreviewSettings(
  settings: ProductCardSettings | null,
): void {
  try {
    if (settings === null) {
      window.localStorage.removeItem(STORAGE_KEYS.productCardPreview);

      return;
    }

    window.localStorage.setItem(
      STORAGE_KEYS.productCardPreview,
      JSON.stringify(settings),
    );
  } catch {
    // بدون Storage، پیش‌نمایش همان تنظیمات ذخیره‌شدهٔ سایت را نشان می‌دهد.
  }
}

