import { adminApi } from "./api";

/**
 * نسخهٔ تصویر کارت: `desktop` برای کارت مربع دسکتاپ و `mobile` برای کارت
 * عریض موبایل/تبلت. هر کارت می‌تواند هر دو را داشته باشد.
 */
export type HomeCategoryCardVariant = "desktop" | "mobile";

/** یک کارت «دسته‌بندی محصولات» صفحهٔ اول؛ رشتهٔ خالی یعنی بدون تصویر. */
export interface HomeCategoryCard {
  slug: string;
  /** نام دستهٔ هم‌اسلاگ از دیتابیس (اگر نبود، خود اسلاگ). */
  name: string;
  /** مسیر تصویر دسکتاپ (کارت مربع). */
  image: string;
  url: string | null;
  /** مسیر تصویر موبایل (کارت عریض)؛ خالی = در موبایل همان تصویر دسکتاپ. */
  mobile_image: string;
  mobile_url: string | null;
}

/** نتیجهٔ بارگذاری یک نسخه از تصویر کارت. */
export interface UploadedHomeCategoryCard {
  slug: string;
  variant: HomeCategoryCardVariant;
  path: string;
  url: string | null;
}

/**
 * سرویس تصویرهای پشت کارت‌های «دسته‌بندی محصولات» صفحهٔ اول.
 *
 * کارت‌ها در فرانت ثابت‌اند؛ این سرویس فقط تصویر پشت متن هر کارت را می‌خواند
 * و در تب «کارت‌های دسته‌بندی» بخش مدیریت محتوا تنظیم می‌کند.
 */

export async function fetchHomeCategoryCards(): Promise<HomeCategoryCard[]> {
  const response = await adminApi.get("/admin/content/category-cards");
  const data = response.data?.data;

  if (!Array.isArray(data)) {
    throw new Error("ساختار پاسخ کارت‌های دسته‌بندی معتبر نیست.");
  }

  return (data as Record<string, unknown>[]).map((raw) => ({
    slug: typeof raw.slug === "string" ? raw.slug : "",
    name: typeof raw.name === "string" ? raw.name : "",
    image: typeof raw.image === "string" ? raw.image : "",
    url: typeof raw.url === "string" && raw.url !== "" ? raw.url : null,
    mobile_image:
      typeof raw.mobile_image === "string" ? raw.mobile_image : "",
    mobile_url:
      typeof raw.mobile_url === "string" && raw.mobile_url !== ""
        ? raw.mobile_url
        : null,
  }));
}

export async function uploadHomeCategoryCard(
  slug: string,
  file: File,
  variant: HomeCategoryCardVariant = "desktop",
): Promise<UploadedHomeCategoryCard> {
  const formData = new FormData();

  formData.append("slug", slug);
  formData.append("variant", variant);
  formData.append("image", file);

  const response = await adminApi.post(
    "/admin/content/category-cards/image",
    formData,
    { headers: { "Content-Type": "multipart/form-data" } },
  );

  const path = response.data?.data?.path;

  if (typeof path !== "string" || path === "") {
    throw new Error("مسیر تصویر بارگذاری‌شده برنگشت.");
  }

  const url = response.data?.data?.url;

  return {
    slug,
    variant,
    path,
    url: typeof url === "string" && url !== "" ? url : null,
  };
}

export async function removeHomeCategoryCard(
  slug: string,
  variant: HomeCategoryCardVariant = "desktop",
): Promise<void> {
  await adminApi.delete(
    `/admin/content/category-cards/${encodeURIComponent(slug)}?variant=${variant}`,
  );
}
