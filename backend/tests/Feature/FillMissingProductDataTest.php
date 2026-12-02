<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FillMissingProductDataTest extends TestCase
{
    use RefreshDatabase;

    private function productWithEmptyData(string $slug): Product
    {
        $product = Product::query()->where('slug', $slug)->firstOrFail();

        $product->update([
            'sku' => '',
            'brand_id' => null,
            'weight' => null,
            'short_description' => null,
            'description' => null,
        ]);

        $product->colors()->delete();
        $product->variants()->delete();

        return $product->refresh();
    }

    public function test_it_fills_empty_fields_of_an_apparel_product(): void
    {
        $this->seed(StoreSeeder::class);

        $product = $this->productWithEmptyData('lina-satin-nightgown');
        $stock = (int) $product->stock;

        $this->artisan('products:fill-missing')->assertSuccessful();

        $product->refresh()->load(['brand', 'category', 'colors', 'variants']);

        // کد کالا از کد برند + دسته + شمارهٔ محصول ساخته می‌شود.
        $this->assertSame(
            'LNA-SLP-'.str_pad((string) $product->id, 3, '0', STR_PAD_LEFT),
            $product->sku
        );

        // برند از نام محصول حدس زده می‌شود (دسته در اسکیما اجباری است).
        $this->assertSame('lina', $product->brand?->slug);

        // وزن پیش‌فرض دسته (کیلوگرم) برای هزینهٔ ارسال.
        $this->assertSame(0.24, (float) $product->weight);

        $this->assertNotEmpty($product->short_description);
        $this->assertStringContainsString('سایزهای موجود', (string) $product->description);
        $this->assertStringContainsString('رنگ‌های موجود', (string) $product->description);

        // رنگ‌های پیش‌فرض پالت فقط برای دسته‌های لباس زیر ساخته می‌شوند.
        $this->assertSame(['مشکی', 'نود', 'سفید'], $product->colors->pluck('name')->all());

        // تنوع‌ها با سایزهای پیش‌فرض؛ جمع موجودی تغییر نمی‌کند.
        $this->assertSame(['S', 'M', 'L', 'XL'], $product->variants->pluck('size')->all());
        $this->assertSame($stock, (int) $product->variants->sum('stock'));
        $this->assertSame(
            [$product->sku.'-S', $product->sku.'-M', $product->sku.'-L', $product->sku.'-XL'],
            $product->variants->pluck('sku')->all()
        );
    }

    public function test_it_does_not_overwrite_existing_values(): void
    {
        $this->seed(StoreSeeder::class);

        $product = Product::query()->where('slug', 'venus-seamless-bra')->firstOrFail();

        // یک رنگ و یک تنوع دستی، تا رفتار «بازنویسی نکن» سنجیده شود.
        $product->colors()->create([
            'name' => 'سبز',
            'hex' => '#16a34a',
            'sort_order' => 9,
            'is_active' => true,
        ]);

        $before = [
            'sku' => $product->sku,
            'brand_id' => $product->brand_id,
            'category_id' => $product->category_id,
            'weight' => (string) $product->weight,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'colors' => $product->colors()->count(),
            'variants' => $product->variants()->count(),
        ];

        $this->artisan('products:fill-missing')->assertSuccessful();

        $product->refresh();

        $this->assertSame($before['sku'], $product->sku);
        $this->assertSame($before['brand_id'], $product->brand_id);
        $this->assertSame($before['category_id'], $product->category_id);
        $this->assertSame($before['weight'], (string) $product->weight);
        $this->assertSame($before['short_description'], $product->short_description);
        $this->assertSame($before['description'], $product->description);
        $this->assertSame($before['colors'], $product->colors()->count());
        $this->assertContains('سبز', $product->colors()->pluck('name')->all());
        $this->assertSame($before['variants'], $product->variants()->count());
    }

    public function test_dry_run_reports_without_saving(): void
    {
        $this->seed(StoreSeeder::class);

        $product = $this->productWithEmptyData('lina-satin-nightgown');

        $this->artisan('products:fill-missing', ['--dry-run' => true])->assertSuccessful();

        $product->refresh();

        $this->assertSame('', $product->sku);
        $this->assertSame(0, $product->colors()->count());
        $this->assertSame(0, $product->variants()->count());
    }

    public function test_inactive_products_are_skipped_unless_all_is_passed(): void
    {
        $this->seed(StoreSeeder::class);

        $product = Product::query()->where('slug', 'anso-seamless-panties')->firstOrFail();
        $product->update(['is_active' => false, 'sku' => '']);

        $this->artisan('products:fill-missing')->assertSuccessful();
        $this->assertSame('', $product->refresh()->sku);

        $this->artisan('products:fill-missing', ['--all' => true])->assertSuccessful();
        $this->assertNotSame('', $product->refresh()->sku);
    }

    public function test_it_keeps_variant_stock_sum_equal_to_product_stock(): void
    {
        $this->seed(StoreSeeder::class);

        $product = $this->productWithEmptyData('anso-seamless-panties');
        $product->update(['stock' => 7]);

        $this->artisan('products:fill-missing')->assertSuccessful();

        $variants = ProductVariant::query()->where('product_id', $product->id)->get();

        $this->assertCount(4, $variants);
        $this->assertSame(7, (int) $variants->sum('stock'));
        $this->assertSame(2, (int) $variants->max('stock'));
    }
}
