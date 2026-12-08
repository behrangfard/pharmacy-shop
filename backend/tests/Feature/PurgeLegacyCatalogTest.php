<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PurgeLegacyCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function createLegacyProduct(string $slug = 'legacy-leftover-product'): Product
    {
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'اقلام بازماندهٔ کاتالوگ قدیمی',
            'slug' => 'legacy-misc',
            'is_active' => true,
            'sort_order' => 9,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('products')->insert([
            'category_id' => $categoryId,
            'name' => 'کالای بازماندهٔ کاتالوگ قدیمی',
            'slug' => $slug,
            'sku' => 'LEGACY-001',
            'price' => 2500000,
            'stock' => 5,
            'is_active' => true,
            'is_featured' => false,
            'is_new' => false,
            'views_count' => 0,
            'sales_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    public function test_it_deletes_records_outside_the_clothing_catalog(): void
    {
        $this->seed(StoreSeeder::class);
        $legacyProduct = $this->createLegacyProduct();

        $this->artisan('catalog:purge-legacy')->assertSuccessful();

        $this->assertDatabaseMissing('products', ['slug' => $legacyProduct->slug]);
        $this->assertDatabaseMissing('categories', ['slug' => 'legacy-misc']);
    }

    public function test_it_keeps_the_whole_clothing_catalog(): void
    {
        $this->seed(StoreSeeder::class);

        $this->artisan('catalog:purge-legacy')->assertSuccessful();

        $this->assertSame(
            8,
            Product::query()->count(),
            'همهٔ هشت محصول کاتالوگ پوشاک باید باقی بمانند.'
        );
        $this->assertSame(10, DB::table('categories')->count());
        $this->assertSame(4, DB::table('brands')->count());
    }

    public function test_it_only_deactivates_products_that_have_order_history(): void
    {
        $this->seed(StoreSeeder::class);
        $legacyProduct = $this->createLegacyProduct();

        $userId = DB::table('users')->insertGetId([
            'name' => 'خریدار',
            'phone' => '09120000000',
            'password' => bcrypt('secret'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $userId,
            'order_number' => 'ORD-LEGACY-1',
            'subtotal' => 2500000,
            'total' => 2500000,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'recipient_name' => 'خریدار',
            'phone' => '09120000000',
            'address' => 'تهران',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_id' => $legacyProduct->id,
            'product_name' => $legacyProduct->name,
            'quantity' => 1,
            'unit_price' => 2500000,
            'total_price' => 2500000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('catalog:purge-legacy')->assertSuccessful();

        // سابقهٔ سفارش حفظ می‌شود، ولی محصول کاملاً بی‌نام و بازنشسته می‌شود.
        $fresh = $legacyProduct->fresh();

        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_active);
        $this->assertSame('retired-catalog-'.$fresh->id, $fresh->slug);
        $this->assertStringNotContainsString('کالای بازمانده', $fresh->name);
        $this->assertDatabaseHas('categories', ['slug' => 'retired-catalog', 'is_active' => false]);
        $this->assertDatabaseMissing('categories', ['slug' => 'legacy-misc']);
        $this->assertDatabaseHas('order_items', ['product_id' => $fresh->id]);
    }

    public function test_dry_run_deletes_nothing(): void
    {
        $this->seed(StoreSeeder::class);
        $legacyProduct = $this->createLegacyProduct();

        $this->artisan('catalog:purge-legacy', ['--dry-run' => true])->assertSuccessful();

        $this->assertDatabaseHas('products', ['slug' => $legacyProduct->slug]);
        $this->assertDatabaseHas('categories', ['slug' => 'legacy-misc']);
    }
}
