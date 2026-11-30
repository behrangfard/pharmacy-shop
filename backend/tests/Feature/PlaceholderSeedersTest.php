<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StoreSetting;
use Database\Seeders\ProductImageSeeder;
use Database\Seeders\StoreSeeder;
use Database\Seeders\StoreSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlaceholderSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_setting_seeder_fills_only_missing_keys(): void
    {
        StoreSetting::setValue('store_phone', '021-11111111');
        StoreSetting::forgetCache();

        $this->seed(StoreSettingSeeder::class);

        /* مقدار ذخیره‌شدهٔ قبلی هرگز بازنویسی نمی‌شود. */
        $this->assertSame(
            '021-11111111',
            StoreSetting::publicSettings()['store_phone']
        );

        /* کلید ذخیره‌نشده با مقدار placeholder پر می‌شود. */
        $this->assertSame(
            'بهرنگ شاپ',
            StoreSetting::publicSettings()['store_name']
        );
        $this->assertSame(
            '45000',
            StoreSetting::publicSettings()['shipping_cost']
        );
    }

    public function test_product_image_seeder_attaches_placeholder_only_to_imageless_products(): void
    {
        Storage::fake('public');
        $this->seed(StoreSeeder::class);

        $bare = Product::query()
            ->where('slug', 'venus-seamless-bra')
            ->firstOrFail();

        $hasImage = Product::query()
            ->where('slug', 'behrang-shapewear-bodysuit')
            ->firstOrFail();

        $realPath = 'product-images/'.$hasImage->id.'/real.jpg';
        Storage::disk('public')->put($realPath, 'fake-jpeg');
        $hasImage->images()->create([
            'path' => $realPath,
            'sort_order' => 1,
            'is_primary' => true,
        ]);
        $hasImage->update(['thumbnail' => $realPath]);

        $this->seed(ProductImageSeeder::class);

        $bare->refresh();
        $hasImage->refresh();

        $this->assertNotNull($bare->thumbnail);
        $this->assertSame(
            'product-images/'.$bare->id.'/venus-seamless-bra.jpg',
            $bare->thumbnail
        );
        $this->assertTrue(
            Storage::disk('public')->exists($bare->thumbnail)
        );
        $this->assertSame(1, $bare->images()->count());
        $this->assertTrue(
            $bare->images()->where('is_primary', true)->exists()
        );

        /* محصول دارای تصویر واقعی دست‌نخورده می‌ماند. */
        $this->assertSame($realPath, $hasImage->thumbnail);
        $this->assertSame(1, $hasImage->images()->count());

        /* اجرای دوباره چیزی را تغییر نمی‌دهد (idempotent). */
        $this->seed(ProductImageSeeder::class);
        $this->assertSame(1, $bare->images()->count());
    }
}
