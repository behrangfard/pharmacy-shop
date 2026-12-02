import { useEffect, useMemo, useState } from "react";

import {
  fetchStoreSettings,
  isProductCardPreviewFrame,
  readCachedStoreSettings,
  readProductCardPreviewSettings,
  subscribeStoreSettings,
  type ProductCardSettings,
  type StorefrontSettings,
} from "../services/storeSettings";
import { STORAGE_KEYS } from "../utils/storageKeys";

/**
 * تنظیمات فروشگاه را فوراً از کش نمایش می‌دهد و در پس‌زمینه تازه می‌کند.
 *
 * استثنای عمدی: داخل iframe پیش‌نمایش «کارت محصول» در پنل
 * (`/product/{slug}?card-preview=1`) تنظیمات ذخیره‌نشدهٔ فرم از
 * `STORAGE_KEYS.productCardPreview` خوانده می‌شود تا مدیر اثر هر سوییچ را پیش از
 * ذخیره، روی صفحهٔ واقعی محصول ببیند. بیرون آن فریم، این کلید هیچ اثری ندارد.
 */
export function useStoreSettings(): StorefrontSettings {
  const [settings, setSettings] = useState<StorefrontSettings>(() =>
    readCachedStoreSettings(),
  );
  const [previewCard, setPreviewCard] = useState<ProductCardSettings | null>(() =>
    isProductCardPreviewFrame() ? readProductCardPreviewSettings() : null,
  );

  useEffect(() => {
    let active = true;

    const unsubscribe = subscribeStoreSettings((next) => {
      if (active) setSettings(next);
    });

    void fetchStoreSettings().then((next) => {
      if (active) setSettings(next);
    });

    return () => {
      active = false;
      unsubscribe();
    };
  }, []);

  /* پنل با هر تغییر سوییچ، کلید Storage را می‌نویسد؛ رویداد آن به این‌جا می‌رسد. */
  useEffect(() => {
    if (!isProductCardPreviewFrame()) {
      return;
    }

    const sync = (event: StorageEvent) => {
      if (event.key === STORAGE_KEYS.productCardPreview) {
        setPreviewCard(readProductCardPreviewSettings());
      }
    };

    window.addEventListener("storage", sync);

    return () => window.removeEventListener("storage", sync);
  }, []);

  return useMemo(
    () => (previewCard ? { ...settings, product_card: previewCard } : settings),
    [settings, previewCard],
  );
}
