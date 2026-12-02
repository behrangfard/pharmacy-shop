import { useEffect, useState } from "react";

import { adminApi } from "../../../services/api";
import AdminProductCardSettingsPreview from "./AdminProductCardSettingsPreview";
import {
  DEFAULT_PRODUCT_CARD_SETTINGS,
  PRODUCT_CARD_LABEL_MAX,
  fetchStoreSettings,
  invalidateStoreSettingsCache,
  normalizeProductCardSettings,
  type ProductCardSettings,
} from "../../../services/storeSettings";

type GroupKey = keyof ProductCardSettings;

interface ToggleDefinition {
  key: string;
  label: string;
  help?: string;
  /**
   * کلید سوییچ دیگری در همین گروه که این مورد بدون آن اثری ندارد؛
   * در آن حالت چک‌باکس غیرفعال می‌شود تا تنظیم مرده ثبت نشود.
   */
  dependsOn?: string;
}

interface GroupDefinition {
  key: GroupKey;
  title: string;
  description: string;
  toggles: ToggleDefinition[];
  /** برچسب دکمهٔ پایین کارت برای این محل نمایش قابل ویرایش است. */
  hasCtaLabel?: boolean;
}

/**
 * تعریف فرم بخش «کارت محصول».
 *
 * ترتیب و متن‌ها با بخش «کارت محصول» در APPEARANCE_MAP یکی است تا مدیر بداند
 * هر سوییچ کدام بلوک کارت را خاموش می‌کند.
 */
const GROUPS: GroupDefinition[] = [
  {
    key: "grid",
    title: "صفحهٔ محصولات (شبکهٔ کارت‌ها)",
    description:
      "کارت‌های فهرست محصولات، دسته‌بندی‌ها و نتایج جست‌وجو از این تنظیم‌ها استفاده می‌کنند.",
    toggles: [
      { key: "category", label: "نام دسته‌بندی بالای نام محصول" },
      { key: "description", label: "توضیح کوتاه محصول" },
      { key: "sizes", label: "چیپ سایزهای موجود" },
      {
        key: "price",
        label: "قیمت",
        help: "قیمت نهایی و قیمت قبلی (خط‌خورده) اگر تخفیف داشته باشد.",
      },
      {
        key: "savings",
        label: "مبلغ صرفه‌جویی",
        help: "خط «… تومان صرفه‌جویی» فقط برای محصولات تخفیف‌دار دیده می‌شود.",
        dependsOn: "price",
      },
      {
        key: "vat",
        label: "خط ارزش افزوده",
        help: "«ارزش افزوده (٪): مبلغ» فقط برای کالاهای مشمول مالیات دیده می‌شود.",
        dependsOn: "price",
      },
      {
        key: "stock",
        label: "وضعیت موجودی",
        help: "اگر خاموش شود، ردیف «موجود در انبار» نمایش داده نمی‌شود.",
      },
      {
        key: "stock_count",
        label: "تعداد موجودی کنار وضعیت",
        help: "مثلاً «۱۲ عدد»؛ این عدد فقط وقتی «وضعیت موجودی» روشن باشد دیده می‌شود.",
        dependsOn: "stock",
      },
      { key: "discount_badge", label: "برچسب درصد تخفیف روی تصویر" },
      { key: "wishlist", label: "دکمهٔ علاقه‌مندی (قلب)" },
      { key: "quick_view", label: "دکمهٔ نمایش سریع" },
    ],
    hasCtaLabel: true,
  },
  {
    key: "home",
    title: "صفحهٔ اصلی",
    description:
      "کارت‌های بزرگ‌تر صفحهٔ اول از این تنظیم‌ها استفاده می‌کنند.",
    toggles: [
      { key: "badge", label: "بج «انتخاب ویژه»" },
      { key: "description", label: "توضیح کوتاه محصول" },
      { key: "sizes", label: "چیپ سایزهای موجود" },
      {
        key: "price",
        label: "قیمت",
        help: "قیمت نهایی و قیمت قبلی (خط‌خورده) اگر تخفیف داشته باشد.",
      },
      {
        key: "savings",
        label: "مبلغ صرفه‌جویی",
        dependsOn: "price",
      },
      {
        key: "vat",
        label: "خط ارزش افزوده",
        dependsOn: "price",
      },
      { key: "wishlist", label: "دکمهٔ علاقه‌مندی (قلب)" },
      { key: "quick_view", label: "دکمهٔ نمایش سریع" },
    ],
    hasCtaLabel: true,
  },

  {
    key: "rail",
    title: "ریل افقی (کاروسل صفحهٔ اول)",
    description:
      "کارت‌های کوتاه ریل افقی؛ این کارت‌ها کم‌ارتفاع‌اند و فقط اطلاعات تعیین‌کننده را نشان می‌دهند.",
    toggles: [
      { key: "discount_badge", label: "برچسب درصد تخفیف روی تصویر" },
      {
        key: "price",
        label: "قیمت",
        help: "قیمت نهایی و قیمت قبلی (خط‌خورده) اگر تخفیف داشته باشد.",
      },
      {
        key: "savings",
        label: "مبلغ صرفه‌جویی",
        dependsOn: "price",
      },
      {
        key: "vat",
        label: "خط ارزش افزوده",
        help: "پیش‌فرض ریل خاموش است تا کارت کم‌ارتفاع بماند؛ می‌توانید روشنش کنید.",
        dependsOn: "price",
      },
      { key: "stock", label: "وضعیت موجودی" },
      { key: "wishlist", label: "دکمهٔ علاقه‌مندی (قلب)" },
      { key: "quick_view", label: "دکمهٔ نمایش سریع" },
    ],
    hasCtaLabel: true,
  },
  {
    key: "detail",
    title: "صفحهٔ محصول (کارت اصلی)",
    description:
      "صفحهٔ اختصاصی هر محصول (/product/{slug}) که با کلیک روی کارت باز می‌شود؛ این سوییچ‌ها ردیف قیمت همان صفحه را کنترل می‌کنند. پیش‌نمایش، نمای فشردهٔ همین ردیف است.",
    toggles: [
      {
        key: "price",
        label: "قیمت",
        help: "قیمت نهایی، قیمت قبلی (خط‌خورده) و نشان درصد تخفیف.",
      },
      {
        key: "savings",
        label: "مبلغ صرفه‌جویی",
        help: "خط «… تومان صرفه‌جویی» فقط برای محصولات تخفیف‌دار دیده می‌شود.",
        dependsOn: "price",
      },
      {
        key: "vat",
        label: "خط ارزش افزوده",
        help: "«ارزش افزوده (٪): مبلغ» فقط برای کالاهای مشمول مالیات دیده می‌شود.",
        dependsOn: "price",
      },
    ],
  },
  {
    key: "quick_view",
    title: "پنجرهٔ نمایش سریع محصول",
    description:
      "پنجره‌ای که با دکمهٔ «نمایش سریع» روی کارت باز می‌شود. نام محصول، قیمت و دکمهٔ افزودن به سبد همیشه نمایش داده می‌شوند.",
    toggles: [
      { key: "brand", label: "نام برند" },
      { key: "description", label: "توضیح کوتاه محصول" },
      { key: "sizes", label: "انتخاب سایز" },
      { key: "stock", label: "وضعیت موجودی" },
      { key: "discount_badge", label: "برچسب درصد تخفیف روی تصویر" },
    ],
  },
];

function getErrorMessage(error: unknown): string {
  const fallback = "ذخیرهٔ تنظیمات کارت محصول انجام نشد. لطفاً دوباره تلاش کنید.";

  const response = (
    error as {
      response?: {
        data?: {
          message?: string;
          errors?: Record<string, string[] | string>;
        };
      };
      message?: string;
    }
  )?.response?.data;

  if (response?.errors) {
    const messages = Object.values(response.errors)
      .flatMap((value) => (Array.isArray(value) ? value : [value]))
      .filter((value): value is string => typeof value === "string");

    if (messages.length > 0) {
      return messages[0];
    }
  }

  return response?.message || (error as { message?: string })?.message || fallback;
}

function readFlag(
  settings: ProductCardSettings,
  group: GroupKey,
  key: string,
): boolean {
  return (settings[group] as unknown as Record<string, unknown>)[key] === true;
}

/** شمارش فارسی برای «۳ از ۹ روشن»؛ اعداد لاتین در متن‌های UI نمی‌آید. */
function toFa(value: number): string {
  return value.toLocaleString("fa-IR");
}

function readLabel(settings: ProductCardSettings, group: GroupKey): string {
  const value = (settings[group] as unknown as Record<string, unknown>).cta_label;

  return typeof value === "string" ? value : "";
}

function withGroup(
  current: ProductCardSettings,
  group: GroupKey,
  patch: Record<string, boolean | string>,
): ProductCardSettings {
  return {
    ...current,
    [group]: { ...current[group], ...patch },
  } as ProductCardSettings;
}

/**
 * بخش «کارت محصول» در بخش محصولات پنل مدیریت (صفحهٔ /admin/product-cards).
 *
 * فرم و دکمهٔ ذخیرهٔ مستقل دارد چون endpoint جدا
 * (`PUT /admin/settings/product-card`) و ذخیرهٔ جزئی لازم دارد. بعد از ذخیره،
 * کش تنظیمات فروشگاه پاک می‌شود تا سایت بلافاصله ظاهر تازه را نشان دهد.
 */
function AdminProductCardSettings() {
  const [settings, setSettings] = useState<ProductCardSettings>(
    DEFAULT_PRODUCT_CARD_SETTINGS,
  );
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  /** چیزی تغییر کرده ولی هنوز ذخیره نشده است. */
  const [dirty, setDirty] = useState(false);

  useEffect(() => {
    let active = true;

    const load = async () => {
      setLoading(true);
      setError("");

      try {
        const response = await adminApi.get("/admin/settings/product-card");
        const next = normalizeProductCardSettings(response.data?.data);

        if (active) setSettings(next);
      } catch (err) {
        if (active) setError(getErrorMessage(err));
      } finally {
        if (active) setLoading(false);
      }
    };

    void load();

    return () => {
      active = false;
    };
  }, []);

  function toggle(group: GroupKey, key: string, value: boolean) {
    setSettings((current) => withGroup(current, group, { [key]: value }));
    setDirty(true);
    setSuccess("");
  }

  function changeLabel(group: GroupKey, value: string) {
    setSettings((current) =>
      withGroup(current, group, {
        cta_label: value.slice(0, PRODUCT_CARD_LABEL_MAX),
      }),
    );
    setDirty(true);
    setSuccess("");
  }

  /** پیش‌فرض‌ها فقط در فرم می‌نشینند؛ تا «ذخیره» زده نشود سایتی عوض نمی‌شود. */
  function resetToDefaults() {
    setSettings(DEFAULT_PRODUCT_CARD_SETTINGS);
    setDirty(true);
    setError("");
    setSuccess("");
  }

  async function handleSave() {
    if (saving || !dirty) return;

    setSaving(true);
    setError("");
    setSuccess("");

    try {
      const response = await adminApi.put(
        "/admin/settings/product-card",
        settings,
      );

      setSettings(normalizeProductCardSettings(response.data?.data ?? settings));
      setDirty(false);
      setSuccess(
        response.data?.message ?? "تنظیمات کارت محصول با موفقیت ذخیره شد.",
      );

      // سایت باید بلافاصله کارت‌ها را با تنظیم‌های تازه نشان دهد.
      invalidateStoreSettingsCache();
      void fetchStoreSettings(true);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setSaving(false);
    }
  }

  return (
    <section className="admin-card" aria-labelledby="admin-product-card-title">
      <div className="admin-card-head">
        <div>
          <h2 className="admin-card-title" id="admin-product-card-title">
            کارت محصول
          </h2>
          <p className="admin-card-desc">
            تعیین کنید روی کارت محصول چه اطلاعاتی نمایش داده شود؛ برای صفحهٔ
            محصولات، صفحهٔ اصلی، ریل افقی، صفحهٔ اختصاصی هر محصول و پنجرهٔ نمایش
            سریع جداگانه. قیمت، مبلغ صرفه‌جویی و ارزش افزوده روی هر محل نمایش
            سوییچ مستقل دارد. تغییرات پس از ذخیره بلافاصله در سایت اعمال می‌شود.
            متن اختصاصی هر محصول (عنوان و زیرعنوان روی کارت) در فرم ویرایش همان
            محصول، بخش «متن روی کارت محصول»، تعیین می‌شود. تا ذخیره نکرده‌اید،
            نتیجهٔ هر تغییر را در «پیش‌نمایش زنده» بالای همین صفحه ببینید.
          </p>
        </div>
      </div>

      {error && (
        <div className="admin-alert admin-alert-error" role="alert">
          <span aria-hidden="true">!</span>
          <span>{error}</span>
        </div>
      )}

      {success && (
        <div className="admin-alert admin-alert-success" role="status">
          <span aria-hidden="true">✓</span>
          <span>{success}</span>
        </div>
      )}

      {loading ? (
        <p className="admin-empty">در حال دریافت تنظیمات کارت محصول...</p>
      ) : (
        <div className="mt-4 space-y-4">
          {/*
            پیش‌نمایش زنده: تمام‌عرض و بالای فرم. کارت‌ها با همان کامپوننت و
            چیدمان واقعی سایت رندر می‌شوند تا اندازه و جزئیات دقیقاً همان چیزی
            باشد که مشتری می‌بیند (قبلاً در ستون ۳۲۰ پیکسلی و ناقص دیده می‌شد).
          */}
          <AdminProductCardSettingsPreview settings={settings} />

          {/* فرم تنظیمات؛ زیر پیش‌نمایش، در دو ستون روی نمایشگرهای عریض. */}
          <div className="grid gap-4 xl:grid-cols-2">
          {GROUPS.map((group) => (
            <div
              key={group.key}
              className="rounded-xl border border-line/70 p-3 sm:p-4"
            >
              <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="text-sm font-black text-ink">{group.title}</h3>
                <span className="rounded-full bg-cream px-2 py-0.5 text-[11px] font-bold text-muted ring-1 ring-line">
                  {toFa(
                    group.toggles.filter((item) =>
                      readFlag(settings, group.key, item.key),
                    ).length,
                  )}{" "}
                  از {toFa(group.toggles.length)} مورد روشن
                </span>
              </div>
              <p className="mt-1 text-xs leading-5 text-muted">
                {group.description}
              </p>

              <div className="admin-form-grid mt-3">
                {group.toggles.map((toggleItem) => {
                  const parent = toggleItem.dependsOn
                    ? group.toggles.find(
                        (item) => item.key === toggleItem.dependsOn,
                      )
                    : undefined;
                  const blockedByParent = Boolean(
                    parent &&
                      !readFlag(settings, group.key, toggleItem.dependsOn!),
                  );
                  const helpId = toggleItem.help
                    ? `card-${group.key}-${toggleItem.key}-help`
                    : undefined;

                  return (
                    <div className="admin-field" key={toggleItem.key}>
                      <label
                        className="admin-checkbox"
                        htmlFor={`card-${group.key}-${toggleItem.key}`}
                      >
                        <input
                          id={`card-${group.key}-${toggleItem.key}`}
                          type="checkbox"
                          checked={readFlag(settings, group.key, toggleItem.key)}
                          disabled={saving || blockedByParent}
                          aria-describedby={helpId}
                          onChange={(event) =>
                            toggle(
                              group.key,
                              toggleItem.key,
                              event.target.checked,
                            )
                          }
                        />
                        {toggleItem.label}
                      </label>

                      {toggleItem.help && (
                        <span className="admin-help" id={helpId}>
                          {toggleItem.help}
                        </span>
                      )}

                      {blockedByParent && (
                        <span className="admin-help">
                          برای تغییر این مورد، اول «{parent?.label}» را روشن
                          کنید.
                        </span>
                      )}
                    </div>
                  );
                })}

                {group.hasCtaLabel && (
                  <div className="admin-field">
                    <label
                      className="admin-label"
                      htmlFor={`card-${group.key}-cta`}
                    >
                      متن دکمهٔ پایین کارت
                    </label>
                    <input
                      id={`card-${group.key}-cta`}
                      type="text"
                      className="admin-input"
                      value={readLabel(settings, group.key)}
                      onChange={(event) =>
                        changeLabel(group.key, event.target.value)
                      }
                      maxLength={PRODUCT_CARD_LABEL_MAX}
                      placeholder="مشاهده محصول"
                    />
                    <span className="admin-help">
                      خالی گذاشتن یعنی متن پیش‌فرض «مشاهده محصول» استفاده شود.
                    </span>
                  </div>
                )}
              </div>
            </div>
          ))}

          </div>

          {/*
            نوار ذخیره چسبیده به پایین: این بخش بلند است و در موبایل (۳۷۵px)
            بدون آن دکمهٔ ذخیره زیر چند صفحه تنظیم گم می‌شد.
          */}
          <div className="sticky bottom-3 z-10 mt-5 flex flex-wrap items-center gap-3 rounded-xl border border-line bg-surface/95 p-3 backdrop-blur">
            <button
              type="button"
              className="admin-btn admin-btn-primary"
              onClick={() => void handleSave()}
              disabled={saving || !dirty}
            >
              {saving ? "در حال ذخیره..." : "ذخیرهٔ تنظیمات کارت محصول"}
            </button>

            <button
              type="button"
              className="admin-btn"
              onClick={resetToDefaults}
              disabled={saving}
            >
              بازگردانی پیش‌فرض‌ها
            </button>

            <span className="admin-help" role="status">
              {dirty
                ? "تغییرات ذخیره نشده است."
                : "همهٔ تغییرات ذخیره شده است."}
            </span>

            {/* پرش سریع به پیش‌نمایش بالای صفحه (فرم بلند است). */}
            <a href="#card-preview" className="admin-btn admin-btn-sm">
              دیدن پیش‌نمایش
            </a>
          </div>
        </div>
      )}
    </section>
  );
}

export default AdminProductCardSettings;

