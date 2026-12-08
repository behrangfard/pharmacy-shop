<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * پاک‌سازی نهایی کاتالوگ: هر محصول/دسته/برندی که در لیست مجاز پوشاک نیست
 * برای همیشه حذف می‌شود تا هیچ ردی از کاتالوگ قدیمی فروشگاه (کالای غیرپوشاک)
 * در سایت، پنل مدیریت، آمار و آرشیو تصاویر نماند.
 *
 * استثنا: محصولی که در سفارش یا فاکتور خرید مشتری استفاده شده باشد حذف نمی‌شود
 * (کلید خارجی با restrict) و فقط غیرفعال می‌ماند تا سابقهٔ سفارش و دفاتر مالی
 * خراب نشود.
 */
class PurgeLegacyCatalog extends Command
{
    /**
     * پیشوند اسلاگ دسته/محصول «بازنشسته» (نگه‌داری رکوردهای دارای سابقهٔ سفارش).
     */
    public const RETIRED_SLUG_PREFIX = 'retired-catalog';

    /**
     * اسلاگ‌های کاتالوگ پوشاک؛ باید با StoreSeeder هم‌خوان باشد.
     * (تست PurgeLegacyCatalogTest این هم‌خوانی را تضمین می‌کند.)
     *
     * @var array<int, string>
     */
    public const CATEGORY_SLUGS = [
        'bra',
        'panties',
        'lingerie-sets',
        'sleepwear',
        'shapewear',
        'bra-seamless',
        'bra-foam',
        'bra-sports',
        'panties-cotton',
        'panties-seamless',
    ];

    /** @var array<int, string> */
    public const BRAND_SLUGS = [
        'behrang',
        'venus',
        'lina',
        'anso',
    ];

    /** @var array<int, string> */
    public const PRODUCT_SLUGS = [
        'venus-seamless-bra',
        'lina-foam-bra',
        'anso-sports-bra',
        'behrang-cotton-panties-pack',
        'anso-seamless-panties',
        'venus-satin-lingerie-set',
        'lina-satin-nightgown',
        'behrang-shapewear-bodysuit',
    ];

    protected $signature = 'catalog:purge-legacy
                            {--dry-run : فقط گزارش می‌دهد و چیزی حذف نمی‌کند}';

    protected $description = 'محصولات، دسته‌ها و برندهای خارج از کاتالوگ پوشاک را برای همیشه حذف می‌کند';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $counts = [
            'محصول حذف‌شده' => 0,
            'محصول غیرفعال‌شده' => 0,
            'دسته حذف‌شده' => 0,
            'برند حذف‌شده' => 0,
        ];

        $legacyProducts = Product::query()
            ->whereNotIn('slug', self::PRODUCT_SLUGS)
            ->get();

        $retiredCategory = null;

        foreach ($legacyProducts as $product) {
            // محصولی که سابقهٔ سفارش/فاکتور دارد قابل حذف نیست؛ پس کاملاً
            // بی‌نام و بی‌تصویر می‌شود و به دستهٔ «بازنشسته» منتقل می‌گردد تا
            // هیچ نشانی از کاتالوگ قدیمی در سایت/پنل نماند.
            if ($this->hasBusinessHistory($product)) {
                if (! $dryRun) {
                    $retiredCategory ??= $this->retiredCategory();
                    $this->purgeProductFiles($product);
                    $this->retire($product, $retiredCategory);
                }

                $counts['محصول غیرفعال‌شده']++;

                continue;
            }

            if (! $dryRun) {
                // تصاویر محصول (پوشهٔ اختصاصی + تصویر شاخص) هم پاک می‌شوند.
                $this->purgeProductFiles($product);
                $product->delete();
            }

            $counts['محصول حذف‌شده']++;
        }

        foreach (Category::query()->whereNotIn('slug', [...self::CATEGORY_SLUGS, self::RETIRED_SLUG_PREFIX])->get() as $category) {
            $counts['دسته حذف‌شده'] += $this->purge($category, $dryRun);
        }

        foreach (Brand::query()->whereNotIn('slug', self::BRAND_SLUGS)->get() as $brand) {
            $counts['برند حذف‌شده'] += $this->purge($brand, $dryRun);
        }

        $this->report(
            $dryRun ? 'حالت آزمایشی (--dry-run): چیزی حذف نشد.' : 'کاتالوگ پاک‌سازی شد.',
            $counts
        );

        return self::SUCCESS;
    }

    /**
     * آیا این محصول در سفارش یا فاکتور خریدی ثبت شده است؟
     */
    private function hasBusinessHistory(Product $product): bool
    {
        return DB::table('order_items')->where('product_id', $product->id)->exists()
            || DB::table('purchase_invoice_items')->where('product_id', $product->id)->exists();
    }

    /**
     * حذف تصاویر یک محصول از دیسک عمومی.
     */
    private function purgeProductFiles(Product $product): void
    {
        $disk = Storage::disk('public');

        $disk->deleteDirectory("product-images/{$product->id}");

        $thumbnail = $product->getAttribute('thumbnail');

        if (is_string($thumbnail) && $thumbnail !== '') {
            $disk->delete($thumbnail);
        }
    }

    /**
     * دستهٔ مخفی «کالای بازنشسته» برای نگه‌داری محصولات دارای سابقهٔ سفارش.
     */
    private function retiredCategory(): Category
    {
        return Category::query()->firstOrCreate(
            ['slug' => self::RETIRED_SLUG_PREFIX],
            [
                'name' => 'کالای بازنشسته',
                'is_active' => false,
                'sort_order' => 99,
            ]
        );
    }

    /**
     * بی‌نام و بی‌تصویر کردن محصولی که سابقهٔ سفارش/فاکتور دارد.
     *
     * نام قبلی در `order_items.product_name` ذخیره شده است، پس تاریخچهٔ سفارش
     * مشتری دست‌نخورده می‌ماند ولی در کاتالوگ/پنل هیچ نشانی از آن نمی‌ماند.
     */
    private function retire(Product $product, Category $category): void
    {
        $product->forceFill([
            'name' => 'کالای بازنشستهٔ کاتالوگ قدیمی #'.$product->id,
            'slug' => self::RETIRED_SLUG_PREFIX.'-'.$product->id,
            'short_description' => null,
            'description' => null,
            'thumbnail' => null,
            'meta_title' => null,
            'meta_description' => null,
            'category_id' => $category->id,
            'is_active' => false,
            'is_featured' => false,
            'is_new' => false,
        ])->save();
    }

    /**
     * حذف قطعی؛ اگر کلید خارجی مانع شد، رکورد فقط غیرفعال می‌شود.
     */
    private function purge(Model $model, bool $dryRun): int
    {
        if ($dryRun) {
            return 1;
        }

        try {
            $model->delete();
        } catch (QueryException $exception) {
            $model->forceFill(['is_active' => false])->save();

            $this->warn(sprintf(
                '  ! %s «%s» به‌دلیل وابستگی حذف نشد و غیرفعال شد (%s).',
                class_basename($model),
                (string) $model->getAttribute('slug'),
                $exception->getCode()
            ));

            return 0;
        }

        return 1;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function report(string $message, array $counts): void
    {
        $this->info($message);

        foreach ($counts as $label => $count) {
            $this->line("  - {$label}: {$count}");
        }
    }
}
