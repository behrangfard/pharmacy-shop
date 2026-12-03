import { useCallback, useEffect, useState } from "react";
import type { ChangeEvent } from "react";
import { ImagePlus, Loader2, RefreshCw, Trash2 } from "lucide-react";

import {
  fetchHomeCategoryCards,
  removeHomeCategoryCard,
  uploadHomeCategoryCard,
  type HomeCategoryCard,
  type HomeCategoryCardVariant,
} from "../services/homeCategoryCards";
import { getAdminErrorMessage } from "../utils/adminFormat";
import { getStorageUrl } from "../utils/images";
import { invalidateStoreSettingsCache } from "../services/storeSettings";

/**
 * دو نسخهٔ تصویر هر کارت. در دسکتاپ (`lg` به بالا) کارت مربع (۱:۱) و در
 * موبایل/تبلت تمام‌عرض و عریض (~۲:۱) رندر می‌شود؛ یک فایل نمی‌تواند در هر دو
 * نسبت کادر درستی بدهد، پس هر نسخه فایل و راهنمای اندازهٔ خودش را دارد.
 */
const VARIANTS: {
  key: HomeCategoryCardVariant;
  label: string;
  size: string;
  previewClass: string;
}[] = [
  {
    key: "desktop",
    label: "دسکتاپ (مربع)",
    size: "۱۶۰۰×۱۶۰۰",
    previewClass: "aspect-square",
  },
  {
    key: "mobile",
    label: "موبایل (عریض)",
    size: "۱۲۰۰×۶۰۰",
    previewClass: "aspect-[2/1]",
  },
];

/**
 * تب «کارت‌های دسته‌بندی» در بخش مدیریت محتوا.
 *
 * پنج کارتِ بخش «دسته‌بندی محصولات» صفحهٔ اول ثابت‌اند (سوتین، شورت، ست لباس
 * زیر، لباس خواب و گن) و متن/آیکن/لینکشان در خود صفحهٔ اول تعیین می‌شود؛ این
 * تب فقط تصویر پشت متن هر کارت را بارگذاری یا حذف می‌کند. تصویر روی دیسک
 * بک‌اند ذخیره می‌شود و سایت همان مسیر را از تنظیمات عمومی فروشگاه می‌خواند.
 */
function AdminHomeCategoryCardsPanel() {
  const [cards, setCards] = useState<HomeCategoryCard[]>([]);
  const [loading, setLoading] = useState(true);
  const [busyTarget, setBusyTarget] = useState<{
    slug: string;
    variant: HomeCategoryCardVariant;
  } | null>(null);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const load = useCallback(async () => {
    setLoading(true);
    setError("");

    try {
      setCards(await fetchHomeCategoryCards());
    } catch (err) {
      setError(getAdminErrorMessage(err));
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  /** بارگذاری یک نسخه از تصویر کارت؛ ورودی فایل پاک می‌شود تا انتخاب دوباره هم رویداد بدهد. */
  async function handleUpload(
    slug: string,
    variant: HomeCategoryCardVariant,
    event: ChangeEvent<HTMLInputElement>,
  ) {
    const file = event.target.files?.[0];

    event.target.value = "";

    if (!file || busyTarget) return;

    setBusyTarget({ slug, variant });
    setError("");
    setSuccess("");

    try {
      const uploaded = await uploadHomeCategoryCard(slug, file, variant);

      setCards((current) =>
        current.map((card) => {
          if (card.slug !== slug) return card;

          return variant === "mobile"
            ? { ...card, mobile_image: uploaded.path, mobile_url: uploaded.url }
            : { ...card, image: uploaded.path, url: uploaded.url };
        }),
      );
      setSuccess(
        variant === "mobile"
          ? "تصویر موبایل کارت ذخیره شد و روی صفحهٔ اول نمایش داده می‌شود."
          : "تصویر دسکتاپ کارت ذخیره شد و روی صفحهٔ اول نمایش داده می‌شود.",
      );
      // کش تنظیمات فروشگاه در همین مرورگر پاک می‌شود تا صفحهٔ اول تصویر تازه را
      // نشان دهد (وگرنه تا ۵ دقیقه دادهٔ کهنه سرو می‌شود).
      invalidateStoreSettingsCache();
    } catch (err) {
      setError(getAdminErrorMessage(err));
    } finally {
      setBusyTarget(null);
    }
  }

  async function handleRemove(
    card: HomeCategoryCard,
    variant: HomeCategoryCardVariant,
  ) {
    const confirmed = window.confirm(
      variant === "mobile"
        ? `تصویر موبایل کارت «${card.name}» حذف شود؟ در موبایل همان تصویر دسکتاپ نمایش داده می‌شود.`
        : `تصویر دسکتاپ کارت «${card.name}» حذف شود؟`,
    );

    if (!confirmed) return;

    setBusyTarget({ slug: card.slug, variant });
    setError("");
    setSuccess("");

    try {
      await removeHomeCategoryCard(card.slug, variant);

      setCards((current) =>
        current.map((item) => {
          if (item.slug !== card.slug) return item;

          return variant === "mobile"
            ? { ...item, mobile_image: "", mobile_url: null }
            : { ...item, image: "", url: null };
        }),
      );
      setSuccess(
        variant === "mobile"
          ? "تصویر موبایل کارت حذف شد."
          : "تصویر دسکتاپ کارت حذف شد.",
      );
      invalidateStoreSettingsCache();
    } catch (err) {
      setError(getAdminErrorMessage(err));
    } finally {
      setBusyTarget(null);
    }
  }

  return (
    <div className="space-y-4">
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

      <div className="admin-card">
        <div className="admin-card-head">
          <div>
            <h2 className="admin-card-title">کارت‌های دسته‌بندی صفحهٔ اول</h2>
            <p className="admin-card-desc">
              برای هر کارت بخش «دسته‌بندی محصولات» می‌توانید تصویری پشت متن
              بگذارید؛ متن روی تصویر با یک لایهٔ تیره خوانا می‌ماند. تصویر به
              WebP تبدیل و روی سرور ذخیره می‌شود. بدون تصویر، همان کارت سادهٔ
              قبلی نمایش داده می‌شود.
            </p>
          </div>
        </div>

        <div className="mb-4 flex flex-wrap items-center gap-2">
          <button
            type="button"
            className="admin-btn"
            onClick={() => void load()}
            disabled={loading}
          >
            <span className="inline-flex items-center gap-1.5">
              <RefreshCw size={14} aria-hidden="true" />
              {loading ? "در حال دریافت..." : "بارگذاری مجدد"}
            </span>
          </button>
        </div>

        {loading ? (
          <p className="admin-help">
            <Loader2 size={14} className="ml-1 inline animate-spin" />
            در حال دریافت کارت‌ها...
          </p>
        ) : cards.length === 0 ? (
          <p className="admin-empty">
            کارتی برای بخش دسته‌بندی صفحهٔ اول پیدا نشد.
          </p>
        ) : (
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {cards.map((card) => (
              <div
                key={card.slug}
                className="rounded-2xl border border-[#e3ebdc] bg-white p-4"
              >
                <div className="mb-3 flex items-center justify-between gap-2">
                  <span className="text-sm font-black">{card.name}</span>
                  <span className="text-[11px] text-muted-soft">
                    {card.slug}
                  </span>
                </div>

                <div className="space-y-3">
                  {VARIANTS.map((variant) => {
                    const path =
                      variant.key === "mobile" ? card.mobile_image : card.image;
                    const preview = getStorageUrl(path);
                    const busy =
                      busyTarget?.slug === card.slug &&
                      busyTarget.variant === variant.key;

                    return (
                      <div key={variant.key}>
                        <div className="mb-1.5 flex items-center justify-between gap-2">
                          <span className="text-xs font-bold text-muted">
                            {variant.label}
                          </span>
                          <span className="text-[11px] text-muted-soft">
                            {variant.size}
                          </span>
                        </div>

                        <div
                          className={`relative mb-2 flex w-full items-center justify-center overflow-hidden rounded-xl border border-[#eef3e8] bg-[#faf7f2] ${variant.previewClass}`}
                        >
                          {preview ? (
                            <img
                              src={preview}
                              alt=""
                              aria-hidden="true"
                              className="absolute inset-0 h-full w-full object-cover"
                            />
                          ) : (
                            <span className="text-[11px] text-muted">
                              بدون تصویر
                            </span>
                          )}
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                          <label
                            className="admin-btn admin-btn-sm admin-btn-primary"
                            style={{ cursor: "pointer" }}
                          >
                            <span className="inline-flex items-center gap-1.5">
                              <ImagePlus size={13} aria-hidden="true" />
                              {busy ? "در حال بارگذاری..." : path ? "تغییر" : "افزودن"}
                            </span>

                            <input
                              type="file"
                              accept="image/png,image/jpeg,image/webp"
                              className="hidden"
                              disabled={busyTarget !== null}
                              onChange={(event) =>
                                void handleUpload(card.slug, variant.key, event)
                              }
                            />
                          </label>

                          {path && (
                            <button
                              type="button"
                              className="admin-btn admin-btn-sm admin-btn-danger"
                              onClick={() => void handleRemove(card, variant.key)}
                              disabled={busyTarget !== null}
                            >
                              <span className="inline-flex items-center gap-1.5">
                                <Trash2 size={13} aria-hidden="true" />
                                حذف
                              </span>
                            </button>
                          )}
                        </div>
                      </div>
                    );
                  })}
                </div>

                <p className="admin-help mt-3">
                  PNG/JPG/WebP تا ۴ مگابایت. تصویر موبایل اختیاری است؛ اگر خالی
                  بماند، همان تصویر دسکتاپ در موبایل هم نمایش داده می‌شود.
                </p>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}

export default AdminHomeCategoryCardsPanel;
