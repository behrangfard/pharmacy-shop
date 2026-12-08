import { FormEvent, useEffect, useRef, useState } from "react";

import { Link, useLocation, useNavigate, useParams } from "react-router-dom";

import AdminProductSizeGuideEditor from "../components/AdminProductSizeGuideEditor";
import { adminApi } from "../services/api";
import { API_ORIGIN } from "../utils/images";
import {
  emptyProductSizeGuide,
  hasProductSizeGuideContent,
  parseProductSizeGuide,
  type ProductSizeGuide,
} from "../utils/productSizeGuide";



interface Category {

  id: number;

  name: string;

  children?: Category[];

}



interface Brand {

  id: number;

  name: string;

}



interface ProductImage {

  id: number;

  product_id: number;

  path: string;

  alt: string | null;

  sort_order: number;

  is_primary: boolean;

}



interface ProductVariant {
  id: number;
  product_id: number;
  name: string;
  /** سایز نرمال‌شدهٔ تنوع؛ اگر در پنل خالی بماند از نام تنوع استخراج می‌شود. */
  size: string | null;
  sku: string;
  price: string | number | null;
  compare_price: string | number | null;
  stock: number;
  image: string | null;
  is_active: boolean;
}

interface ProductVariantForm {
  id?: number;
  name: string;
  size: string;
  sku: string;
  price: string;
  compare_price: string;
  stock: string;
  image: string;
  is_active: boolean;
}

interface ProductColorData {
  id: number;
  name: string;
  hex: string | null;
  image: string | null;
  /** موجودی ثبت‌شدهٔ این رنگ؛ null یعنی «ثبت نشده» */
  stock: number | null;
  sort_order: number;
  is_active: boolean;
}

/** ردیف فرم پالت رنگ محصول */
interface ProductColorForm {
  id?: number;
  name: string;
  hex: string;
  image: string;
  /** موجودی این رنگ به‌صورت متن فرم (خالی = ثبت نشده) */
  stock: string;
  is_active: boolean;
}

/**
 * یک ردیف ماتریس «موجودی هر رنگ در هر سایز».
 *
 * موجودی اطلاعاتی است؛ موجودی رسمی سفارش‌ها همان `stock` محصول/تنوع است.
 */
interface ProductVariantColorData {
  variant_id: number;
  color_id: number;
  stock: number;
}

interface ProductPackItemData {
  id: number;
  name: string;
  quantity: number;
  colors: string[] | null;
}

/** ردیف فرم اجزای پک چندعددی */
interface ProductPackItemForm {
  name: string;
  quantity: string;
  /** رنگ‌های مجاز این قطعه (از پالت رنگ محصول) */
  colors: string[];
}

interface Product {

  id: number;

  category_id: number;

  brand_id: number | null;

  name: string;

  slug: string;

  sku: string;

  short_description: string | null;

  card_title: string | null;

  card_subtitle: string | null;

  description: string | null;

  price: string | number;

  compare_price: string | number | null;

  discount_percent: number;

  stock: number;

  weight: string | number | null;

  thumbnail: string | null;

  is_active: boolean;

  is_featured: boolean;

  is_new: boolean;

  /** کالای ویژهٔ بزرگسالان (۱۸+)؛ فقط در صفحهٔ /adult نمایش داده می‌شود. */
  is_adult?: boolean;

  is_taxable: boolean;

  /** آیا این کالا ضمانت بازگشت دارد؟ (کالاهای بهداشتی: خیر) */
  is_returnable?: boolean;

  meta_title: string | null;

  meta_description: string | null;

  images?: ProductImage[];

  /** تنوع‌های محصول؛ فقط در دریافت تک‌محصول از پنل برگردانده می‌شود. */
  variants?: ProductVariant[];

  /** پالت رنگ محصول؛ مشتری یکی از آن‌ها را انتخاب می‌کند. */
  colors?: ProductColorData[];

  /** ماتریس موجودی سایز×رنگ (فقط اطلاعاتی) */
  variant_colors?: ProductVariantColorData[];

  /** قطعات پک چندعددی؛ هر قطعه می‌تواند رنگ جداگانه داشته باشد. */
  pack_items?: ProductPackItemData[];

  /** راهنمای سایز اختصاصی همین محصول */
  size_guide?: unknown;

}



interface ProductFormData {

  category_id: string;

  brand_id: string;

  name: string;

  slug: string;

  sku: string;

  short_description: string;

  card_title: string;

  card_subtitle: string;

  description: string;

  price: string;

  compare_price: string;

  discount_percent: string;

  stock: string;

  weight: string;

  thumbnail: string;

  is_active: boolean;

  is_featured: boolean;

  is_new: boolean;

  /** کالای ویژهٔ بزرگسالان (۱۸+)؛ نمایش فقط در بخش ویژهٔ فروشگاه. */
  is_adult: boolean;

  is_taxable: boolean;

  /** آیا این کالا ضمانت بازگشت (مرجوعی) دارد؟ */
  is_returnable: boolean;

  meta_title: string;

  meta_description: string;

}



/* آدرس ریشه بک‌اند از ../utils/images خوانده می‌شود. */



const emptyForm: ProductFormData = {

  category_id: "",

  brand_id: "",

  name: "",

  slug: "",

  sku: "",

  short_description: "",

  card_title: "",

  card_subtitle: "",

  description: "",

  price: "",

  compare_price: "",

  discount_percent: "0",

  stock: "0",

  weight: "",

  thumbnail: "",

  is_active: true,

  is_featured: false,

  is_new: false,

  is_adult: false,

  is_taxable: false,

  is_returnable: true,

  meta_title: "",

  meta_description: "",

};



/** رنگ‌های پرکاربرد پوشاک برای افزودن سریع به پالت رنگ محصول. */
const COLOR_PRESETS: { name: string; hex: string }[] = [
  { name: "مشکی", hex: "#111111" },
  { name: "سفید", hex: "#ffffff" },
  { name: "نود", hex: "#e4cdb8" },
  { name: "بژ", hex: "#d9c7a7" },
  { name: "کرم", hex: "#f2e8cf" },
  { name: "خاکستری", hex: "#9ca3af" },
  { name: "سرمه‌ای", hex: "#1e293b" },
  { name: "آبی", hex: "#3b82f6" },
  { name: "قرمز", hex: "#dc2626" },
  { name: "زرشکی", hex: "#7f1d1d" },
  { name: "صورتی", hex: "#f472b6" },
  { name: "هلویی", hex: "#fbbf24" },
  { name: "بنفش", hex: "#8b5cf6" },
  { name: "سبز", hex: "#16a34a" },
  { name: "قهوه‌ای", hex: "#78350f" },
];

/** کد رنگ معتبر برای نمایش سواچ. */
const isValidHex = (value: string) =>
  /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(value.trim());

const fieldStyle = {
  width: "100%",

  boxSizing: "border-box" as const,

  border: "1px solid #d1d5db",

  borderRadius: "9px",

  padding: "11px 12px",

  fontFamily: "inherit",

  fontSize: "14px",

  background: "#fff",

  color: "#111827",

};



const labelStyle = {

  display: "block",

  fontSize: "13px",

  fontWeight: 700,

  marginBottom: "7px",

  color: "#374151",

};



const sectionStyle = {

  background: "#fff",

  border: "1px solid #e5e7eb",

  borderRadius: "14px",

  padding: "20px",

  marginBottom: "18px",

};

/** خانهٔ جدول ماتریس سایز×رنگ در پنل. */
const matrixCellStyle = {
  border: "1px solid #e5e7eb",
  padding: "6px 8px",
  fontSize: 12,
  textAlign: "center" as const,
  whiteSpace: "nowrap" as const,
};



function readProduct(product: Product): ProductFormData {

  return {

    category_id: String(product.category_id ?? ""),

    brand_id: product.brand_id ? String(product.brand_id) : "",

    name: product.name ?? "",

    slug: product.slug ?? "",

    sku: product.sku ?? "",

    short_description: product.short_description ?? "",

    card_title: product.card_title ?? "",

    card_subtitle: product.card_subtitle ?? "",

    description: product.description ?? "",

    price: String(product.price ?? ""),

    compare_price:

      product.compare_price === null || product.compare_price === undefined

        ? ""

        : String(product.compare_price),

    discount_percent: String(product.discount_percent ?? 0),

    stock: String(product.stock ?? 0),

    weight:

      product.weight === null || product.weight === undefined

        ? ""

        : String(product.weight),

    thumbnail: product.thumbnail ?? "",

    is_active: Boolean(product.is_active),

    is_featured: Boolean(product.is_featured),

    is_new: Boolean(product.is_new),

    is_adult: Boolean(product.is_adult),

    is_taxable: Boolean(product.is_taxable),

    /* اگر پاسخ سرور این فیلد را نداشته باشد، پیش‌فرض «دارد» در نظر گرفته
     * می‌شود تا با مقدار پیش‌فرض ستون در دیتابیس هم‌خوان باشد. */
    is_returnable:
      product.is_returnable === undefined
        ? true
        : Boolean(product.is_returnable),

    meta_title: product.meta_title ?? "",

    meta_description: product.meta_description ?? "",

  };

}

/**
 * کلید مقایسهٔ نام ردیف‌های فارسی (رنگ).
 *
 * همان یکسان‌سازی سمت سرور: ي/ك/ى عربی، نیم‌فاصله، کشیده و فاصله‌های
 * تکراری نادیده گرفته می‌شوند تا ردیف تازه بتواند شناسهٔ خود را در پاسخ
 * سرور پیدا کند.
 */
function normalizeRowKey(value: string): string {
  return value
    .trim()
    .toLowerCase()
    .replace(/ي/g, "ی")
    .replace(/ك/g, "ک")
    .replace(/ى/g, "ی")
    .replace(/[\u200c\u200e\u200f\u0640]/g, "")
    .replace(/\s+/g, " ");
}



function imageUrl(path: string | null | undefined): string {

  if (!path) return "";



  const value = path.trim();

  if (!value) return "";



  if (/^https?:\/\//i.test(value)) {

    return value;

  }



  if (value.startsWith("/")) {

    return `${API_ORIGIN}${value}`;

  }



  if (value.startsWith("storage/")) {

    return `${API_ORIGIN}/${value}`;

  }



  return `${API_ORIGIN}/storage/${value.replace(/^\/+/, "")}`;

}



function AdminProductForm() {

  const { id } = useParams<{ id: string }>();

  const navigate = useNavigate();

  /** برای پیش‌انتخاب دسته‌بندی هنگام «افزودن محصول» از صفحهٔ دسته‌بندی‌ها. */
  const location = useLocation();

  const isEdit = Boolean(id);



  const [form, setForm] = useState<ProductFormData>(emptyForm);

  const [categories, setCategories] = useState<Category[]>([]);

  const [brands, setBrands] = useState<Brand[]>([]);

  const [images, setImages] = useState<ProductImage[]>([]);
  const [variants, setVariants] = useState<ProductVariantForm[]>([]);

  /** پالت رنگ محصول (انتخاب رنگ توسط مشتری). */
  const [colors, setColors] = useState<ProductColorForm[]>([]);
  /**
   * ماتریس «موجودی هر رنگ در هر سایز»؛ کلید = `indexتنوع:indexرنگ`.
   * مقدار خالی یعنی «ثبت نشده» و عدد صفر یعنی «تمام شده».
   */
  const [variantColorMatrix, setVariantColorMatrix] = useState<
    Record<string, string>
  >({});

  /** آیا این محصول یک پک چندعددی است؟ */
  const [isPack, setIsPack] = useState(false);

  /** قطعات پک چندعددی و رنگ‌های مجاز هر قطعه. */
  const [packItems, setPackItems] = useState<ProductPackItemForm[]>([]);

  /** راهنمای سایز اختصاصی همین محصول (جدا از راهنمای سایز عمومی سایت) */
  const [sizeGuide, setSizeGuide] = useState<ProductSizeGuide>(emptyProductSizeGuide);

  const [sizeGuideUploading, setSizeGuideUploading] = useState(false);

  const [sizeGuideUploadError, setSizeGuideUploadError] = useState("");

  const [selectedFiles, setSelectedFiles] = useState<File[]>([]);

  const [loading, setLoading] = useState(true);

  const [saving, setSaving] = useState(false);

  const [uploadingImages, setUploadingImages] = useState(false);

  const [imageBusyId, setImageBusyId] = useState<number | null>(null);

  const [error, setError] = useState("");

  /** پیام موفقیت ذخیره؛ چون پس از ذخیره در همین صفحه می‌مانیم. */
  const [savedNotice, setSavedNotice] = useState("");

  /**
   * قصد دکمهٔ ارسال فرم: «ادامهٔ ویرایش در همین صفحه» یا «بازگشت به فهرست».
   * دکمه‌ها پیش از submit مقدارش را می‌گذارند و handler آن را می‌خواند؛
   * بنابراین اعتبارسنجی بومی فرم (required) دست‌نخورده می‌ماند.
   */
  const submitIntentRef = useRef<"stay" | "list">("stay");

  const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});



  useEffect(() => {

    let cancelled = false;



    async function loadFormData() {

      try {

        setLoading(true);

        setError("");



        const requests = [adminApi.get("/categories"), adminApi.get("/brands")];



        if (isEdit && id) {

          const [categoryResponse, brandResponse, productResponse] =

            await Promise.all([...requests, adminApi.get(`/admin/products/${id}`)]);



          if (cancelled) return;



          const categoryData = categoryResponse.data.data;

          const brandData = brandResponse.data.data;

          const productData = productResponse.data.data as Product;



          setCategories(Array.isArray(categoryData) ? categoryData : []);

          setBrands(Array.isArray(brandData) ? brandData : []);

          setForm(readProduct(productData));

          // تنوع‌های ذخیره‌شده باید به فرم برگردند؛ بک‌اند تنوع‌های ارسال‌نشده را
          // غیرفعال می‌کند، پس خالی‌ماندن این لیست یعنی غیرفعال‌شدن همهٔ تنوع‌ها.
          setVariants(
            (productData.variants ?? []).map((variant) => ({
              id: variant.id,
              name: variant.name,
              size: variant.size ?? "",
              sku: variant.sku,
              price: String(variant.price ?? ""),
              compare_price: String(variant.compare_price ?? ""),
              stock: String(variant.stock ?? 0),
              image: variant.image ?? "",
              is_active: variant.is_active,
            })),
          );

          setSizeGuide(
            parseProductSizeGuide(productData.size_guide) ??
              emptyProductSizeGuide(),
          );

          // پالت رنگ و اجزای پک باید به فرم برگردند؛ بک‌اند فهرست ارسال‌نشده
          // را جایگزین می‌کند، پس خالی‌ماندن آن‌ها یعنی حذف رنگ‌ها/قطعات.
          setColors(
            (productData.colors ?? []).map((color) => ({
              id: color.id,
              name: color.name,
              hex: color.hex ?? "",
              image: color.image ?? "",
              stock:
                color.stock === null || color.stock === undefined
                  ? ""
                  : String(color.stock),
              is_active: color.is_active,
            })),
          );

          /*
           * ماتریس سایز×رنگ با شناسهٔ تنوع/رنگ ذخیره شده است؛ به ایندکس
           * ردیف‌های همان لحظهٔ بارگذاری برگردانده می‌شود تا فرم بتواند با
           * همان ساختار جدول نمایش/ویرایش کند.
           */
          const loadedVariants = productData.variants ?? [];
          const loadedColors = productData.colors ?? [];
          const loadedMatrix: Record<string, string> = {};

          (productData.variant_colors ?? []).forEach((row) => {
            const variantIndex = loadedVariants.findIndex(
              (variant) => variant.id === row.variant_id,
            );
            const colorIndex = loadedColors.findIndex(
              (color) => color.id === row.color_id,
            );

            if (variantIndex >= 0 && colorIndex >= 0) {
              loadedMatrix[`${variantIndex}:${colorIndex}`] = String(
                row.stock ?? 0,
              );
            }
          });

          setVariantColorMatrix(loadedMatrix);

          const loadedPackItems = (productData.pack_items ?? []).map(
            (item) => ({
              name: item.name,
              quantity: String(item.quantity ?? 1),
              colors: (item.colors ?? []).filter(
                (color): color is string => Boolean(color),
              ),
            }),
          );

          setIsPack(loadedPackItems.length > 0);

          setPackItems(loadedPackItems);

          setImages(

            [...(productData.images ?? [])].sort(

              (a, b) => a.sort_order - b.sort_order,

            ),

          );

        } else {

          const [categoryResponse, brandResponse] = await Promise.all(requests);



          if (cancelled) return;



          const categoryData = categoryResponse.data.data;

          const brandData = brandResponse.data.data;



          setCategories(Array.isArray(categoryData) ? categoryData : []);

          setBrands(Array.isArray(brandData) ? brandData : []);

          /*
           * «افزودن محصول جدید» از صفحهٔ دسته‌بندی‌ها با
           * `/admin/products/new?category_id=...` باز می‌شود؛ اگر آن دسته
           * معتبر باشد، همان از ابتدا انتخاب می‌ماند.
           */
          const presetCategoryId =
            new URLSearchParams(location.search).get("category_id") ?? "";

          const categoryList = Array.isArray(categoryData)
            ? (categoryData as Category[])
            : [];

          const hasPresetCategory = categoryList.some(
            (category) => String(category.id) === presetCategoryId,
          );

          setForm({
            ...emptyForm,
            category_id: hasPresetCategory ? presetCategoryId : "",
          });

          setVariants([]);

          setColors([]);

          setIsPack(false);

          setPackItems([]);

          setImages([]);

          setSizeGuide(emptyProductSizeGuide());

        }

      } catch (err: any) {

        if (cancelled) return;



        setError(

          err?.response?.data?.message ||

            "دریافت اطلاعات فرم ناموفق بود. اتصال سرور و دسترسی مدیر را بررسی کنید.",

        );

      } finally {

        if (!cancelled) setLoading(false);

      }

    }



    void loadFormData();



    return () => {

      cancelled = true;

    };

  }, [id, isEdit, location.search]);



  function updateField<K extends keyof ProductFormData>(

    key: K,

    value: ProductFormData[K],

  ) {

    setForm((current) => ({ ...current, [key]: value }));



    setFieldErrors((current) => {

      const next = { ...current };

      delete next[key];

      return next;

    });

  }



  function updateVariant<K extends keyof ProductVariantForm>(
    index: number,
    key: K,
    value: ProductVariantForm[K],
  ) {
    setVariants((current) =>
      current.map((variant, variantIndex) =>
        variantIndex === index ? { ...variant, [key]: value } : variant,
      ),
    );
  }

  function addVariant() {
    setVariants((current) => [
      ...current,
      {
        name: "",
        size: "",
        sku: "",
        price: "",
        compare_price: "",
        stock: "0",
        image: "",
        is_active: true,
      },
    ]);
  }

  function removeVariant(index: number) {
    setVariants((current) =>
      current.flatMap((variant, variantIndex) => {
        if (variantIndex !== index) return [variant];
        // Existing variants are retained and deactivated to preserve order history.
        return variant.id ? [{ ...variant, is_active: false }] : [];
      }),
    );
  }

  /* ------------------------------------------------------------------ */
  /* پالت رنگ محصول                                                     */
  /* ------------------------------------------------------------------ */

  function updateColor(index: number, patch: Partial<ProductColorForm>) {
    setColors((current) =>
      current.map((color, colorIndex) =>
        colorIndex === index ? { ...color, ...patch } : color,
      ),
    );
  }

  /** ثبت موجودی یک خانه از ماتریس سایز×رنگ. */
  function updateVariantColorStock(
    variantIndex: number,
    colorIndex: number,
    value: string,
  ) {
    setVariantColorMatrix((current) => ({
      ...current,
      [`${variantIndex}:${colorIndex}`]: value,
    }));
  }

  /**
   * افزودن رنگ جدید؛ اگر رنگ از فهرست پیشنهادی انتخاب شود نام و کد رنگ
   * خودکار پر می‌شوند.
   */
  function addColor(preset?: { name: string; hex: string }) {
    setColors((current) => {
      if (
        preset &&
        current.some((color) => color.name.trim() === preset.name)
      ) {
        return current;
      }

      return [
        ...current,
        {
          name: preset?.name ?? "",
          hex: preset?.hex ?? "",
          image: "",
          stock: "",
          is_active: true,
        },
      ];
    });
  }

  function removeColor(index: number) {
    const removed = colors[index];

    setColors((current) =>
      current.filter((_, colorIndex) => colorIndex !== index),
    );

    /*
     * ایندکس رنگ‌ها در ماتریس سایز×رنگ پس از حذف این ردیف جابه‌جا می‌شود؛
     * مقدارهای همان رنگ حذف و بقیه یک واحد به چپ منتقل می‌شوند.
     */
    setVariantColorMatrix((current) => {
      const next: Record<string, string> = {};

      for (const [key, value] of Object.entries(current)) {
        const [variantPart, colorPart] = key.split(":");
        const colorIndex = Number(colorPart);

        if (colorIndex === index) continue;

        const shifted = colorIndex > index ? colorIndex - 1 : colorIndex;

        next[`${variantPart}:${shifted}`] = value;
      }

      return next;
    });

    if (!removed) return;

    // رنگ حذف‌شده از فهرست رنگ‌های مجاز قطعات پک هم برداشته می‌شود.
    setPackItems((current) =>
      current.map((item) => ({
        ...item,
        colors: item.colors.filter((color) => color !== removed.name),
      })),
    );
  }

  /**
   * همگام‌سازی شناسهٔ ردیف‌ها با پاسخ سرور پس از «ذخیره و ادامه».
   *
   * چون فرم پس از ذخیره در همین صفحه می‌ماند، ردیف تازه‌ساخته (رنگ یا تنوع)
   * بدون شناسه در فرم باقی می‌ماند؛ ذخیرهٔ بعدی دوباره آن را «ردیف جدید»
   * می‌دید و خطای یکتایی ۱۰۶۲ (Duplicate entry) می‌گرفت. پاسخ سرور منبع
   * درست شناسه‌هاست.
   */
  function syncSavedRowIds(productData: Product) {
    const colorIds = new Map(
      (productData.colors ?? []).map((color) => [
        normalizeRowKey(color.name),
        color.id,
      ]),
    );

    setColors((current) =>
      current.map((color) => {
        if (color.id) return color;

        const savedId = colorIds.get(normalizeRowKey(color.name));

        return savedId ? { ...color, id: savedId } : color;
      }),
    );

    const variantIds = new Map(
      (productData.variants ?? []).map((variant) => [variant.sku.trim(), variant.id]),
    );

    setVariants((current) =>
      current.map((variant) => {
        if (variant.id) return variant;

        const savedId = variantIds.get(variant.sku.trim());

        return savedId ? { ...variant, id: savedId } : variant;
      }),
    );
  }

  /* ------------------------------------------------------------------ */
  /* اجزای پک چندعددی                                                   */
  /* ------------------------------------------------------------------ */

  function togglePackMode() {
    setIsPack((current) => {
      const next = !current;

      if (next && packItems.length === 0) {
        setPackItems([{ name: "", quantity: "1", colors: [] }]);
      }

      return next;
    });
  }

  function addPackItem() {
    setPackItems((current) => [
      ...current,
      { name: "", quantity: "1", colors: [] },
    ]);
  }

  function updatePackItem(index: number, patch: Partial<ProductPackItemForm>) {
    setPackItems((current) =>
      current.map((item, itemIndex) =>
        itemIndex === index ? { ...item, ...patch } : item,
      ),
    );
  }

  function removePackItem(index: number) {
    setPackItems((current) =>
      current.filter((_, itemIndex) => itemIndex !== index),
    );
  }

  /** افزودن/حذف یک رنگ از فهرست رنگ‌های مجاز یک قطعهٔ پک. */
  function togglePackItemColor(index: number, colorName: string) {
    setPackItems((current) =>
      current.map((item, itemIndex) => {
        if (itemIndex !== index) return item;

        const hasColor = item.colors.includes(colorName);

        return {
          ...item,
          colors: hasColor
            ? item.colors.filter((color) => color !== colorName)
            : [...item.colors, colorName],
        };
      }),
    );
  }

  function getFieldError(key: string) {
    return fieldErrors[key]?.[0] ?? "";

  }



  async function refreshProductImages() {

    if (!id) return;



    const response = await adminApi.get(`/admin/products/${id}`);

    const productData = response.data.data as Product;



    setImages(

      [...(productData.images ?? [])].sort(

        (a, b) => a.sort_order - b.sort_order,

      ),

    );



    setForm((current) => ({

      ...current,

      thumbnail: productData.thumbnail ?? "",

    }));

  }



  /**
   * بارگذاری تصویر «نحوهٔ اندازه‌گیری» راهنمای سایز همین محصول.
   *
   * مستقل از شناسهٔ محصول است تا هنگام ساخت محصول جدید هم کار کند و مسیر
   * ذخیره‌شده در فرم قرار می‌گیرد.
   */
  async function handleSizeGuideImageUpload(
    file: File,
  ): Promise<string | null> {

    setSizeGuideUploadError("");

    if (!/\.(jpe?g|png|webp)$/i.test(file.name)) {

      setSizeGuideUploadError(
        "فرمت تصویر مجاز نیست؛ JPG، PNG یا WebP انتخاب کنید.",
      );

      return null;

    }

    if (file.size > 5 * 1024 * 1024) {

      setSizeGuideUploadError("حجم تصویر بیشتر از ۵ مگابایت است.");

      return null;

    }

    const body = new FormData();

    body.append("file", file);

    try {

      setSizeGuideUploading(true);

      const response = await adminApi.post(
        "/admin/products/size-guide-image",
        body,
      );

      const path = response.data?.data?.path;

      return typeof path === "string" && path !== "" ? path : null;

    } catch (err: any) {

      setSizeGuideUploadError(
        err?.response?.data?.message ||
          "بارگذاری تصویر ناموفق بود. اتصال سرور و دسترسی مدیر را بررسی کنید.",
      );

      return null;

    } finally {

      setSizeGuideUploading(false);

    }

  }

  async function handleImageUpload() {

    if (!id) {

      setError(

        "ابتدا محصول را ذخیره کنید و سپس از صفحه ویرایش، تصاویر را اضافه کنید.",

      );

      return;

    }



    if (selectedFiles.length === 0) {

      setError("ابتدا حداقل یک تصویر انتخاب کنید.");

      return;

    }



    if (selectedFiles.length > 10) {

      setError("در هر مرحله حداکثر ۱۰ تصویر انتخاب کنید.");

      return;

    }



    const allowedExtensions = /\.(jpe?g|png|webp)$/i;

    const maxFileSize = 5 * 1024 * 1024;



    for (const file of selectedFiles) {

      if (!allowedExtensions.test(file.name)) {

        setError(

          `فرمت فایل «${file.name}» مجاز نیست. JPG، PNG یا WebP انتخاب کنید.`,

        );

        return;

      }



      if (file.size > maxFileSize) {

        setError(`حجم فایل «${file.name}» بیشتر از ۵ مگابایت است.`);

        return;

      }

    }



    const formData = new FormData();



    selectedFiles.forEach((file) => {

      formData.append("images[]", file);

    });



    try {

      setError("");

      setUploadingImages(true);



      await adminApi.post(`/admin/products/${id}/images`, formData);

      await refreshProductImages();



      setSelectedFiles([]);

      setError("");

    } catch (err: any) {

      setError(

        err?.response?.data?.message ||

          "آپلود تصاویر ناموفق بود. اتصال سرور، فرمت فایل‌ها و دسترسی مدیر را بررسی کنید.",

      );

    } finally {

      setUploadingImages(false);

    }

  }



  async function handleSetPrimary(image: ProductImage) {

    if (!id) return;



    try {

      setError("");

      setImageBusyId(image.id);



      await adminApi.patch(`/admin/products/${id}/images/${image.id}/primary`);



      await refreshProductImages();

    } catch (err: any) {

      setError(err?.response?.data?.message || "تغییر تصویر اصلی ناموفق بود.");

    } finally {

      setImageBusyId(null);

    }

  }



  async function handleDeleteImage(image: ProductImage) {

    if (!id) return;



    const confirmed = window.confirm(

      "آیا از حذف این تصویر اطمینان دارید؟ این عملیات قابل بازگشت نیست.",

    );



    if (!confirmed) return;



    try {

      setError("");

      setImageBusyId(image.id);



      await adminApi.delete(`/admin/products/${id}/images/${image.id}`);



      await refreshProductImages();

    } catch (err: any) {

      setError(err?.response?.data?.message || "حذف تصویر ناموفق بود.");

    } finally {

      setImageBusyId(null);

    }

  }



  async function handleSubmit(event: FormEvent<HTMLFormElement>) {

    event.preventDefault();

    setError("");

    setFieldErrors({});



    const price = Number(form.price);

    const stock = Number(form.stock);

    const discount = Number(form.discount_percent);



    if (!form.name.trim()) {

      setError("وارد کردن نام محصول الزامی است.");

      return;

    }



    if (!form.category_id) {

      setError("لطفاً دسته‌بندی محصول را انتخاب کنید.");

      return;

    }



    if (!form.sku.trim()) {

      setError("وارد کردن کد محصول الزامی است.");

      return;

    }



    if (form.price.trim() === "" || !Number.isFinite(price) || price < 0) {

      setError("قیمت محصول باید یک عدد معتبر و غیرمنفی باشد.");

      return;

    }



    if (!Number.isInteger(stock) || stock < 0) {

      setError("موجودی باید عدد صحیح و غیرمنفی باشد.");

      return;

    }



    if (!Number.isFinite(discount) || discount < 0 || discount > 100) {

      setError("درصد تخفیف باید بین صفر تا صد باشد.");

      return;

    }



    const activeVariants = variants.filter((variant) => variant.is_active);

    for (const [index, variant] of activeVariants.entries()) {
      if (!variant.name.trim()) {
        setError(`نام تنوع شماره ${index + 1} را وارد کنید.`);
        return;
      }

      if (!variant.sku.trim()) {
        setError(`کد SKU تنوع «${variant.name}» را وارد کنید.`);
        return;
      }

      if (!Number.isInteger(Number(variant.stock)) || Number(variant.stock) < 0) {
        setError(`موجودی تنوع «${variant.name}» باید عدد صحیح و غیرمنفی باشد.`);
        return;
      }

      if (variant.price.trim() !== "" && (!Number.isFinite(Number(variant.price)) || Number(variant.price) < 0)) {
        setError(`قیمت تنوع «${variant.name}» معتبر نیست.`);
        return;
      }

      if (variant.compare_price.trim() !== "" && (!Number.isFinite(Number(variant.compare_price)) || Number(variant.compare_price) < 0)) {
        setError(`قیمت قبل از تخفیف تنوع «${variant.name}» معتبر نیست.`);
        return;
      }
    }

    const activeSkus = activeVariants.map((variant) => variant.sku.trim().toLowerCase());
    if (new Set(activeSkus).size !== activeSkus.length) {
      setError("کد SKU تنوع‌های فعال نباید تکراری باشد.");
      return;
    }

    /* ---------------- اعتبارسنجی پالت رنگ ---------------- */

    const colorNames = colors
      .map((color) => color.name.trim())
      .filter((name) => name !== "");

    if (
      new Set(colorNames.map((name) => name.toLowerCase())).size !==
      colorNames.length
    ) {
      setError("نام رنگ‌ها نباید تکراری باشد.");
      return;
    }

    const invalidHexColor = colors.find((color) => {
      const value = color.hex.trim();

      return value !== "" && !/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(value);
    });

    if (invalidHexColor) {
      setError(
        `کد رنگ «${invalidHexColor.name || "بدون نام"}» معتبر نیست؛ نمونهٔ درست: #111111`,
      );
      return;
    }

    /* موجودی رنگ اختیاری است؛ اگر پر شود باید عدد صحیح و غیرمنفی باشد. */
    const invalidColorStock = colors.find((color) => {
      const value = color.stock.trim();

      if (value === "") return false;

      const parsed = Number(value);

      return !Number.isInteger(parsed) || parsed < 0 || parsed > 1000000;
    });

    if (invalidColorStock) {
      setError(
        `موجودی رنگ «${invalidColorStock.name || "بدون نام"}» باید عدد صحیح و غیرمنفی باشد.`,
      );
      return;
    }

    /* ---------------- اعتبارسنجی اجزای پک ---------------- */

    if (isPack) {
      if (packItems.length === 0) {
        setError("برای پک حداقل یک قطعه اضافه کنید یا حالت پک را خاموش کنید.");
        return;
      }

      for (const [index, item] of packItems.entries()) {
        if (!item.name.trim()) {
          setError(`نام قطعهٔ شماره ${index + 1} در پک را وارد کنید.`);
          return;
        }

        if (!Number.isInteger(Number(item.quantity)) || Number(item.quantity) < 1) {
          setError(`تعداد قطعهٔ «${item.name}» باید عدد صحیح و بزرگ‌تر از صفر باشد.`);
          return;
        }

        const unknownColor = item.colors.find(
          (color) => !colorNames.includes(color),
        );

        if (unknownColor) {
          setError(
            `رنگ «${unknownColor}» در پالت رنگ محصول نیست؛ ابتدا آن را به فهرست رنگ‌ها اضافه کنید.`,
          );
          return;
        }
      }
    }

    /*
     * ایندکس ردیف فرم → ایندکس همان ردیف در آرایهٔ ارسالی؛ ماتریس سایز×رنگ
     * با همین ایندکس‌ها در سرور به شناسهٔ واقعی تنوع/رنگ نگاشت می‌شود.
     */
    const variantIndexMap = new Map<number, number>();
    const variantsPayload: Array<{
      id?: number;
      name: string;
      size: string | null;
      sku: string;
      price: number | null;
      compare_price: number | null;
      stock: number;
      image: string | null;
      is_active: boolean;
    }> = [];

    variants.forEach((variant, index) => {
      if (!variant.id && !variant.is_active) return;

      variantIndexMap.set(index, variantsPayload.length);
      variantsPayload.push({
        ...(variant.id ? { id: variant.id } : {}),
        name: variant.name.trim(),
        size: variant.size.trim() || null,
        sku: variant.sku.trim(),
        price: variant.price.trim() === "" ? null : Number(variant.price),
        compare_price:
          variant.compare_price.trim() === ""
            ? null
            : Number(variant.compare_price),
        stock: Number(variant.stock),
        image: variant.image.trim() || null,
        is_active: variant.is_active,
      });
    });

    const colorIndexMap = new Map<number, number>();
    const colorsPayload: Array<{
      id?: number;
      name: string;
      hex: string | null;
      image: string | null;
      stock: number | null;
      is_active: boolean;
    }> = [];

    colors.forEach((color, index) => {
      if (color.name.trim() === "") return;

      colorIndexMap.set(index, colorsPayload.length);
      colorsPayload.push({
        ...(color.id ? { id: color.id } : {}),
        name: color.name.trim(),
        hex: color.hex.trim() || null,
        image: color.image.trim() || null,
        /* خالی یعنی «ثبت نشده»؛ عدد صفر یعنی «تمام شده» */
        stock: color.stock.trim() === "" ? null : Number(color.stock),
        is_active: color.is_active,
      });
    });

    /*
     * ماتریس سایز×رنگ؛ خانهٔ خالی ارسال نمی‌شود و عدد صفر حفظ می‌شود
     * («این رنگ در این سایز تمام شده»).
     */
    const variantColorsPayload = Object.entries(variantColorMatrix).flatMap(
      ([key, value]) => {
        if (value.trim() === "") return [];

        const [variantIndex, colorIndex] = key.split(":").map(Number);
        const mappedVariantIndex = variantIndexMap.get(variantIndex);
        const mappedColorIndex = colorIndexMap.get(colorIndex);

        if (mappedVariantIndex === undefined || mappedColorIndex === undefined) {
          return [];
        }

        return [
          {
            variant_index: mappedVariantIndex,
            color_index: mappedColorIndex,
            stock: Math.max(0, Math.floor(Number(value) || 0)),
          },
        ];
      },
    );

    const packItemsPayload = isPack
      ? packItems
          .filter((item) => item.name.trim() !== "")
          .map((item) => ({
            name: item.name.trim(),
            quantity: Number(item.quantity) || 1,
            colors: item.colors,
          }))
      : [];

    const payload = {
      variants: variantsPayload,

      colors: colorsPayload,

      variant_colors: variantColorsPayload,

      pack_items: packItemsPayload,

      category_id: Number(form.category_id),

      brand_id: form.brand_id ? Number(form.brand_id) : null,

      name: form.name.trim(),

      sku: form.sku.trim(),

      short_description: form.short_description.trim() || null,

      card_title: form.card_title.trim() || null,

      card_subtitle: form.card_subtitle.trim() || null,

      description: form.description.trim() || null,

      price,

      compare_price:

        form.compare_price.trim() === "" ? null : Number(form.compare_price),

      discount_percent: discount,

      stock,

      weight: form.weight.trim() === "" ? null : Number(form.weight),

      thumbnail: form.thumbnail.trim() || null,

      is_active: form.is_active,

      is_featured: form.is_featured,

      is_new: form.is_new,

      is_adult: form.is_adult,

      is_taxable: form.is_taxable,

      is_returnable: form.is_returnable,

      meta_title: form.meta_title.trim() || null,

      meta_description: form.meta_description.trim() || null,

      /*
       * راهنمای سایز اختصاصی محصول فقط وقتی ارسال می‌شود که محتوا داشته
       * باشد یا محصول در حال ویرایش باشد (تا حذف کامل راهنما هم ممکن باشد).
       */
      ...(isEdit || hasProductSizeGuideContent(sizeGuide)
        ? { size_guide: sizeGuide }
        : {}),

      ...(form.slug.trim() ? { slug: form.slug.trim() } : {}),

    };



    if (

      payload.compare_price !== null &&

      (!Number.isFinite(payload.compare_price) || payload.compare_price < 0)

    ) {

      setError("قیمت قبل از تخفیف باید عدد معتبر و غیرمنفی باشد.");

      return;

    }



    if (

      payload.weight !== null &&

      (!Number.isFinite(payload.weight) || payload.weight < 0)

    ) {

      setError("وزن باید عدد معتبر و غیرمنفی باشد.");

      return;

    }



    /*
     * قصد دکمه در لحظهٔ ارسال: «ماندن در همین صفحه» یا «بازگشت به فهرست».
     * مقدار پس از خواندن به پیش‌فرض («ماندن») برمی‌گردد تا ارسال با Enter هم
     * رفتار یکسانی داشته باشد.
     */
    const keepEditing = submitIntentRef.current === "stay";
    submitIntentRef.current = "stay";

    try {

      setSaving(true);

      setSavedNotice("");

      if (isEdit && id) {

        const updated = await adminApi.put(`/admin/products/${id}`, payload);

        if (keepEditing) {

          /*
           * پاسخ سرور را برای شناسهٔ ردیف‌های تازه اعمال می‌کنیم تا ذخیرهٔ
           * بعدی همان رنگ/تنوع را به‌روزرسانی کند، نه اینکه دوباره بسازد.
           */
          const savedProduct = updated?.data?.data as Product | undefined;

          if (savedProduct) {
            syncSavedRowIds(savedProduct);
          }

          setSavedNotice("تغییرات ذخیره شد؛ می‌توانید ویرایش را ادامه دهید.");

          return;

        }

      } else {

        const created = await adminApi.post("/admin/products", payload);

        const createdId = Number(created?.data?.data?.id);

        /* «ثبت و ادامه»: محصول تازه در همان صفحهٔ ویرایش باز می‌شود. */
        if (keepEditing && Number.isFinite(createdId) && createdId > 0) {

          navigate(`/admin/products/${createdId}/edit`, { replace: true });

          return;

        }

      }



      navigate("/admin/products", {

        state: {

          notice: isEdit

            ? "محصول با موفقیت ویرایش شد."

            : "محصول جدید با موفقیت ثبت شد.",

        },

      });

    } catch (err: any) {

      const responseData = err?.response?.data;



      if (responseData?.errors) {

        setFieldErrors(responseData.errors);

      }



      setError(

        responseData?.message ||

          "ذخیره محصول ناموفق بود. اطلاعات واردشده و دسترسی مدیر را بررسی کنید.",

      );

    } finally {

      setSaving(false);

    }

  }



  const categoriesForSelect = categories.flatMap((category) => [

    { id: category.id, name: category.name },

    ...(category.children ?? []).map((child) => ({

      id: child.id,

      name: `${category.name} ← ${child.name}`,

    })),

  ]);

  /** نام تنوع‌های فعال؛ برای ساخت سریع سطرهای جدول راهنمای سایز */
  const sizeGuideVariantNames = variants
    .filter((variant) => variant.is_active)
    .map((variant) => variant.name.trim())
    .filter((name) => name !== "");



  function textField(

    key: keyof ProductFormData,

    label: string,

    options?: {

      required?: boolean;

      type?: string;

      placeholder?: string;

      min?: string;

      max?: string;

      step?: string;

      maxLength?: number;

    },

  ) {

    const value = form[key];



    return (

      <div>

        <label htmlFor={key} style={labelStyle}>

          {label}

          {options?.required ? " *" : ""}

        </label>



        <input

          id={key}

          type={options?.type ?? "text"}

          value={typeof value === "string" ? value : ""}

          onChange={(event) =>

            updateField(key, event.target.value as ProductFormData[typeof key])

          }

          required={options?.required}

          placeholder={options?.placeholder}

          min={options?.min}

          max={options?.max}

          step={options?.step}

          maxLength={options?.maxLength}

          style={fieldStyle}

        />



        {getFieldError(key) && (

          <p style={{ color: "#b91c1c", fontSize: "12px", marginBottom: 0 }}>

            {getFieldError(key)}

          </p>

        )}

      </div>

    );

  }



  function textAreaField(

    key: "short_description" | "description" | "meta_description",

    label: string,

    rows = 4,

  ) {

    return (

      <div>

        <label htmlFor={key} style={labelStyle}>

          {label}

        </label>



        <textarea

          id={key}

          rows={rows}

          value={form[key]}

          onChange={(event) => updateField(key, event.target.value)}

          style={{ ...fieldStyle, resize: "vertical" }}

        />



        {getFieldError(key) && (

          <p style={{ color: "#b91c1c", fontSize: "12px", marginBottom: 0 }}>

            {getFieldError(key)}

          </p>

        )}

      </div>

    );

  }



  function checkboxField(

    key:
      | "is_active"
      | "is_featured"
      | "is_new"
      | "is_adult"
      | "is_taxable"
      | "is_returnable",

    label: string,

  ) {

    return (

      <label

        style={{

          display: "flex",

          alignItems: "center",

          gap: "9px",

          border: "1px solid #e5e7eb",

          borderRadius: "10px",

          padding: "13px",

          cursor: "pointer",

          background: "#fff",

        }}

      >

        <input

          type="checkbox"

          checked={form[key]}

          onChange={(event) => updateField(key, event.target.checked)}

        />

        <span style={{ fontSize: "14px" }}>{label}</span>

      </label>

    );

  }



  if (loading) {

    return (

      <div dir="rtl" style={{ padding: "30px", color: "#6b7280" }}>

        در حال دریافت اطلاعات فرم...

      </div>

    );

  }



  return (

    <div
      dir="rtl"
      style={{ color: "#111827", width: "100%", maxWidth: "none", minWidth: 0 }}
    >

      <div

        style={{

          display: "flex",

          justifyContent: "space-between",

          alignItems: "center",

          flexWrap: "wrap",

          gap: "12px",

          marginBottom: "24px",

        }}

      >

        <div>

          <h1 style={{ margin: "0 0 8px", fontSize: "26px", fontWeight: 800 }}>

            {isEdit ? "ویرایش محصول" : "افزودن محصول جدید"}

          </h1>

          <p style={{ color: "#6b7280", margin: 0, fontSize: "14px" }}>

            اطلاعات محصول را کامل کنید؛ با «ذخیره تغییرات و ادامه» در همین صفحه

            می‌مانید و لازم نیست فرم را دوباره باز کنید.

          </p>

        </div>



        <Link

          to="/admin/products"

          style={{

            textDecoration: "none",

            border: "1px solid #d1d5db",

            color: "#374151",

            borderRadius: "9px",

            padding: "10px 14px",

            fontSize: "13px",

          }}

        >

          بازگشت به محصولات

        </Link>

      </div>



      {error && (

        <div

          role="alert"

          style={{

            background: "#fef2f2",

            border: "1px solid #fecaca",

            color: "#b91c1c",

            borderRadius: "10px",

            padding: "14px 16px",

            marginBottom: "18px",

            lineHeight: 1.8,

          }}

        >

          {error}

        </div>

      )}



      <form className="admin-product-form" onSubmit={handleSubmit}>

        <section style={sectionStyle}>

          <h2 style={{ margin: "0 0 18px", fontSize: "17px" }}>

            اطلاعات اصلی محصول

          </h2>



          <div

            style={{

              display: "grid",

              gridTemplateColumns: "repeat(auto-fit, minmax(230px, 1fr))",

              gap: "18px",

            }}

          >

            <div>

              <label htmlFor="category_id" style={labelStyle}>

                دسته‌بندی *

              </label>

              <select

                id="category_id"

                value={form.category_id}

                onChange={(event) =>

                  updateField("category_id", event.target.value)

                }

                required

                style={fieldStyle}

              >

                <option value="">انتخاب دسته‌بندی</option>

                {categoriesForSelect.map((category) => (

                  <option key={category.id} value={category.id}>

                    {category.name}

                  </option>

                ))}

              </select>

              {getFieldError("category_id") && (

                <p style={{ color: "#b91c1c", fontSize: "12px" }}>

                  {getFieldError("category_id")}

                </p>

              )}

            </div>



            <div>

              <label htmlFor="brand_id" style={labelStyle}>

                برند

              </label>

              <select

                id="brand_id"

                value={form.brand_id}

                onChange={(event) =>

                  updateField("brand_id", event.target.value)

                }

                style={fieldStyle}

              >

                <option value="">بدون برند</option>

                {brands.map((brand) => (

                  <option key={brand.id} value={brand.id}>

                    {brand.name}

                  </option>

                ))}

              </select>

            </div>



            {textField("name", "نام محصول", {

              required: true,

              placeholder: "مثلاً سوتین بدون درز",

            })}

            {textField("sku", "کد محصول (SKU)", {

              required: true,

              placeholder: "مثلاً MED-1001",

            })}

            {textField("slug", "شناسه متنی (Slug)", {

              placeholder: "در صورت خالی بودن، خودکار ساخته می‌شود",

            })}

            {textField("thumbnail", "آدرس تصویر اصلی", {

              placeholder: "آدرس اینترنتی یا مسیر تصویر",

            })}

          </div>



          <div style={{ marginTop: "18px" }}>

            {textAreaField("short_description", "توضیح کوتاه", 2)}

          </div>



          {/* متن کارت ویترین: نام/توضیح صفحهٔ محصول و سئو را عوض نمی‌کند و
              فقط روی کارت (صفحهٔ محصولات، صفحهٔ اصلی، ریل و نمایش سریع)
              دیده می‌شود. خالی = نام و توضیح کوتاه خودِ محصول. */}
          <div style={{ marginTop: "18px" }}>

            <p style={labelStyle}>متن روی کارت محصول (اختیاری)</p>

            <p style={{ margin: "0 0 8px", fontSize: "12px", color: "#6b7280" }}>
              اگر خالی بماند، نام محصول و توضیح کوتاه روی کارت نمایش داده
              می‌شود. نمایش یا پنهان‌بودن هر بلوک کارت از «تنظیمات فروشگاه →
              کارت محصول» کنترل می‌شود.
            </p>

            {textField("card_title", "عنوان روی کارت", {
              maxLength: 60,
              placeholder: "پیش‌فرض: نام محصول",
            })}

            <div style={{ marginTop: "10px" }}>

              {textField("card_subtitle", "زیرعنوان روی کارت", {
                maxLength: 90,
                placeholder: "پیش‌فرض: توضیح کوتاه",
              })}

            </div>

          </div>



          <div style={{ marginTop: "18px" }}>

            {textAreaField("description", "توضیحات کامل محصول", 6)}

          </div>



          {form.thumbnail && (

            <div style={{ marginTop: "16px" }}>

              <p style={labelStyle}>پیش‌نمایش تصویر اصلی</p>

              <img

                src={imageUrl(form.thumbnail)}

                alt="پیش‌نمایش محصول"

                onError={(event) => {

                  event.currentTarget.style.display = "none";

                }}

                style={{

                  width: "130px",

                  height: "130px",

                  objectFit: "cover",

                  borderRadius: "10px",

                  border: "1px solid #e5e7eb",

                }}

              />

            </div>

          )}

        </section>



        <section style={sectionStyle}>

          <h2 style={{ margin: "0 0 10px", fontSize: "17px" }}>تصاویر محصول</h2>



          {isEdit && id ? (

            <>

              <p

                style={{

                  color: "#6b7280",

                  fontSize: "13px",

                  lineHeight: 1.9,

                  marginTop: 0,

                }}

              >

                می‌توانید چند تصویر انتخاب کنید. فرمت مجاز JPG، PNG و WebP و

                حداکثر حجم هر تصویر ۵ مگابایت است. اولین تصویر محصول در صورت

                نداشتن تصویر اصلی، به‌عنوان تصویر اصلی تنظیم می‌شود.

              </p>



              <div

                style={{

                  display: "flex",

                  flexWrap: "wrap",

                  alignItems: "center",

                  gap: "10px",

                  marginBottom: "18px",

                }}

              >

                <input

                  type="file"

                  accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"

                  multiple

                  onChange={(event) =>

                    setSelectedFiles(Array.from(event.target.files ?? []))

                  }

                  style={{

                    ...fieldStyle,

                    maxWidth: "440px",

                    flex: "1 1 260px",

                  }}

                />



                <button

                  type="button"

                  onClick={() => void handleImageUpload()}

                  disabled={uploadingImages || selectedFiles.length === 0}

                  style={{

                    border: 0,

                    background:

                      uploadingImages || selectedFiles.length === 0

                        ? "#93c5fd"

                        : "#2563eb",

                    color: "#fff",

                    borderRadius: "9px",

                    padding: "12px 18px",

                    cursor:

                      uploadingImages || selectedFiles.length === 0

                        ? "not-allowed"

                        : "pointer",

                    fontFamily: "inherit",

                    fontWeight: 700,

                  }}

                >

                  {uploadingImages

                    ? "در حال آپلود..."

                    : `آپلود تصاویر${selectedFiles.length ? ` (${selectedFiles.length})` : ""}`}

                </button>

              </div>



              {selectedFiles.length > 0 && (

                <p style={{ fontSize: "13px", color: "#374151" }}>

                  فایل‌های انتخاب‌شده:{" "}

                  {selectedFiles.map((file) => file.name).join("، ")}

                </p>

              )}



              {images.length === 0 ? (

                <div

                  style={{

                    padding: "24px",

                    border: "1px dashed #d1d5db",

                    borderRadius: "10px",

                    color: "#6b7280",

                    textAlign: "center",

                    fontSize: "14px",

                  }}

                >

                  هنوز تصویری برای این محصول ثبت نشده است.

                </div>

              ) : (

                <div

                  style={{

                    display: "grid",

                    gridTemplateColumns:

                      "repeat(auto-fill, minmax(190px, 1fr))",

                    gap: "16px",

                  }}

                >

                  {images.map((image) => {

                    const busy = imageBusyId === image.id;



                    return (

                      <div

                        key={image.id}

                        style={{

                          border: image.is_primary

                            ? "2px solid #2563eb"

                            : "1px solid #e5e7eb",

                          borderRadius: "12px",

                          padding: "10px",

                          background: "#fff",

                          minWidth: 0,

                        }}

                      >

                        <div

                          style={{

                            position: "relative",

                            marginBottom: "10px",

                          }}

                        >

                          <img

                            src={imageUrl(image.path)}

                            alt={image.alt || "تصویر محصول"}

                            onError={(event) => {

                              event.currentTarget.style.opacity = "0.2";

                            }}

                            style={{

                              width: "100%",

                              height: "165px",

                              objectFit: "contain",

                              borderRadius: "8px",

                              background: "#f9fafb",

                            }}

                          />



                          {image.is_primary && (

                            <span

                              style={{

                                position: "absolute",

                                top: "8px",

                                right: "8px",

                                background: "#2563eb",

                                color: "#fff",

                                borderRadius: "6px",

                                padding: "5px 8px",

                                fontSize: "11px",

                                fontWeight: 700,

                              }}

                            >

                              تصویر اصلی

                            </span>

                          )}

                        </div>



                        <div

                          style={{

                            display: "grid",

                            gap: "8px",

                          }}

                        >

                          {!image.is_primary && (

                            <button

                              type="button"

                              disabled={busy || imageBusyId !== null}

                              onClick={() => void handleSetPrimary(image)}

                              style={{

                                border: "1px solid #2563eb",

                                background: "#eff6ff",

                                color: "#1d4ed8",

                                padding: "9px",

                                borderRadius: "8px",

                                cursor: busy ? "wait" : "pointer",

                                fontFamily: "inherit",

                                fontSize: "12px",

                                fontWeight: 700,

                              }}

                            >

                              {busy

                                ? "در حال انجام..."

                                : "انتخاب به‌عنوان تصویر اصلی"}

                            </button>

                          )}



                          <button

                            type="button"

                            disabled={busy || imageBusyId !== null}

                            onClick={() => void handleDeleteImage(image)}

                            style={{

                              border: "1px solid #fecaca",

                              background: "#fef2f2",

                              color: "#b91c1c",

                              padding: "9px",

                              borderRadius: "8px",

                              cursor: busy ? "wait" : "pointer",

                              fontFamily: "inherit",

                              fontSize: "12px",

                              fontWeight: 700,

                            }}

                          >

                            {busy ? "در حال انجام..." : "حذف تصویر"}

                          </button>

                        </div>

                      </div>

                    );

                  })}

                </div>

              )}

            </>

          ) : (

            <p

              style={{

                color: "#6b7280",

                fontSize: "13px",

                lineHeight: 1.9,

                marginBottom: 0,

              }}

            >

              برای افزودن تصاویر، ابتدا محصول را ثبت کنید؛ سپس آن را از فهرست

              محصولات باز کنید و وارد صفحه ویرایش شوید.

            </p>

          )}

        </section>



        <section style={sectionStyle}>
          <div
            style={{
              display: "flex",
              alignItems: "center",
              justifyContent: "space-between",
              flexWrap: "wrap",
              gap: 12,
              marginBottom: 10,
            }}
          >
            <h2 style={{ margin: 0, fontSize: "17px" }}>تنوع‌های محصول</h2>
            <button
              type="button"
              onClick={addVariant}
              style={{
                border: "1px solid #587b5b",
                background: "#edf4e9",
                color: "#385e3e",
                borderRadius: 9,
                padding: "9px 14px",
                fontFamily: "inherit",
                fontWeight: 700,
                cursor: "pointer",
              }}
            >
              + افزودن تنوع
            </button>
          </div>

          <p style={{ color: "#6b7280", fontSize: 13, lineHeight: 1.9, marginTop: 0 }}>
            هر تنوع مانند رنگ، سایز یا بسته‌بندی، موجودی و کد SKU مستقل دارد. اگر قیمت تنوع خالی باشد، قیمت اصلی محصول استفاده می‌شود. تنوع‌های قبلاً فروخته‌شده را حذف نکنید؛ آن‌ها را غیرفعال کنید.
          </p>

          {variants.length === 0 ? (
            <div style={{ border: "1px dashed #d1d5db", borderRadius: 10, padding: 20, color: "#6b7280", textAlign: "center", fontSize: 13 }}>
              هنوز تنوعی برای این محصول تعریف نشده است. در این حالت قیمت و موجودی اصلی محصول استفاده می‌شود.
            </div>
          ) : (
            <div style={{ display: "grid", gap: 14 }}>
              {variants.map((variant, index) => (
                <div
                  key={variant.id ?? `new-${index}`}
                  style={{
                    border: variant.is_active ? "1px solid #dce4d7" : "1px solid #e5e7eb",
                    background: variant.is_active ? "#fffefa" : "#f9fafb",
                    borderRadius: 12,
                    padding: 15,
                    opacity: variant.is_active ? 1 : 0.72,
                  }}
                >
                  <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", gap: 10, marginBottom: 13 }}>
                    <strong style={{ fontSize: 14, color: "#344b3a" }}>تنوع {index + 1}{variant.id ? ` · شناسه ${variant.id}` : " · جدید"}</strong>
                    <div style={{ display: "flex", alignItems: "center", gap: 10 }}>
                      <label style={{ display: "inline-flex", alignItems: "center", gap: 6, fontSize: 12, color: "#374151" }}>
                        <input type="checkbox" checked={variant.is_active} onChange={(event) => updateVariant(index, "is_active", event.target.checked)} />
                        فعال
                      </label>
                      <button type="button" onClick={() => removeVariant(index)} style={{ border: "1px solid #fecaca", background: "#fef2f2", color: "#b91c1c", borderRadius: 8, padding: "7px 10px", fontFamily: "inherit", fontSize: 12, cursor: "pointer" }}>
                        {variant.id ? "غیرفعال‌سازی" : "حذف"}
                      </button>
                    </div>
                  </div>

                  <div style={{ display: "grid", gridTemplateColumns: "repeat(auto-fit, minmax(180px, 1fr))", gap: 12 }}>
                    <div>
                      <label style={labelStyle}>نام تنوع *</label>
                      <input value={variant.name} onChange={(event) => updateVariant(index, "name", event.target.value)} placeholder="مثلاً سایز متوسط" style={fieldStyle} disabled={!variant.is_active} />
                    </div>
                    <div>
                      <label style={labelStyle}>سایز (برای فیلتر فروشگاه)</label>
                      <input value={variant.size} maxLength={50} onChange={(event) => updateVariant(index, "size", event.target.value)} placeholder="مثلاً 75B؛ خالی = از نام تنوع" style={{ ...fieldStyle, direction: "ltr", textAlign: "right" }} disabled={!variant.is_active} />
                    </div>
                    <div>
                      <label style={labelStyle}>کد SKU تنوع *</label>
                      <input value={variant.sku} onChange={(event) => updateVariant(index, "sku", event.target.value)} placeholder="مثلاً ITEM-M" style={{ ...fieldStyle, direction: "ltr", textAlign: "right" }} disabled={!variant.is_active} />
                    </div>
                    <div>
                      <label style={labelStyle}>قیمت اختصاصی (تومان)</label>
                      <input type="number" min="0" step="1" value={variant.price} onChange={(event) => updateVariant(index, "price", event.target.value)} placeholder="خالی = قیمت محصول" style={fieldStyle} disabled={!variant.is_active} />
                    </div>
                    <div>
                      <label style={labelStyle}>قیمت قبل از تخفیف</label>
                      <input type="number" min="0" step="1" value={variant.compare_price} onChange={(event) => updateVariant(index, "compare_price", event.target.value)} placeholder="اختیاری" style={fieldStyle} disabled={!variant.is_active} />
                    </div>
                    <div>
                      <label style={labelStyle}>موجودی تنوع *</label>
                      <input type="number" min="0" step="1" value={variant.stock} onChange={(event) => updateVariant(index, "stock", event.target.value)} style={fieldStyle} disabled={!variant.is_active} />
                    </div>
                    <div>
                      <label style={labelStyle}>مسیر یا URL تصویر تنوع</label>
                      <input value={variant.image} onChange={(event) => updateVariant(index, "image", event.target.value)} placeholder="اختیاری؛ در نبود آن تصویر محصول نمایش داده می‌شود" style={fieldStyle} disabled={!variant.is_active} />
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </section>

        {/* پالت رنگ محصول */}
        <section style={sectionStyle}>
          <div
            style={{
              display: "flex",
              alignItems: "center",
              justifyContent: "space-between",
              flexWrap: "wrap",
              gap: 12,
              marginBottom: 10,
            }}
          >
            <h2 style={{ margin: 0, fontSize: "17px" }}>رنگ‌های محصول</h2>
            <button
              type="button"
              onClick={() => addColor()}
              style={{
                border: "1px solid #587b5b",
                background: "#edf4e9",
                color: "#385e3e",
                borderRadius: 9,
                padding: "9px 14px",
                fontFamily: "inherit",
                fontWeight: 700,
                cursor: "pointer",
              }}
            >
              + افزودن رنگ
            </button>
          </div>

          <p style={{ color: "#6b7280", fontSize: 13, lineHeight: 1.9, marginTop: 0 }}>
            رنگ‌هایی که اینجا تعریف می‌شود در صفحهٔ محصول به شکل سواچ به مشتری
            نشان داده می‌شود و او باید یکی را انتخاب کند. برای هر رنگ می‌توانید
            تصویر اختصاصی بگذارید تا با انتخاب آن رنگ، تصویر گالری عوض شود.
            فیلد «موجودی این رنگ» هم تعداد فعلی همان رنگ را برای اطلاع شما
            نگه می‌دارد؛ موجودی رسمی کالا همچنان در فیلد «موجودی» بالای صفحه و
            روی تنوع‌هاست.
          </p>

          <div style={{ display: "flex", flexWrap: "wrap", gap: 8, marginBottom: 14 }}>
            <span style={{ fontSize: 12, color: "#6b7280", alignSelf: "center" }}>
              افزودن سریع:
            </span>

            {COLOR_PRESETS.map((preset) => (
              <button
                key={preset.name}
                type="button"
                onClick={() => addColor(preset)}
                style={{
                  display: "inline-flex",
                  alignItems: "center",
                  gap: 6,
                  border: "1px solid #dce4d7",
                  background: "#fffefa",
                  borderRadius: 999,
                  padding: "5px 10px",
                  fontFamily: "inherit",
                  fontSize: 12,
                  cursor: "pointer",
                  color: "#344b3a",
                }}
              >
                <span
                  style={{
                    width: 12,
                    height: 12,
                    borderRadius: 999,
                    background: preset.hex,
                    border: "1px solid rgba(0,0,0,.15)",
                  }}
                />
                {preset.name}
              </button>
            ))}
          </div>

          {colors.length === 0 ? (
            <div
              style={{
                border: "1px dashed #d1d5db",
                borderRadius: 10,
                padding: 20,
                color: "#6b7280",
                textAlign: "center",
                fontSize: 13,
              }}
            >
              هنوز رنگی تعریف نشده است؛ در این حالت مشتری فقط تنوع یا محصول
              ساده را می‌بیند.
            </div>
          ) : (
            <div style={{ display: "grid", gap: 12 }}>
              {colors.map((color, index) => (
                <div
                  key={color.id ?? `new-color-${index}`}
                  style={{
                    border: color.is_active
                      ? "1px solid #dce4d7"
                      : "1px solid #e5e7eb",
                    background: color.is_active ? "#fffefa" : "#f9fafb",
                    borderRadius: 12,
                    padding: 14,
                    opacity: color.is_active ? 1 : 0.72,
                  }}
                >
                  <div
                    style={{
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "space-between",
                      gap: 10,
                      marginBottom: 12,
                    }}
                  >
                    <strong style={{ fontSize: 13, color: "#344b3a" }}>
                      رنگ {index + 1}
                      {color.id ? ` · شناسه ${color.id}` : " · جدید"}
                    </strong>

                    <div style={{ display: "flex", alignItems: "center", gap: 10 }}>
                      <label
                        style={{
                          display: "inline-flex",
                          alignItems: "center",
                          gap: 6,
                          fontSize: 12,
                          color: "#374151",
                        }}
                      >
                        <input
                          type="checkbox"
                          checked={color.is_active}
                          onChange={(event) =>
                            updateColor(index, {
                              is_active: event.target.checked,
                            })
                          }
                        />
                        فعال
                      </label>

                      <button
                        type="button"
                        onClick={() => removeColor(index)}
                        style={{
                          border: "1px solid #fecaca",
                          background: "#fef2f2",
                          color: "#b91c1c",
                          borderRadius: 8,
                          padding: "7px 10px",
                          fontFamily: "inherit",
                          fontSize: 12,
                          cursor: "pointer",
                        }}
                      >
                        حذف
                      </button>
                    </div>
                  </div>

                  <div
                    style={{
                      display: "grid",
                      gridTemplateColumns: "repeat(auto-fit, minmax(180px, 1fr))",
                      gap: 12,
                    }}
                  >
                    <div>
                      <label style={labelStyle}>نام رنگ *</label>
                      <input
                        value={color.name}
                        onChange={(event) =>
                          updateColor(index, { name: event.target.value })
                        }
                        placeholder="مثلاً مشکی"
                        style={fieldStyle}
                        disabled={!color.is_active}
                      />
                    </div>

                    <div>
                      <label style={labelStyle}>کد رنگ</label>
                      <div style={{ display: "flex", alignItems: "center", gap: 8 }}>
                        <input
                          type="color"
                          value={isValidHex(color.hex) ? color.hex : "#111111"}
                          onChange={(event) =>
                            updateColor(index, { hex: event.target.value })
                          }
                          disabled={!color.is_active}
                          style={{
                            width: 44,
                            height: 38,
                            padding: 2,
                            border: "1px solid #d1d5db",
                            borderRadius: 8,
                            background: "#fff",
                            cursor: "pointer",
                          }}
                        />
                        <input
                          value={color.hex}
                          onChange={(event) =>
                            updateColor(index, { hex: event.target.value })
                          }
                          placeholder="#111111"
                          style={{
                            ...fieldStyle,
                            direction: "ltr",
                            textAlign: "right",
                          }}
                          disabled={!color.is_active}
                        />
                      </div>
                    </div>
                    <div>
                      <label style={labelStyle}>تصویر این رنگ (اختیاری)</label>
                      <input
                        value={color.image}
                        onChange={(event) =>
                          updateColor(index, { image: event.target.value })
                        }
                        placeholder="مسیر یا آدرس تصویر"
                        style={fieldStyle}
                        disabled={!color.is_active}
                      />
                    </div>

                    <div>
                      <label style={labelStyle}>موجودی این رنگ (عدد)</label>
                      <input
                        type="number"
                        inputMode="numeric"
                        min={0}
                        step={1}
                        value={color.stock}
                        onChange={(event) =>
                          updateColor(index, { stock: event.target.value })
                        }
                        placeholder="مثلاً ۵ (خالی = ثبت نشده)"
                        style={fieldStyle}
                        disabled={!color.is_active}
                      />
                      <p
                        style={{
                          color: "#6b7280",
                          fontSize: 11,
                          lineHeight: 1.8,
                          margin: "6px 0 0",
                        }}
                      >
                        فقط برای اطلاع شماست؛ خالی بگذارید یعنی «ثبت نشده» و
                        عدد صفر یعنی «تمام شده».
                      </p>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}

        </section>

        {/* ماتریس موجودی سایز × رنگ */}
        <section style={sectionStyle}>
          <h2 style={{ margin: "0 0 6px", fontSize: "17px" }}>
            موجودی هر رنگ در هر سایز
          </h2>

          <p style={{ color: "#6b7280", fontSize: 13, lineHeight: 1.9, marginTop: 0 }}>
            برای هر سایز مشخص کنید از هر رنگ چند عدد موجود است. این عدد
            اطلاعاتی است؛ موجودی رسمی سفارش‌ها همچنان از «موجودی تنوع» و
            «موجودی» بالای صفحه کم می‌شود. خانهٔ خالی یعنی «ثبت نشده» و عدد
            صفر یعنی «این رنگ در این سایز تمام شده».
          </p>

          {variants.length === 0 || colors.length === 0 ? (
            <p
              style={{
                color: "#9a3412",
                background: "#fff7ed",
                border: "1px solid #fed7aa",
                borderRadius: 9,
                padding: "10px 12px",
                fontSize: 13,
                margin: 0,
              }}
            >
              برای ثبت این ماتریس اول حداقل یک تنوع (سایز) و یک رنگ اضافه کنید.
            </p>
          ) : (
            <div style={{ overflowX: "auto" }}>
              <table style={{ borderCollapse: "collapse", width: "100%", minWidth: 420 }}>
                <thead>
                  <tr>
                    <th
                      scope="col"
                      style={{
                        ...matrixCellStyle,
                        textAlign: "right",
                        background: "#f6f8f4",
                      }}
                    >
                      سایز / رنگ
                    </th>

                    {colors.map((color, colorIndex) => (
                      <th
                        key={color.id ?? `new-color-${colorIndex}`}
                        scope="col"
                        style={{ ...matrixCellStyle, background: "#f6f8f4" }}
                      >
                        <span
                          style={{
                            display: "inline-flex",
                            alignItems: "center",
                            gap: 6,
                          }}
                        >
                          <span
                            aria-hidden="true"
                            style={{
                              width: 12,
                              height: 12,
                              borderRadius: 999,
                              border: "1px solid #d1d5db",
                              background: isValidHex(color.hex)
                                ? color.hex
                                : "#e5e7eb",
                            }}
                          />
                          {color.name.trim() || `رنگ ${colorIndex + 1}`}
                        </span>
                      </th>
                    ))}
                  </tr>
                </thead>

                <tbody>
                  {variants.map((variant, variantIndex) => (
                    <tr key={variant.id ?? `new-variant-${variantIndex}`}>
                      <th
                        scope="row"
                        style={{
                          ...matrixCellStyle,
                          textAlign: "right",
                          fontWeight: 700,
                        }}
                      >
                        {variant.name.trim() || `تنوع ${variantIndex + 1}`}
                        {!variant.is_active && (
                          <span
                            style={{ color: "#9ca3af", fontSize: 11, marginRight: 6 }}
                          >
                            (غیرفعال)
                          </span>
                        )}
                      </th>

                      {colors.map((color, colorIndex) => (
                        <td key={colorIndex} style={matrixCellStyle}>
                          <input
                            type="number"
                            inputMode="numeric"
                            min={0}
                            step={1}
                            value={
                              variantColorMatrix[
                                `${variantIndex}:${colorIndex}`
                              ] ?? ""
                            }
                            onChange={(event) =>
                              updateVariantColorStock(
                                variantIndex,
                                colorIndex,
                                event.target.value,
                              )
                            }
                            placeholder="—"
                            disabled={!variant.is_active || !color.is_active}
                            style={{
                              ...fieldStyle,
                              width: 78,
                              textAlign: "center",
                              direction: "ltr",
                            }}
                          />
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>

        <section style={sectionStyle}>
          <div
            style={{
              display: "flex",
              alignItems: "center",
              justifyContent: "space-between",
              flexWrap: "wrap",
              gap: 12,
              marginBottom: 10,
            }}
          >
            <h2 style={{ margin: 0, fontSize: "17px" }}>پک چندعددی</h2>

            <label
              style={{
                display: "inline-flex",
                alignItems: "center",
                gap: 8,
                fontSize: 13,
                color: "#374151",
                cursor: "pointer",
              }}
            >
              <input
                type="checkbox"
                checked={isPack}
                onChange={togglePackMode}
              />
              این محصول یک پک است
            </label>
          </div>

          <p style={{ color: "#6b7280", fontSize: 13, lineHeight: 1.9, marginTop: 0 }}>
            برای محصولاتی مثل «پک سه‌عددی شورت» این گزینه را فعال کنید و قطعات
            پک را همراه با رنگ‌های مجاز هر قطعه تعریف کنید. مشتری در صفحهٔ محصول
            برای هر قطعه رنگ انتخاب می‌کند و ترکیب انتخابی در سفارش ذخیره می‌شود.
            رنگ‌های مجاز از فهرست «رنگ‌های محصول» بالا انتخاب می‌شوند.
          </p>

          {isPack && (
            <>
              <div style={{ display: "grid", gap: 12 }}>
                {packItems.map((item, index) => (
                  <div
                    key={`pack-${index}`}
                    style={{
                      border: "1px solid #dce4d7",
                      background: "#fffefa",
                      borderRadius: 12,
                      padding: 14,
                    }}
                  >
                    <div
                      style={{
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                        gap: 10,
                        marginBottom: 12,
                      }}
                    >
                      <strong style={{ fontSize: 13, color: "#344b3a" }}>
                        قطعهٔ {index + 1}
                      </strong>

                      <button
                        type="button"
                        onClick={() => removePackItem(index)}
                        style={{
                          border: "1px solid #fecaca",
                          background: "#fef2f2",
                          color: "#b91c1c",
                          borderRadius: 8,
                          padding: "7px 10px",
                          fontFamily: "inherit",
                          fontSize: 12,
                          cursor: "pointer",
                        }}
                      >
                        حذف قطعه
                      </button>
                    </div>

                    <div
                      style={{
                        display: "grid",
                        gridTemplateColumns:
                          "repeat(auto-fit, minmax(180px, 1fr))",
                        gap: 12,
                      }}
                    >
                      <div>
                        <label style={labelStyle}>نام قطعه *</label>
                        <input
                          value={item.name}
                          onChange={(event) =>
                            updatePackItem(index, { name: event.target.value })
                          }
                          placeholder="مثلاً شورت اول"
                          style={fieldStyle}
                        />
                      </div>

                      <div>
                        <label style={labelStyle}>تعداد در پک</label>
                        <input
                          type="number"
                          min="1"
                          step="1"
                          value={item.quantity}
                          onChange={(event) =>
                            updatePackItem(index, {
                              quantity: event.target.value,
                            })
                          }
                          style={fieldStyle}
                        />
                      </div>
                    </div>

                    <div style={{ marginTop: 12 }}>
                      <label style={labelStyle}>رنگ‌های مجاز این قطعه</label>

                      {colors.filter((color) => color.name.trim() !== "")
                        .length === 0 ? (
                        <p
                          style={{
                            margin: 0,
                            fontSize: 12,
                            color: "#b45309",
                          }}
                        >
                          ابتدا در بخش «رنگ‌های محصول» رنگ اضافه کنید تا بتوانید
                          برای این قطعه رنگ انتخاب کنید.
                        </p>
                      ) : (
                        <div style={{ display: "flex", flexWrap: "wrap", gap: 8 }}>
                          {colors
                            .filter((color) => color.name.trim() !== "")
                            .map((color) => {
                              const colorName = color.name.trim();
                              const selected = item.colors.includes(colorName);

                              return (
                                <label
                                  key={`${index}-${colorName}`}
                                  style={{
                                    display: "inline-flex",
                                    alignItems: "center",
                                    gap: 6,
                                    border: selected
                                      ? "1px solid #587b5b"
                                      : "1px solid #dce4d7",
                                    background: selected ? "#edf4e9" : "#fff",
                                    borderRadius: 999,
                                    padding: "5px 10px",
                                    fontSize: 12,
                                    cursor: "pointer",
                                    color: "#344b3a",
                                  }}
                                >
                                  <input
                                    type="checkbox"
                                    checked={selected}
                                    onChange={() =>
                                      togglePackItemColor(index, colorName)
                                    }
                                  />
                                  <span
                                    style={{
                                      width: 12,
                                      height: 12,
                                      borderRadius: 999,
                                      background: isValidHex(color.hex)
                                        ? color.hex
                                        : "#e5e7eb",
                                      border: "1px solid rgba(0,0,0,.15)",
                                    }}
                                  />
                                  {colorName}
                                </label>
                              );
                            })}
                        </div>
                      )}
                    </div>
                  </div>
                ))}
              </div>

              <button
                type="button"
                onClick={addPackItem}
                style={{
                  marginTop: 12,
                  border: "1px solid #587b5b",
                  background: "#edf4e9",
                  color: "#385e3e",
                  borderRadius: 9,
                  padding: "9px 14px",
                  fontFamily: "inherit",
                  fontWeight: 700,
                  cursor: "pointer",
                }}
              >
                + افزودن قطعه
              </button>
            </>
          )}
        </section>

        <section style={sectionStyle}>

          <h2 style={{ margin: "0 0 18px", fontSize: "17px" }}>

            قیمت و موجودی

          </h2>



          <div

            style={{

              display: "grid",

              gridTemplateColumns: "repeat(auto-fit, minmax(200px, 1fr))",

              gap: "18px",

            }}

          >

            {textField("price", "قیمت (تومان) *", {

              type: "number",

              required: true,

              min: "0",

              step: "1",

            })}

            {textField("compare_price", "قیمت قبل از تخفیف", {

              type: "number",

              min: "0",

              step: "1",

            })}

            {textField("discount_percent", "درصد تخفیف", {

              type: "number",

              min: "0",

              max: "100",

              step: "0.01",

            })}

            {textField("stock", "موجودی انبار", {

              type: "number",

              min: "0",

              step: "1",

              required: true,

            })}

            {textField("weight", "وزن محصول", {

              type: "number",

              min: "0",

              step: "0.01",

              placeholder: "اختیاری",

            })}

          </div>

        </section>



        <section style={sectionStyle}>

          <h2 style={{ margin: "0 0 18px", fontSize: "17px" }}>

            وضعیت و نمایش محصول

          </h2>



          <div

            style={{

              display: "grid",

              gridTemplateColumns: "repeat(auto-fit, minmax(190px, 1fr))",

              gap: "12px",

            }}

          >

            {checkboxField("is_active", "محصول فعال باشد")}

            {checkboxField("is_featured", "محصول ویژه باشد")}

            {checkboxField("is_new", "محصول جدید باشد")}

            {checkboxField(
              "is_adult",
              "کالای ویژهٔ بزرگسالان (۱۸+) — فقط در صفحهٔ «بخش ویژه ۱۸+» نمایش داده شود",
            )}

            {checkboxField("is_taxable", "مشمول ارزش افزوده")}

          </div>

        </section>



        <section style={sectionStyle}>

          <h2 style={{ margin: "0 0 6px", fontSize: "17px" }}>

            ضمانت بازگشت کالا

          </h2>

          <p
            style={{
              margin: "0 0 16px",
              fontSize: "13px",
              lineHeight: 1.9,
              color: "#6b7280",
            }}
          >

            کالاهای بهداشتی (مثل لباس زیر) مرجوعی ندارند؛ برای این محصولات این
            گزینه را خاموش کنید تا نشان «ضمانت بازگشت» از صفحهٔ محصول حذف شود
            و به‌جای آن پیام «این کالا امکان مرجوعی ندارد» نمایش داده شود.

          </p>

          <div
            style={{
              display: "grid",
              gridTemplateColumns: "repeat(auto-fit, minmax(190px, 1fr))",
              gap: "12px",
            }}
          >

            {checkboxField("is_returnable", "ضمانت بازگشت کالا دارد")}

          </div>

        </section>



        <section style={sectionStyle}>

          <AdminProductSizeGuideEditor

            value={sizeGuide}

            onChange={setSizeGuide}

            variantNames={sizeGuideVariantNames}

            onUploadImage={handleSizeGuideImageUpload}

            uploadingImage={sizeGuideUploading}

            uploadError={sizeGuideUploadError}

          />

        </section>



        <section style={sectionStyle}>

          <h2 style={{ margin: "0 0 18px", fontSize: "17px" }}>اطلاعات سئو</h2>



          <div style={{ display: "grid", gap: "18px" }}>

            {textField("meta_title", "عنوان صفحه")}

            {textAreaField(

              "meta_description",

              "توضیحات صفحه برای موتورهای جست‌وجو",

              3,

            )}

          </div>

        </section>



        {savedNotice && (

          <div

            role="status"

            style={{

              display: "flex",

              justifyContent: "space-between",

              alignItems: "center",

              gap: "12px",

              flexWrap: "wrap",

              background: "#f0fdf4",

              border: "1px solid #bbf7d0",

              color: "#166534",

              borderRadius: "10px",

              padding: "12px 16px",

              marginBottom: "12px",

              lineHeight: 1.8,

            }}

          >

            <span>{savedNotice}</span>

            <Link

              to="/admin/products"

              style={{

                color: "#166534",

                fontSize: "13px",

                fontWeight: 700,

                textDecoration: "none",

              }}

            >

              بازگشت به فهرست محصولات

            </Link>

          </div>

        )}



        <div

          style={{

            display: "flex",

            justifyContent: "flex-start",

            gap: "10px",

            flexWrap: "wrap",

            marginTop: "10px",

            marginBottom: "30px",

            position: "sticky",

            bottom: 0,

            zIndex: 5,

            background: "#fff",

            borderTop: "1px solid #e5e7eb",

            padding: "12px 0",

          }}

        >

          <button

            type="submit"

            disabled={saving || uploadingImages}

            onClick={() => {

              submitIntentRef.current = "stay";

            }}

            style={{

              border: "1px solid #2563eb",

              background: saving || uploadingImages ? "#93c5fd" : "#2563eb",

              color: "#fff",

              padding: "12px 24px",

              borderRadius: "9px",

              cursor: saving || uploadingImages ? "wait" : "pointer",

              fontFamily: "inherit",

              fontSize: "14px",

              fontWeight: 700,

            }}

          >

            {saving

              ? "در حال ذخیره..."

              : isEdit

                ? "ذخیره تغییرات و ادامه"

                : "ثبت محصول و ادامه"}

          </button>



          <button

            type="submit"

            disabled={saving || uploadingImages}

            onClick={() => {

              submitIntentRef.current = "list";

            }}

            style={{

              border: "1px solid #6b7280",

              background: "#fff",

              color: "#374151",

              padding: "12px 20px",

              borderRadius: "9px",

              cursor: saving || uploadingImages ? "wait" : "pointer",

              fontFamily: "inherit",

              fontSize: "14px",

            }}

          >

            {isEdit ? "ذخیره و بازگشت به فهرست" : "ثبت محصول و بازگشت"}

          </button>



          <button

            type="button"

            disabled={saving || uploadingImages}

            onClick={() => navigate("/admin/products")}

            style={{

              border: "1px solid #d1d5db",

              background: "#fff",

              color: "#374151",

              padding: "12px 20px",

              borderRadius: "9px",

              cursor: saving || uploadingImages ? "wait" : "pointer",

              fontFamily: "inherit",

              fontSize: "14px",

            }}

          >

            انصراف

          </button>

        </div>

      </form>

    </div>

  );

}



export default AdminProductForm;
