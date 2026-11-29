import { useCallback, useEffect, useState } from "react";
import type { ChangeEvent } from "react";
import { ImagePlus, Loader2, RefreshCw, Trash2 } from "lucide-react";

import {
  fetchHomeCategoryCards,
  removeHomeCategoryCard,
  uploadHomeCategoryCard,
  type HomeCategoryCard,
} from "../services/homeCategoryCards";
import { getAdminErrorMessage } from "../utils/adminFormat";
import { getStorageUrl } from "../utils/images";
import { invalidateStoreSettingsCache } from "../services/storeSettings";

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
  const [busySlug, setBusySlug] = useState<string | null>(null);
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

  /** بارگذاری تصویر یک کارت؛ ورودی فایل پاک می‌شود تا انتخاب دوباره هم رویداد بدهد. */
  async function handleUpload(
    slug: string,
    event: ChangeEvent<HTMLInputElement>,
  ) {
    const file = event.target.files?.[0];

    event.target.value = "";

    if (!file || busySlug) return;

    setBusySlug(slug);
    setError("");
    setSuccess("");

    try {
      const uploaded = await uploadHomeCategoryCard(slug, file);

      setCards((current) =>
        current.map((card) =>
          card.slug === slug
            ? { ...card, image: uploaded.path, url: uploaded.url }
            : card,
        ),
      );
      setSuccess("تصویر کارت ذخیره شد و روی صفحهٔ اول نمایش داده می‌شود.");
      // کش تنظیمات فروشگاه در همین مرورگر پاک می‌شود تا صفحهٔ اول تصویر تازه را
      // نشان دهد (وگرنه تا ۵ دقیقه دادهٔ کهنه سرو می‌شود).
      invalidateStoreSettingsCache();
    } catch (err) {
      setError(getAdminErrorMessage(err));
    } finally {
      setBusySlug(null);
    }
  }

  async function handleRemove(card: HomeCategoryCard) {
    const confirmed = window.confirm(
      `تصویر پشت کارت «${card.name}» حذف شود؟ کارت به شکل سادهٔ قبلی برمی‌گردد.`,
    );

    if (!confirmed) return;

    setBusySlug(card.slug);
    setError("");
    setSuccess("");

    try {
      await removeHomeCategoryCard(card.slug);

      setCards((current) =>
        current.map((item) =>
          item.slug === card.slug ? { ...item, image: "", url: null } : item,
        ),
      );
      setSuccess("تصویر کارت حذف شد.");
      invalidateStoreSettingsCache();
    } catch (err) {
      setError(getAdminErrorMessage(err));
    } finally {
      setBusySlug(null);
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
            {cards.map((card) => {
              const preview = getStorageUrl(card.image);
              const busy = busySlug === card.slug;

              return (
                <div
                  key={card.slug}
                  className="rounded-2xl border border-[#e3ebdc] bg-white p-4"
                >
                  <div className="relative mb-3 flex h-32 w-full items-end overflow-hidden rounded-xl border border-[#eef3e8] bg-[#faf7f2]">
                    {preview && (
                      <>
                        <img
                          src={preview}
                          alt=""
                          aria-hidden="true"
                          className="absolute inset-0 h-full w-full object-cover"
                        />

                        <span
                          aria-hidden="true"
                          className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/35 to-black/5"
                        />
                      </>
                    )}

                    <span
                      className={`relative z-10 p-3 text-sm font-black ${
                        preview ? "text-white" : "text-muted"
                      }`}
                    >
                      {card.name}
                    </span>
                  </div>

                  <div className="flex flex-wrap items-center gap-2">
                    <label
                      className="admin-btn admin-btn-sm admin-btn-primary"
                      style={{ cursor: "pointer" }}
                    >
                      <span className="inline-flex items-center gap-1.5">
                        <ImagePlus size={13} aria-hidden="true" />
                        {busy
                          ? "در حال بارگذاری..."
                          : card.image
                            ? "تغییر تصویر"
                            : "افزودن تصویر"}
                      </span>

                      <input
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        className="hidden"
                        disabled={busySlug !== null}
                        onChange={(event) =>
                          void handleUpload(card.slug, event)
                        }
                      />
                    </label>

                    {card.image && (
                      <button
                        type="button"
                        className="admin-btn admin-btn-sm admin-btn-danger"
                        onClick={() => void handleRemove(card)}
                        disabled={busySlug !== null}
                      >
                        <span className="inline-flex items-center gap-1.5">
                          <Trash2 size={13} aria-hidden="true" />
                          حذف تصویر
                        </span>
                      </button>
                    )}
                  </div>

                  <p className="admin-help mt-2">
                    PNG/JPG/WebP تا ۴ مگابایت — پیشنهاد: تصویر افقی با ارتفاع
                    حداقل ۳۲۰ پیکسل.
                  </p>
                </div>
              );
            })}
          </div>
        )}
      </div>
    </div>
  );
}

export default AdminHomeCategoryCardsPanel;
