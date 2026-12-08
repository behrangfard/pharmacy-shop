<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * تکمیل دادهٔ ناقص محصولات تا صفحهٔ محصول خالی به‌نظر نرسد.
 *
 * صفحهٔ محصول (`ProductDetail`) ردیف‌های برند، دسته، کد کالا، وزن، رنگ‌ها و
 * تنوع‌ها را فقط وقتی نشان می‌دهد که داده داشته باشند؛ محصولی که این‌ها را
 * ندارد فقط تصویر و جعبهٔ قیمت دارد و «ناقص» دیده می‌شود.
 *
 * این کامند فقط فیلدهای **خالی** را پر می‌کند و هیچ مقدار موجودی را عوض
 * نمی‌کند (اجرای دوباره بی‌خطر است):
 *   - کد کالا: `{برند}-{دسته}-{شمارهٔ محصول}` مثل `LNA-SLP-018`
 *   - برند: از نام محصول (اگر نام برند در نام محصول باشد)
 *   - وزن: پیش‌فرض دسته (کیلوگرم) — برای محاسبهٔ هزینهٔ ارسال لازم است
 *   - توضیح کوتاه و کامل: متن الگویی فارسی از نام، برند، دسته، رنگ و سایز
 *   - رنگ‌ها: مشکی/نود/سفید برای دسته‌های لباس زیر
 *   - تنوع‌ها: سایزهای پیش‌فرض (سوتین: 75B/80B/85B، بقیه: S/M/L/XL) با تقسیم
 *     همان موجودی فعلی محصول بین سایزها (جمع موجودی تغییر نمی‌کند)
 *   - تصویر: اگر تصویری ندارد و فایل جایگزین در
 *     `database/seeders/assets/product-placeholders/{slug}.jpg` باشد
 * عکس واقعی و برند/دستهٔ نامعلوم ساخته نمی‌شود؛ در گزارش «باقی‌مانده» می‌آید.
 *
 * نمونهٔ اجرا:
 *   php artisan products:fill-missing --dry-run
 *   php artisan products:fill-missing
 *   php artisan products:fill-missing --all
 */
class FillMissingProductData extends Command
{
    /** کد سه‌حرفی برندها برای ساخت کد کالا. */
    private const BRAND_CODES = [
        'behrang' => 'BHR',
        'venus' => 'VNS',
        'lina' => 'LNA',
        'anso' => 'ANS',
    ];

    /** کد سه‌حرفی دسته‌ها برای ساخت کد کالا. */
    private const CATEGORY_CODES = [
        'bra' => 'BRA',
        'bra-seamless' => 'BRA',
        'bra-foam' => 'BRA',
        'bra-sports' => 'BRA',
        'panties' => 'PNT',
        'panties-cotton' => 'PNT',
        'panties-seamless' => 'PNT',
        'lingerie-sets' => 'SET',
        'sleepwear' => 'SLP',
        'shapewear' => 'SHP',
    ];

    /** کلیدواژهٔ نام محصول → اسلاگ دسته؛ ترتیب بررسی مهم است. */

    /** وزن پیش‌فرض هر دسته به کیلوگرم (برای هزینهٔ ارسال). */
    private const DEFAULT_WEIGHT = [
        'bra' => 0.12,
        'panties' => 0.10,
        'lingerie-sets' => 0.26,
        'sleepwear' => 0.24,
        'shapewear' => 0.20,
    ];

    /** سایزهای پیش‌فرض سوتین و بقیهٔ لباس زیر. */
    private const BRA_SIZES = ['75B', '80B', '85B'];

    private const CLOTHING_SIZES = ['S', 'M', 'L', 'XL'];

    /** @var array<int, string> */
    private const DEFAULT_COLORS = ['مشکی', 'نود', 'سفید'];

    protected $signature = 'products:fill-missing
                            {--all : محصولات غیرفعال را هم بررسی کن}
                            {--dry-run : فقط گزارش بده، چیزی ذخیره نکن}';

    protected $description = 'تکمیل فیلدهای خالی محصولات (کد کالا، برند، دسته، وزن، توضیح، رنگ و سایز)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $products = Product::query()
            ->when(! $this->option('all'), fn ($query) => $query->where('is_active', true))
            ->with(['images', 'variants', 'colors', 'brand', 'category'])
            ->orderBy('id')
            ->get();

        if ($products->isEmpty()) {
            $this->warn('محصولی برای بررسی پیدا نشد.');

            return self::SUCCESS;
        }

        $touched = 0;
        $leftovers = [];

        foreach ($products as $product) {
            $changes = $this->fill($product, $dryRun);

            if ($changes !== []) {
                $touched++;
                $this->line('#'.$product->id.' '.$product->name);
                foreach ($changes as $change) {
                    $this->line('   + '.$change);
                }
            }

            $product->refresh()->load(['images', 'brand', 'category']);

            if (! $product->images->count()) {
                $leftovers[] = '#'.$product->id.' '.$product->name.': بدون تصویر (از پنل آپلود کنید)';
            }

            if (! $product->brand_id) {
                $leftovers[] = '#'.$product->id.' '.$product->name.': برند نامعلوم است';
            }
        }

        $this->newLine();

        if ($dryRun) {
            $this->warn('حالت آزمایشی: هیچ تغییری ذخیره نشد.');
        }

        $this->info(sprintf('%d محصول از %d محصول بررسی‌شده تکمیل شد.', $touched, $products->count()));

        if ($leftovers !== []) {
            $this->newLine();
            $this->warn('این موارد با داده ساخته نمی‌شود و باید از پنل انجام شود:');
            foreach ($leftovers as $line) {
                $this->line(' - '.$line);
            }
        }

        return self::SUCCESS;
    }

    /**
     * پر کردن فیلدهای خالی یک محصول.
     *
     * @return array<int, string> فهرست تغییرهای انجام‌شده (برای گزارش)
     */
    private function fill(Product $product, bool $dryRun): array
    {
        $changes = [];
        $attributes = [];
        $newColors = [];
        $newSizes = [];

        $brand = $product->brand;
        $category = $product->category;

        if (! $product->brand_id) {
            $brand = $this->guessBrand($product);

            if ($brand !== null) {
                $attributes['brand_id'] = $brand->id;
                $changes[] = 'برند: '.$brand->name;
            }
        }

        $apparel = $category !== null && $this->isApparelCategory($category);

        if (blank($product->sku)) {
            $sku = $this->buildSku($product, $brand, $category);
            $attributes['sku'] = $sku;
            $changes[] = 'کد کالا: '.$sku;
        } else {
            $sku = (string) $product->sku;
        }

        if (blank($product->weight)) {
            $weight = $this->defaultWeight($category);
            $attributes['weight'] = $weight;
            $changes[] = 'وزن: '.$weight.' کیلوگرم';
        }

        $colorNames = $product->colors->pluck('name')->all();

        if ($apparel && $colorNames === []) {
            $newColors = self::DEFAULT_COLORS;
            $colorNames = $newColors;
            $changes[] = 'رنگ‌ها: '.implode('، ', $newColors);
        }

        $sizes = $product->variants
            ->map(fn (ProductVariant $variant): string => (string) ($variant->size ?: $variant->name))
            ->filter()
            ->values()
            ->all();

        if ($apparel && $sizes === [] && (int) $product->stock > 0 && $sku !== '') {
            $newSizes = $this->sizesFor($category);
            $sizes = $newSizes;
            $changes[] = 'سایزها: '.implode('، ', $newSizes);
        }

        $short = (string) $product->short_description;

        if (blank($product->short_description)) {
            $short = $this->shortTemplate($product, $brand, $category);
            $attributes['short_description'] = $short;
            $changes[] = 'توضیح کوتاه';
        }

        if (blank($product->description)) {
            $attributes['description'] = $this->longDescription(
                $product, $brand, $category, $short, $sizes, $colorNames
            );
            $changes[] = 'توضیح کامل';
        }

        $placeholder = $product->images->count() ? null : $this->placeholderPath($product);

        if ($placeholder !== null) {
            $changes[] = 'تصویر جایگزین';
        }

        if ($dryRun) {
            return $changes;
        }

        DB::transaction(function () use ($product, $attributes, $newColors, $newSizes, $placeholder, $sku): void {
            if ($attributes !== []) {
                $product->update($attributes);
            }

            foreach ($newColors as $index => $name) {
                $product->colors()->create([
                    'name' => $name,
                    'hex' => $this->presetHex($name),
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]);
            }

            if ($newSizes !== []) {
                $this->createVariants($product, $newSizes, $sku);
            }

            if ($placeholder !== null) {
                $this->attachPlaceholder($product, $placeholder);
            }
        });

        return $changes;
    }

    /* ---------------------------- کمک‌متدها ---------------------------- */
    /** آیا این دسته از کاتالوگ لباس زیر است؟ (رنگ و سایز فقط برای همین‌ها ساخته می‌شود) */
    private function isApparelCategory(Category $category): bool
    {
        return in_array($category->slug, PurgeLegacyCatalog::CATEGORY_SLUGS, true);
    }

    /** برند را از نام محصول حدس می‌زند (فقط برندهای موجود و فعال). */
    private function guessBrand(Product $product): ?Brand
    {
        return Brand::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->first(fn (Brand $brand): bool => $brand->name !== ''
                && mb_stripos($product->name, $brand->name) !== false);
    }

    /** کد کالای یکتا مثل `LNA-SLP-018` (برند/دستهٔ نامعلوم → `BS-GEN-018`). */
    private function buildSku(Product $product, ?Brand $brand, ?Category $category): string
    {
        $brandCode = self::BRAND_CODES[$brand?->slug ?? ''] ?? 'BS';
        $categoryCode = self::CATEGORY_CODES[$category?->slug ?? ''] ?? 'GEN';

        $base = $brandCode.'-'.$categoryCode.'-'
            .str_pad((string) $product->id, 3, '0', STR_PAD_LEFT);
        $candidate = $base;
        $suffix = 1;

        while (Product::query()->where('sku', $candidate)->whereKeyNot($product->id)->exists()) {
            $suffix++;
            $candidate = $base.'-'.$suffix;
        }

        return $candidate;
    }

    /** کد تنوع یکتا (اگر همان کد قبلاً ثبت شده باشد شماره می‌گیرد). */
    private function uniqueVariantSku(string $base): string
    {
        $candidate = $base;
        $suffix = 1;

        while (ProductVariant::query()->where('sku', $candidate)->exists()) {
            $suffix++;
            $candidate = $base.'-'.$suffix;
        }

        return $candidate;
    }

    /** وزن پیش‌فرض دسته به کیلوگرم (برای هزینهٔ ارسال). */
    private function defaultWeight(?Category $category): float
    {
        $slug = $category?->slug ?? '';

        foreach (self::DEFAULT_WEIGHT as $prefix => $weight) {
            if (str_starts_with($slug, $prefix)) {
                return $weight;
            }
        }

        return 0.30;
    }

    /**
     * سایزهای پیش‌فرض دسته.
     *
     * @return array<int, string>
     */
    private function sizesFor(Category $category): array
    {
        return str_starts_with($category->slug, 'bra')
            ? self::BRA_SIZES
            : self::CLOTHING_SIZES;
    }

    /** کد رنگ از فهرست پیشنهادی پنل (`ProductColor::PRESETS`). */
    private function presetHex(string $name): string
    {
        foreach (ProductColor::PRESETS as $preset) {
            if ($preset['name'] === $name) {
                return $preset['hex'];
            }
        }

        return '#111111';
    }

    /** توضیح کوتاه الگویی بر اساس دسته. */
    private function shortTemplate(Product $product, ?Brand $brand, ?Category $category): string
    {
        $slug = $category?->slug ?? '';
        $name = $product->name;

        return match (true) {
            str_starts_with($slug, 'bra') => $name.' با پارچهٔ نرم و کاپ راحت؛ مناسب استفادهٔ روزمره.',
            str_starts_with($slug, 'panties') => $name.' با پارچهٔ تنفس‌پذیر و کمر کشی راحت.',
            $slug === 'lingerie-sets' => $name.' شامل سوتین و شورت هماهنگ با دوخت تمیز.',
            $slug === 'sleepwear' => $name.' با پارچهٔ سبک و لطیف برای خواب راحت.',
            $slug === 'shapewear' => $name.' با فرم‌دهی ملایم و نامرئی زیر لباس.',
            default => $name.($brand?->name ? ' از برند '.$brand->name : '')
                .' با کیفیت و دوخت تمیز؛ مناسب استفادهٔ روزمره.',
        };
    }

    /**
     * توضیح کامل الگویی از نام، برند، دسته، سایزها و رنگ‌ها.
     *
     * @param  array<int, string>  $sizes
     * @param  array<int, string>  $colors
     */
    private function longDescription(
        Product $product,
        ?Brand $brand,
        ?Category $category,
        string $short,
        array $sizes,
        array $colors
    ): string {
        $brandName = $brand?->name;
        $categoryName = $category?->name;

        $intro = match (true) {
            $brandName !== null && $categoryName !== null => $product->name.' از برند '.$brandName
                .' در دستهٔ '.$categoryName.' عرضه می‌شود.',
            $categoryName !== null => $product->name.' در دستهٔ '.$categoryName.' عرضه می‌شود.',
            $brandName !== null => $product->name.' از برند '.$brandName.' عرضه می‌شود.',
            default => $product->name.' با دوخت تمیز و کیفیت مناسب عرضه می‌شود.',
        };

        $lines = [$intro];

        if (trim($short) !== '') {
            $lines[] = $short;
        }

        if ($sizes !== []) {
            $lines[] = 'سایزهای موجود: '.implode('، ', $sizes).'.';
        }

        if ($colors !== []) {
            $lines[] = 'رنگ‌های موجود: '.implode('، ', $colors).'.';
        }

        $lines[] = 'شرایط مراقبت: شست‌وشوی ملایم با آب سرد، خشک‌کردن در سایه و اتوی ملایم.';

        return implode("\n", $lines);
    }

    /** مسیر فایل تصویر جایگزین همین محصول (اگر در مخزن موجود باشد). */
    private function placeholderPath(Product $product): ?string
    {
        $path = database_path('seeders/assets/product-placeholders/'.$product->slug.'.jpg');

        return is_file($path) ? $path : null;
    }

    /** کپی تصویر جایگزین روی دیسک عمومی و وصل‌کردن آن به محصول. */
    private function attachPlaceholder(Product $product, string $file): void
    {
        $disk = Storage::disk('public');
        $path = 'product-images/'.$product->id.'/'.$product->slug.'.jpg';

        $disk->put($path, (string) file_get_contents($file));

        $product->images()->create([
            'path' => $path,
            'alt' => (string) $product->name,
            'sort_order' => 1,
            'is_primary' => true,
        ]);

        $product->update(['thumbnail' => $path]);
    }

    /**
     * ساخت تنوع‌های سایز با تقسیم موجودی فعلی محصول بین آن‌ها.
     *
     * جمع موجودی تنوع‌ها با موجودی قبلی محصول برابر می‌ماند تا فروش و کم‌شدن
     * موجودی (`OrderStockService`) دچار اختلاف نشود.
     *
     * @param  array<int, string>  $sizes
     */
    private function createVariants(Product $product, array $sizes, string $skuBase): void
    {
        $count = count($sizes);
        $total = max((int) $product->stock, $count);
        $each = intdiv($total, $count);
        $remainder = $total - ($each * $count);

        foreach (array_values($sizes) as $size) {
            $stock = $each;

            if ($remainder > 0) {
                $stock++;
                $remainder--;
            }

            ProductVariant::query()->create([
                'product_id' => $product->id,
                'name' => 'سایز '.$size,
                'size' => $size,
                'sku' => $this->uniqueVariantSku($skuBase.'-'.$size),
                'stock' => $stock,
                'is_active' => true,
            ]);
        }
    }
}
