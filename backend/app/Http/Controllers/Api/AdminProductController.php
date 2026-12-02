<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductPackItem;
use App\Models\ProductSizeGuide;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Inventory\StockLedger;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminProductController extends Controller
{
    public function __construct(private readonly StockLedger $ledger)
    {
    }

    /** حداکثر تعداد رنگ در پالت هر محصول. */
    private const MAX_COLORS = 15;

    /** حداکثر تعداد قطعهٔ پک برای هر محصول. */
    private const MAX_PACK_ITEMS = 12;

    /**
     * List products.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with(['category', 'brand', 'images']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $categoryId = $request->integer('category_id');

            /*
             * صفحهٔ دسته‌بندی‌ها با include_children محصولات زیردسته‌ها را هم
             * نشان می‌دهد؛ بدون این پرچم فقط محصولات مستقیم همان دسته
             * برگردانده می‌شوند.
             */
            if ($request->boolean('include_children')) {
                $query->whereIn(
                    'category_id',
                    $this->categoryTreeIds($categoryId)
                );
            } else {
                $query->where('category_id', $categoryId);
            }
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->integer('brand_id'));
        }

        $validated = $request->validate([
            'status' => [
                'nullable',
                'string',
                Rule::in(['active', 'inactive']),
            ],
            // فیلتر «کالاهای ویژهٔ ۱۸+» در فهرست پنل محصولات.
            'adult' => [
                'nullable',
                'string',
                Rule::in(['yes', 'no']),
            ],
            'per_page' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $status = $validated['status'] ?? null;

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if (($validated['adult'] ?? null) === 'yes') {
            $query->where('is_adult', true);
        } elseif (($validated['adult'] ?? null) === 'no') {
            $query->where('is_adult', false);
        }

        /*
         * مقدار نامعتبر per_page نباید بی‌صدا اصلاح شود؛
         * پاسخ 422 به کلاینت نشان می‌دهد درخواست اشتباه است.
         */
        $perPage = (int) ($validated['per_page'] ?? 15);

        $products = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    /**
     * Show one product with all variants, including inactive variants.
     */
    public function show(Product $product): JsonResponse
    {
        $product->load([
            'category',
            'brand',
            'images',
            'variants',
            'sizeGuide',
            'colors',
            'packItems',
            'variantColors',
        ]);

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    /**
     * Create a product and its variants.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->productRules());

        $validated = $this->blankToNull($validated, ['card_title', 'card_subtitle']);

        $variants = $validated['variants'] ?? [];
        unset($validated['variants']);

        $hasColors = array_key_exists('colors', $validated);
        $colors = $validated['colors'] ?? [];
        unset($validated['colors']);

        $hasPackItems = array_key_exists('pack_items', $validated);
        $packItems = $validated['pack_items'] ?? [];
        unset($validated['pack_items']);

        $hasSizeGuide = array_key_exists('size_guide', $validated);
        $sizeGuide = $validated['size_guide'] ?? null;
        unset($validated['size_guide']);

        $hasVariantColors = array_key_exists('variant_colors', $validated);
        $variantColors = $validated['variant_colors'] ?? [];
        unset($validated['variant_colors']);

        // موجودی اختیاری است؛ پیش‌فرض ستون دیتابیس صفر است.
        $validated['stock'] = $validated['stock'] ?? 0;

        $slugInput = trim((string) ($validated['slug'] ?? ''));

        $validated['slug'] = $this->makeUniqueSlug(
            $slugInput !== '' ? $slugInput : $validated['name']
        );

        $product = DB::transaction(function () use (
            $validated,
            $variants,
            $hasColors,
            $colors,
            $hasPackItems,
            $packItems,
            $hasSizeGuide,
            $sizeGuide,
            $hasVariantColors,
            $variantColors
        ) {
            $product = Product::create($validated);

            /*
             * موجودی اولیهٔ محصول در دفتر گردش موجودی ثبت می‌شود تا موجودی
             * فعلی انبار از روی همین ردیف‌ها قابل ردیابی باشد.
             */
            if ((int) $product->stock > 0) {
                $this->ledger->record(
                    (int) $product->id,
                    null,
                    (int) $product->stock,
                    StockMovement::TYPE_MANUAL,
                    (int) $product->stock,
                    null,
                    null,
                    'ثبت محصول با موجودی اولیه',
                );
            }

            $variantIdByIndex = $variants !== []
                ? $this->syncVariants($product, $variants)
                : [];

            $colorIdByIndex = $hasColors
                ? $this->syncColors($product, $colors)
                : [];

            if ($hasVariantColors) {
                $this->syncVariantColors(
                    $product,
                    $variantColors,
                    $variantIdByIndex,
                    $colorIdByIndex,
                );
            }

            if ($hasPackItems) {
                $this->syncPackItems($product, $packItems);
            }

            if ($hasSizeGuide) {
                $this->saveSizeGuide($product, $sizeGuide);
            }

            return $product;
        });

        $product->load([
            'category',
            'brand',
            'images',
            'variants',
            'sizeGuide',
            'colors',
            'packItems',
            'variantColors',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'محصول با موفقیت ایجاد شد.',
            'data' => $product,
        ], 201);
    }

    /**
     * Update a product and synchronize variants when the variants key exists.
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate($this->productRules($product));

        $validated = $this->blankToNull($validated, ['card_title', 'card_subtitle']);

        $hasVariants = array_key_exists('variants', $validated);
        $variants = $validated['variants'] ?? [];

        unset($validated['variants']);

        $hasColors = array_key_exists('colors', $validated);
        $colors = $validated['colors'] ?? [];

        unset($validated['colors']);

        $hasPackItems = array_key_exists('pack_items', $validated);
        $packItems = $validated['pack_items'] ?? [];

        unset($validated['pack_items']);

        $hasSizeGuide = array_key_exists('size_guide', $validated);
        $sizeGuide = $validated['size_guide'] ?? null;

        unset($validated['size_guide']);

        $hasVariantColors = array_key_exists('variant_colors', $validated);
        $variantColors = $validated['variant_colors'] ?? [];

        unset($validated['variant_colors']);

        if (array_key_exists('slug', $validated)) {
            $slugInput = trim((string) ($validated['slug'] ?? ''));

            if ($slugInput === '') {
                $slugInput = $validated['name'] ?? $product->name;
            }

            $validated['slug'] = $this->makeUniqueSlug(
                $slugInput,
                $product->id
            );
        }

        DB::transaction(function () use (
            $product,
            $validated,
            $variants,
            $hasVariants,
            $hasColors,
            $colors,
            $hasPackItems,
            $packItems,
            $hasSizeGuide,
            $sizeGuide,
            $hasVariantColors,
            $variantColors
        ) {
            $lockedProduct = Product::query()
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            $stockBefore = (int) $lockedProduct->stock;

            $lockedProduct->update($validated);

            $stockDelta = (int) $lockedProduct->stock - $stockBefore;

            if ($stockDelta !== 0) {
                $this->ledger->record(
                    (int) $lockedProduct->id,
                    null,
                    $stockDelta,
                    StockMovement::TYPE_MANUAL,
                    (int) $lockedProduct->stock,
                    null,
                    null,
                    'ویرایش دستی موجودی محصول',
                );
            }

            $variantIdByIndex = $hasVariants
                ? $this->syncVariants($lockedProduct, $variants)
                : [];

            $colorIdByIndex = $hasColors
                ? $this->syncColors($lockedProduct, $colors)
                : [];

            if ($hasVariantColors) {
                $this->syncVariantColors(
                    $lockedProduct,
                    $variantColors,
                    $variantIdByIndex,
                    $colorIdByIndex,
                );
            }

            if ($hasPackItems) {
                $this->syncPackItems($lockedProduct, $packItems);
            }

            if ($hasSizeGuide) {
                $this->saveSizeGuide($lockedProduct, $sizeGuide);
            }
        });

        $product->refresh()->load([
            'category',
            'brand',
            'images',
            'variants',
            'sizeGuide',
            'colors',
            'packItems',
            'variantColors',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'محصول با موفقیت ویرایش شد.',
            'data' => $product,
        ]);
    }

    /**
     * Update product active status.
     */
    public function updateStatus(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $product->update([
            'is_active' => $validated['is_active'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'وضعیت محصول به‌روزرسانی شد.',
            'data' => $product->fresh(),
        ]);
    }

    /**
     * انتقال گروهی محصولات انتخاب‌شده به یک دسته‌بندی.
     *
     * در صفحهٔ دسته‌بندی‌ها برای «افزودن محصول به دسته» و «انتقال به دستهٔ
     * دیگر» استفاده می‌شود. محصولات یکی‌یکی به‌روزرسانی می‌شوند (نه
     * update گروهی) تا رویداد مدل اجرا و کش ویترین پاک شود.
     */
    public function assignCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'product_ids' => ['required', 'array', 'min:1', 'max:200'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
        ], [
            'category_id.exists' => 'دسته‌بندی انتخاب‌شده معتبر نیست.',
            'product_ids.required' => 'حداقل یک محصول را انتخاب کنید.',
            'product_ids.max' => 'حداکثر ۲۰۰ محصول در هر بار قابل انتقال است.',
            'product_ids.*.exists' => 'یکی از محصولات انتخاب‌شده معتبر نیست.',
        ]);

        $categoryId = (int) $validated['category_id'];
        $moved = 0;

        DB::transaction(function () use ($validated, $categoryId, &$moved) {
            $products = Product::query()
                ->whereIn('id', $validated['product_ids'])
                ->get();

            foreach ($products as $product) {
                if ((int) $product->category_id === $categoryId) {
                    continue;
                }

                $product->update(['category_id' => $categoryId]);
                $moved++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => $moved === 0
                ? 'محصولات انتخاب‌شده از قبل در این دسته‌بندی بودند.'
                : 'محصولات انتخاب‌شده به این دسته‌بندی منتقل شدند.',
            'data' => [
                'category_id' => $categoryId,
                'moved' => $moved,
            ],
        ]);
    }

    /**
     * Delete a product only when it has never been used in an order.
     */
    public function destroy(Product $product): JsonResponse
    {
        $hasOrders = DB::table('order_items')
            ->where('product_id', $product->id)
            ->exists();

        if ($hasOrders) {
            return response()->json([
                'success' => false,
                'message' => 'این محصول در سفارش‌ها استفاده شده و امکان حذف آن وجود ندارد.',
            ], 409);
        }

        $imagePaths = [];

        foreach ($product->images as $image) {
            if (! empty($image->path)) {
                $imagePaths[] = $image->path;
            }
        }

        if ($product->sizeGuide && ! empty($product->sizeGuide->measure_image)) {
            $imagePaths[] = $product->sizeGuide->measure_image;
        }

        if (! empty($product->thumbnail)) {
            $imagePaths[] = $product->thumbnail;
        }

        DB::transaction(function () use ($product) {
            $product->images()->delete();
            $product->variants()->delete();
            $product->sizeGuide()->delete();
            $product->delete();
        });

        foreach (array_unique($imagePaths) as $path) {
            $cleanPath = ltrim(str_replace('storage/', '', $path), '/');

            if (Storage::disk('public')->exists($cleanPath)) {
                Storage::disk('public')->delete($cleanPath);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'محصول با موفقیت حذف شد.',
        ]);
    }

    /**
     * Product validation rules.
     */
    private function productRules(?Product $product = null): array
    {
        $isUpdate = $product !== null;

        /*
         * هنگام ویرایش، فیلدهای اصلی اختیاری‌اند تا ویرایش جزئی
         * (مثلاً فقط تغییر وضعیت مالیات) ممکن باشد. اگر فیلدی
         * ارسال شود، همچنان نمی‌تواند خالی باشد.
         */
        $presence = $isUpdate
            ? ['sometimes', 'required']
            : ['required'];

        return [
            'category_id' => [
                ...$presence,
                'integer',
                'exists:categories,id',
            ],

            'brand_id' => [
                'nullable',
                'integer',
                'exists:brands,id',
            ],

            'name' => [
                ...$presence,
                'string',
                'max:255',
            ],

            'slug' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'sku' => [
                ...$presence,
                'string',
                'max:255',
                Rule::unique('products', 'sku')->ignore($product?->id),
            ],

            'short_description' => [
                'nullable',
                'string',
            ],

            /*
             * متن اختصاصی کارت ویترین؛ کوتاه‌تر از نام/توضیح صفحهٔ محصول
             * است چون روی کارت حداکثر دو خط جا دارد.
             */
            'card_title' => [
                'nullable',
                'string',
                'max:60',
            ],

            'card_subtitle' => [
                'nullable',
                'string',
                'max:90',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'price' => [
                ...$presence,
                'numeric',
                'min:0',
            ],

            'compare_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'discount_percent' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'stock' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'weight' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'thumbnail' => [
                'nullable',
                'string',
                'max:255',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'is_featured' => [
                'sometimes',
                'boolean',
            ],

            'is_new' => [
                'sometimes',
                'boolean',
            ],

            // کالای ویژهٔ بزرگسالان (۱۸+)؛ در فروشگاه فقط در صفحهٔ /adult
            // نمایش داده می‌شود.
            'is_adult' => [
                'sometimes',
                'boolean',
            ],

            'is_taxable' => [
                'sometimes',
                'boolean',
            ],

            // آیا این کالا ضمانت بازگشت دارد؟ (کالاهای بهداشتی: خیر)
            'is_returnable' => [
                'sometimes',
                'boolean',
            ],

            'meta_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'meta_description' => [
                'nullable',
                'string',
            ],

            'variants' => [
                'sometimes',
                'array',
            ],

            'variants.*.id' => [
                'nullable',
                'integer',
                'distinct',
                'exists:product_variants,id',
            ],

            'variants.*.name' => [
                'required',
                'string',
                'max:255',
            ],

            // سایز تنوع برای فیلتر سایز در فهرست فروشگاه؛ اگر خالی بماند از
            // نام تنوع استخراج می‌شود (مثلاً «سایز 80B» → 80B).
            'variants.*.size' => [
                'nullable',
                'string',
                'max:50',
            ],

            'variants.*.sku' => [
                'required',
                'string',
                'max:255',
            ],

            'variants.*.price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'variants.*.compare_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'variants.*.stock' => [
                'required',
                'integer',
                'min:0',
            ],

            'variants.*.image' => [
                'nullable',
                'string',
                'max:255',
            ],

            'variants.*.is_active' => [
                'sometimes',
                'boolean',
            ],

            ...$this->colorRules(),

            /*
             * ماتریس «موجودی هر رنگ در هر سایز»؛ ایندکس‌ها به فهرست تنوع‌ها و
             * رنگ‌های همین درخواست اشاره می‌کنند. اختیاری است تا ویرایش جزئی
             * (مثل تغییر دسته) ماتریس ذخیره‌شده را پاک نکند.
             */
            'variant_colors' => ['sometimes', 'array'],
            'variant_colors.*.variant_index' => ['required', 'integer', 'min:0'],
            'variant_colors.*.color_index' => ['required', 'integer', 'min:0'],
            'variant_colors.*.stock' => ['required', 'integer', 'min:0'],
            ...$this->packItemRules(),
            ...$this->sizeGuideRules(),
        ];
    }

    /**
     * قواعد اعتبارسنجی پالت رنگ محصول.
     *
     * کلید colors اختیاری است؛ اگر ارسال نشود پالت فعلی دست‌نخورده می‌ماند
     * و اگر آرایهٔ خالی ارسال شود همهٔ رنگ‌ها حذف می‌شوند.
     *
     * @return array<string, array<int, mixed>>
     */
    private function colorRules(): array
    {
        return [
            'colors' => [
                'sometimes',
                'array',
                'max:'.self::MAX_COLORS,
            ],

            'colors.*.id' => [
                'nullable',
                'integer',
                'distinct',
                'exists:product_colors,id',
            ],

            'colors.*.name' => [
                'required',
                'string',
                'max:60',
            ],

            'colors.*.hex' => [
                'nullable',
                'string',
                'regex:/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/',
            ],

            'colors.*.image' => [
                'nullable',
                'string',
                'max:255',
            ],

            /*
             * موجودی هر رنگ اطلاعاتی است؛ خالی‌بودن آن («ثبت نشده») مجاز است
             * و عدد ارسالی فقط در همین رنگ ذخیره می‌شود.
             */
            'colors.*.stock' => [
                'nullable',
                'integer',
                'min:0',
                'max:1000000',
            ],

            'colors.*.sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:1000',
            ],

            'colors.*.is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * قواعد اعتبارسنجی قطعات پک چندعددی.
     *
     * هر قطعه می‌تواند فهرستی از رنگ‌های مجاز داشته باشد؛ این رنگ‌ها باید
     * از پالت رنگ همان محصول انتخاب شده باشند.
     *
     * @return array<string, array<int, mixed>>
     */
    private function packItemRules(): array
    {
        return [
            'pack_items' => [
                'sometimes',
                'array',
                'max:'.self::MAX_PACK_ITEMS,
            ],

            'pack_items.*.name' => [
                'required',
                'string',
                'max:120',
            ],

            'pack_items.*.quantity' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'pack_items.*.colors' => [
                'sometimes',
                'array',
                'max:'.self::MAX_COLORS,
            ],

            'pack_items.*.colors.*' => [
                'nullable',
                'string',
                'max:60',
            ],
        ];
    }

    /**
     * قواعد اعتبارسنجی «راهنمای سایز اختصاصی محصول».
     *
     * کلید size_guide اختیاری است؛ اگر ارسال نشود راهنمای موجود دست‌نخورده
     * می‌ماند و اگر null یا خالی ارسال شود راهنما حذف می‌شود.
     *
     * @return array<string, array<int, mixed>>
     */
    private function sizeGuideRules(): array
    {
        return [
            'size_guide' => [
                'sometimes',
                'nullable',
                'array',
            ],

            'size_guide.is_enabled' => [
                'sometimes',
                'boolean',
            ],

            'size_guide.title' => [
                'nullable',
                'string',
                'max:150',
            ],

            'size_guide.intro' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'size_guide.unit' => [
                'sometimes',
                'string',
                Rule::in(ProductSizeGuide::UNITS),
            ],

            'size_guide.measure_image' => [
                'nullable',
                'string',
                'max:2048',
            ],

            'size_guide.measure_steps' => [
                'sometimes',
                'array',
                'max:8',
            ],

            'size_guide.measure_steps.*.title' => [
                'nullable',
                'string',
                'max:150',
            ],

            'size_guide.measure_steps.*.description' => [
                'nullable',
                'string',
                'max:500',
            ],

            'size_guide.columns' => [
                'sometimes',
                'array',
                'max:8',
            ],

            'size_guide.columns.*' => [
                'nullable',
                'string',
                'max:60',
            ],

            'size_guide.rows' => [
                'sometimes',
                'array',
                'max:60',
            ],

            'size_guide.rows.*' => [
                'array',
                'max:8',
            ],

            'size_guide.rows.*.*' => [
                'nullable',
                'string',
                'max:60',
            ],

            'size_guide.specs' => [
                'sometimes',
                'array',
                'max:12',
            ],

            'size_guide.specs.*.label' => [
                'nullable',
                'string',
                'max:120',
            ],

            'size_guide.specs.*.value' => [
                'nullable',
                'string',
                'max:120',
            ],

            'size_guide.fit_note' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'size_guide.note' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'size_guide.tips' => [
                'sometimes',
                'array',
                'max:12',
            ],

            'size_guide.tips.*' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * ذخیره یا حذف راهنمای سایز اختصاصی محصول.
     *
     * @param  array<string, mixed>|null  $guide
     */
    private function saveSizeGuide(Product $product, ?array $guide): void
    {
        if ($guide === null) {
            $product->sizeGuide()->delete();

            return;
        }

        $data = $this->normalizeSizeGuide($guide);

        if ($this->sizeGuideIsEmpty($data)) {
            $product->sizeGuide()->delete();

            return;
        }

        $product->sizeGuide()->updateOrCreate([], $data);
    }

    /**
     * پاک‌سازی و هم‌طول‌کردن دادهٔ راهنمای سایز پیش از ذخیره.
     *
     * @param  array<string, mixed>  $guide
     * @return array<string, mixed>
     */
    private function normalizeSizeGuide(array $guide): array
    {
        /*
         * ستون‌های بی‌عنوان حذف می‌شوند، اما سلول متناظرشان هم از هر سطر
         * حذف می‌شود تا داده‌ها جابه‌جا نشوند.
         */
        $keptColumnIndexes = [];
        $columns = [];

        foreach (array_values((array) ($guide['columns'] ?? [])) as $index => $column) {
            $value = trim((string) $column);

            if ($value !== '') {
                $keptColumnIndexes[] = $index;
                $columns[] = $value;
            }
        }

        $rows = [];

        if ($columns !== []) {
            foreach ((array) ($guide['rows'] ?? []) as $row) {
                $rawCells = array_values((array) $row);
                $cells = [];

                foreach ($keptColumnIndexes as $index) {
                    $cells[] = trim((string) ($rawCells[$index] ?? ''));
                }

                // هر سطر دقیقاً هم‌طول ستون‌ها می‌شود.
                if (implode('', $cells) === '') {
                    continue;
                }

                $rows[] = $cells;
            }
        }

        $steps = [];

        foreach ((array) ($guide['measure_steps'] ?? []) as $step) {
            $title = trim((string) ($step['title'] ?? ''));
            $description = trim((string) ($step['description'] ?? ''));

            if ($title === '' && $description === '') {
                continue;
            }

            $steps[] = [
                'title' => $title,
                'description' => $description,
            ];
        }

        $specs = [];

        foreach ((array) ($guide['specs'] ?? []) as $spec) {
            $label = trim((string) ($spec['label'] ?? ''));
            $value = trim((string) ($spec['value'] ?? ''));

            if ($label === '' && $value === '') {
                continue;
            }

            $specs[] = [
                'label' => $label,
                'value' => $value,
            ];
        }

        $tips = [];

        foreach ((array) ($guide['tips'] ?? []) as $tip) {
            $value = trim((string) $tip);

            if ($value !== '') {
                $tips[] = $value;
            }
        }

        $unit = (string) ($guide['unit'] ?? ProductSizeGuide::UNIT_CM);

        return [
            'is_enabled' => (bool) ($guide['is_enabled'] ?? true),
            'title' => trim((string) ($guide['title'] ?? '')) ?: null,
            'intro' => trim((string) ($guide['intro'] ?? '')) ?: null,
            'unit' => in_array($unit, ProductSizeGuide::UNITS, true)
                ? $unit
                : ProductSizeGuide::UNIT_CM,
            'measure_image' => trim((string) ($guide['measure_image'] ?? '')) ?: null,
            'measure_steps' => $steps,
            'columns' => $columns,
            'rows' => $rows,
            'specs' => $specs,
            'fit_note' => trim((string) ($guide['fit_note'] ?? '')) ?: null,
            'note' => trim((string) ($guide['note'] ?? '')) ?: null,
            'tips' => $tips,
        ];
    }

    /**
     * آیا راهنمای سایز پس از پاک‌سازی هیچ محتوایی ندارد؟
     *
     * @param  array<string, mixed>  $data
     */
    private function sizeGuideIsEmpty(array $data): bool
    {
        return $data['title'] === null
            && $data['intro'] === null
            && $data['measure_image'] === null
            && $data['fit_note'] === null
            && $data['note'] === null
            && $data['measure_steps'] === []
            && $data['columns'] === []
            && $data['rows'] === []
            && $data['specs'] === []
            && $data['tips'] === [];
    }

    /**
     * بارگذاری تصویر «نحوهٔ اندازه‌گیری» راهنمای سایز.
     *
     * مستقل از شناسهٔ محصول است تا هنگام ساخت محصول جدید هم قابل استفاده باشد.
     */
    public function uploadSizeGuideImage(Request $request): JsonResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'file.mimes' => 'فقط تصویر JPG، PNG یا WebP مجاز است.',
            'file.max' => 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد.',
        ]);

        $path = $request->file('file')?->store('product-size-guides', 'public');

        if (! $path) {
            return response()->json([
                'success' => false,
                'message' => 'بارگذاری تصویر انجام نشد.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'تصویر راهنمای سایز بارگذاری شد.',
            'data' => [
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
            ],
        ], 201);
    }

    /**
     * شناسهٔ یک دسته‌بندی به‌همراه همهٔ زیردسته‌های آن.
     *
     * @return list<int>
     */
    private function categoryTreeIds(int $categoryId): array
    {
        $rows = Category::query()->get(['id', 'parent_id']);

        $ids = [$categoryId];
        $pending = [$categoryId];

        while ($pending !== []) {
            $current = array_pop($pending);

            foreach ($rows as $row) {
                if (
                    (int) $row->parent_id === $current
                    && ! in_array((int) $row->id, $ids, true)
                ) {
                    $ids[] = (int) $row->id;
                    $pending[] = (int) $row->id;
                }
            }
        }

        return $ids;
    }

    /**
     * Create or update variants without physically deleting omitted records.
     *
     * @return array<int, int> شناسهٔ ذخیره‌شدهٔ هر تنوع به ترتیب ایندکس ورودی
     */
    private function syncVariants(Product $product, array $variants): array
    {
        $usedSkus = [];
        $submittedIds = [];
        $variantIdByIndex = [];

        foreach ($variants as $index => $variantData) {
            $variantId = $variantData['id'] ?? null;
            $variant = null;

            if ($variantId !== null) {
                $variant = $product->variants()
                    ->whereKey($variantId)
                    ->lockForUpdate()
                    ->first();

                if (! $variant) {
                    throw ValidationException::withMessages([
                        "variants.$index.id" => [
                            'این تنوع متعلق به محصول انتخاب‌شده نیست.',
                        ],
                    ]);
                }

                $submittedIds[] = (int) $variant->id;
            }

            $name = trim((string) ($variantData['name'] ?? ''));
            $sku = trim((string) ($variantData['sku'] ?? ''));

            if ($name === '') {
                throw ValidationException::withMessages([
                    "variants.$index.name" => [
                        'نام تنوع الزامی است.',
                    ],
                ]);
            }

            if ($sku === '') {
                throw ValidationException::withMessages([
                    "variants.$index.sku" => [
                        'کد SKU تنوع الزامی است.',
                    ],
                ]);
            }

            if (in_array($sku, $usedSkus, true)) {
                throw ValidationException::withMessages([
                    "variants.$index.sku" => [
                        'کد SKU تنوع‌ها نباید تکراری باشد.',
                    ],
                ]);
            }

            $usedSkus[] = $sku;

            $skuQuery = ProductVariant::query()->where('sku', $sku);

            if ($variant) {
                $skuQuery->whereKeyNot($variant->id);
            }

            if ($skuQuery->exists()) {
                throw ValidationException::withMessages([
                    "variants.$index.sku" => [
                        'این کد SKU قبلاً برای یک تنوع دیگر استفاده شده است.',
                    ],
                ]);
            }

            $data = [
                'name' => $name,
                'size' => $variantData['size'] ?? null,
                'sku' => $sku,
                'price' => $variantData['price'] ?? null,
                'compare_price' => $variantData['compare_price'] ?? null,
                'stock' => (int) $variantData['stock'],
                'image' => $variantData['image'] ?? null,
                'is_active' => (bool) ($variantData['is_active'] ?? true),
            ];

            if ($variant) {
                $stockBefore = (int) $variant->stock;

                $variant->update($data);

                $savedVariantId = (int) $variant->id;

                $stockDelta = (int) $variant->stock - $stockBefore;

                if ($stockDelta !== 0) {
                    $this->ledger->record(
                        (int) $product->id,
                        $variant,
                        $stockDelta,
                        StockMovement::TYPE_MANUAL,
                        (int) $variant->stock,
                        null,
                        null,
                        'ویرایش دستی موجودی تنوع',
                    );
                }
            } else {
                $createdVariant = $product->variants()->create($data);
                $savedVariantId = (int) $createdVariant->id;

                if ((int) $createdVariant->stock > 0) {
                    $this->ledger->record(
                        (int) $product->id,
                        $createdVariant,
                        (int) $createdVariant->stock,
                        StockMovement::TYPE_MANUAL,
                        (int) $createdVariant->stock,
                        null,
                        null,
                        'ثبت تنوع با موجودی اولیه',
                    );
                }
            }

            // Critical: include newly created IDs too, otherwise the cleanup
            // query below would immediately deactivate the variants just added.
            $submittedIds[] = $savedVariantId;
            $variantIdByIndex[$index] = $savedVariantId;
        }

        // Omitted variants are deactivated, never deleted.
        $deactivateQuery = $product->variants();

        if ($submittedIds !== []) {
            $deactivateQuery->whereNotIn('id', array_unique($submittedIds));
        }

        $deactivateQuery->update([
            'is_active' => false,
        ]);

        return $variantIdByIndex;
    }

    /**
     * ذخیرهٔ پالت رنگ محصول.
     *
     * رنگ‌های ارسال‌شده به‌ترتیب به‌روزرسانی یا ایجاد می‌شوند و رنگ‌هایی که
     * دیگر در فهرست نیستند حذف می‌شوند. حذف رنگ برای تاریخچهٔ سفارش‌ها
     * مشکلی ایجاد نمی‌کند چون نام رنگ داخل خود سفارش ذخیره شده است.
     *
     * ستون `stock` هر رنگ اطلاعاتی است (موجودی ثبت‌شده توسط مدیر) و به
     * موجودی رسمی محصول/تنوع که سفارش‌ها از آن کم می‌کنند دست نمی‌زند.
     *
     * @param  array<int, array<string, mixed>>  $colors
     * @return array<int, int> شناسهٔ ذخیره‌شدهٔ هر رنگ به ترتیب ایندکس ورودی
     */
    private function syncColors(Product $product, array $colors): array
    {
        $keptIds = [];
        $colorIdByIndex = [];
        $usedNames = [];
        $position = 0;

        /*
         * رنگ‌های موجود این محصول با نامِ یکسان‌سازی‌شده ایندکس می‌شوند.
         *
         * چرا لازم است: پنل پس از «ذخیره و ادامه» در همان صفحه می‌ماند و ممکن
         * است ردیف رنگی که تازه ساخته شده هنوز شناسه نداشته باشد؛ ارسال دوبارهٔ
         * آن ردیف نباید درج تکراری بسازد و نباید به خطای یکتایی ۱۰۶۲ بخورد.
         * به همین دلیل نام بدون شناسه با رنگ‌های موجود تطبیق داده می‌شود.
         *
         * @var array<string, ProductColor> $existingByName
         */
        $existingByName = [];

        foreach ($product->colors()->get() as $existingColor) {
            $existingByName[$this->colorNameKey($existingColor->name)] = $existingColor;
        }

        foreach (array_values($colors) as $index => $colorData) {
            $name = trim((string) ($colorData['name'] ?? ''));

            // ردیف‌های خالی (که مدیر اضافه کرده و پر نکرده) نادیده گرفته می‌شوند.
            if ($name === '') {
                continue;
            }

            $nameKey = $this->colorNameKey($name);

            if (isset($usedNames[$nameKey])) {
                throw ValidationException::withMessages([
                    "colors.$index.name" => [
                        'نام رنگ‌ها نباید تکراری باشد.',
                    ],
                ]);
            }

            $usedNames[$nameKey] = true;

            $data = [
                'name' => $name,
                'hex' => $this->normalizeHex($colorData['hex'] ?? null),
                'image' => $this->nullIfBlank($colorData['image'] ?? null),
                /*
                 * موجودی رنگ اطلاعاتی است؛ نبود مقدار یعنی «ثبت نشده» و
                 * موجودی رسمی همچنان روی محصول/تنوع می‌ماند.
                 */
                'stock' => isset($colorData['stock']) && $colorData['stock'] !== ''
                    ? max(0, (int) $colorData['stock'])
                    : null,
                'sort_order' => isset($colorData['sort_order'])
                    ? (int) $colorData['sort_order']
                    : $position,
                'is_active' => (bool) ($colorData['is_active'] ?? true),
            ];

            $position++;

            $existing = null;

            if (! empty($colorData['id'])) {
                $existing = $product->colors()
                    ->whereKey((int) $colorData['id'])
                    ->first();

                /*
                 * شناسهٔ متعلق به محصول دیگر نباید بی‌صدا به درج تکراری تبدیل
                 * شود؛ پیام روشن به‌جای خطای دیتابیس برگردانده می‌شود.
                 */
                if (! $existing) {
                    throw ValidationException::withMessages([
                        "colors.$index.id" => [
                            'این رنگ متعلق به محصول انتخاب‌شده نیست.',
                        ],
                    ]);
                }
            } else {
                $existing = $existingByName[$nameKey] ?? null;
            }

            if ($existing) {
                $existing->update($data);
                $keptIds[] = (int) $existing->id;
                $colorIdByIndex[$index] = (int) $existing->id;

                continue;
            }

            /*
             * یکتایی (product_id, name) در دیتابیس با collation فارسی سنجیده
             * می‌شود؛ اگر نامی پس از یکسان‌سازی همچنان با ردیف موجود یکی
             * نبود، اینجا به پیام اعتبارسنجی تبدیل می‌شود، نه خطای ۵۰۰.
             */
            try {
                $created = ProductColor::query()->create([
                    'product_id' => $product->id,
                    ...$data,
                ]);
            } catch (QueryException) {
                throw ValidationException::withMessages([
                    "colors.$index.name" => [
                        "رنگ «{$name}» قبلاً برای این محصول ثبت شده است.",
                    ],
                ]);
            }

            $keptIds[] = (int) $created->id;
            $colorIdByIndex[$index] = (int) $created->id;
            $existingByName[$nameKey] = $created;
        }

        $deleteQuery = ProductColor::query()->where('product_id', $product->id);

        if ($keptIds !== []) {
            $deleteQuery->whereNotIn('id', array_values(array_unique($keptIds)));
        }

        $deleteQuery->delete();

        $product->unsetRelation('colors');

        return $colorIdByIndex;
    }

    /**
     * ذخیرهٔ ماتریس «موجودی هر رنگ در هر سایز».
     *
     * اطلاعاتی است: موجودی رسمی سفارش‌ها همچنان روی محصول/تنوع می‌ماند و این
     * ردیف‌ها فقط برای مدیریت و نمایش در پنل و صفحهٔ محصول استفاده می‌شوند.
     * ایندکس‌های ارسالی فرم به شناسهٔ واقعی تنوع/رنگ نگاشت می‌شوند تا ردیف‌های
     * تازه‌ساخته هم در همان ذخیره ثبت شوند.
     *
     * @param  array<int, array<string, mixed>>  $variantColors
     * @param  array<int, int>  $variantIdByIndex
     * @param  array<int, int>  $colorIdByIndex
     */
    private function syncVariantColors(
        Product $product,
        array $variantColors,
        array $variantIdByIndex,
        array $colorIdByIndex,
    ): void {
        $product->variantColors()->delete();

        $rows = [];

        foreach ($variantColors as $row) {
            $variantId = $variantIdByIndex[(int) ($row['variant_index'] ?? -1)] ?? null;
            $colorId = $colorIdByIndex[(int) ($row['color_index'] ?? -1)] ?? null;

            if ($variantId === null || $colorId === null) {
                continue;
            }

            $rows[$variantId.':'.$colorId] = [
                'product_id' => (int) $product->id,
                'variant_id' => $variantId,
                'color_id' => $colorId,
                'stock' => max(0, (int) ($row['stock'] ?? 0)),
            ];
        }

        if ($rows !== []) {
            $product->variantColors()->createMany(array_values($rows));
        }

        $product->unsetRelation('variantColors');
    }

    /**
     * ذخیرهٔ قطعات پک چندعددی.
     *
     * قطعات در هر ذخیره بازسازی می‌شوند؛ ارجاعی به شناسهٔ آن‌ها در جای
     * دیگری از سیستم وجود ندارد (رنگ‌های انتخابی داخل سفارش به شکل متن
     * ذخیره می‌شوند).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncPackItems(Product $product, array $items): void
    {
        $palette = $product->colors()->pluck('name')->all();

        ProductPackItem::query()->where('product_id', $product->id)->delete();

        $position = 0;

        foreach (array_values($items) as $index => $itemData) {
            $name = trim((string) ($itemData['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $colorNames = collect($itemData['colors'] ?? [])
                ->map(fn ($color): string => trim((string) $color))
                ->filter()
                ->unique()
                ->values()
                ->all();

            foreach ($colorNames as $colorName) {
                if (! in_array($colorName, $palette, true)) {
                    throw ValidationException::withMessages([
                        "pack_items.$index.colors" => [
                            "رنگ «{$colorName}» در پالت رنگ این محصول نیست؛ ابتدا آن را به فهرست رنگ‌ها اضافه کنید.",
                        ],
                    ]);
                }
            }

            ProductPackItem::query()->create([
                'product_id' => $product->id,
                'name' => $name,
                'quantity' => max((int) ($itemData['quantity'] ?? 1), 1),
                'colors' => $colorNames === [] ? null : $colorNames,
                'sort_order' => $position,
            ]);

            $position++;
        }

        $product->unsetRelation('packItems');
    }

    /**
     * کلید مقایسهٔ نام رنگ.
     *
     * حروف عربی/فارسی (ي/ی و ك/ک)، نیم‌فاصله، کشیده، اعراب و فاصله‌های
     * تکراری را یکی می‌کند تا تطبیق نام‌ها با رفتار یکتایی دیتابیس هم‌خوان
     * باشد و دو رنگ «یکی» به‌اشتباه ساخته نشود.
     */
    private function colorNameKey(string $name): string
    {
        $value = mb_strtolower(trim($name), 'UTF-8');

        $value = str_replace(
            ["ي", "ك", "ى", "\u{0640}", "\u{200c}", "\u{200e}", "\u{200f}", "\u{00a0}"],
            ['ی', 'ک', 'ی', '', '', '', '', ' '],
            $value
        );

        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    /**
     * یکسان‌سازی کد رنگ؛ مقدار خالی به null تبدیل می‌شود.
     */
    private function normalizeHex(?string $hex): ?string
    {
        $value = $this->nullIfBlank($hex);

        if ($value === null) {
            return null;
        }

        $value = strtolower($value);

        if (! str_starts_with($value, '#')) {
            $value = '#'.$value;
        }

        return $value;
    }

    /**
     * رشتهٔ خالی (یا فقط فاصله) را به null تبدیل می‌کند.
     */
    private function nullIfBlank(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * رشتهٔ خالی/فاصله‌دار را برای فیلدهای متنی اختیاری به null تبدیل می‌کند.
     *
     * فقط کلیدهایی که در درخواست آمده‌اند لمس می‌شوند تا ویرایش جزئی
     * (بدون ارسال این فیلدها) مقدار قبلی را پاک نکند.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    private function blankToNull(array $data, array $keys): array
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $this->nullIfBlank($data[$key]);
            }
        }

        return $data;
    }

    /**
     * Generate a unique slug.
     */
    private function makeUniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $slug = Str::slug($value);

        if ($slug === '') {
            $slug = 'product';
        }

        $originalSlug = $slug;
        $counter = 1;

        while (
            Product::query()
                ->where('slug', $slug)
                ->when(
                    $ignoreId,
                    fn ($query) => $query->where('id', '!=', $ignoreId)
                )
                ->exists()
        ) {
            $slug = $originalSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
