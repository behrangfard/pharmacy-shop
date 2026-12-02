<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * متن اختصاصی کارت محصول (فاز ۲ از «تنظیمات کارت محصول»).
 *
 * مدیر می‌تواند برای هر محصول عنوان/زیرعنوان کوتاه‌تری ثبت کند که فقط روی
 * کارت ویترین دیده می‌شود؛ نام و توضیح صفحهٔ محصول و سئو دست‌نخورده می‌ماند.
 */
class ProductCardTextTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_card_text(): void
    {
        Sanctum::actingAs($this->admin());

        $product = $this->createProduct();

        $response = $this->putJson('/api/v1/admin/products/'.$product->id, [
            'card_title' => 'ضدآفتاب SPF50',
            'card_subtitle' => 'مناسب پوست چرب',
        ]);

        $response->assertOk();

        $product->refresh();

        $this->assertSame('ضدآفتاب SPF50', $product->card_title);
        $this->assertSame('مناسب پوست چرب', $product->card_subtitle);

        // نام اصلی محصول تغییر نمی‌کند؛ متن کارت فقط لایهٔ نمایشی است.
        $this->assertSame('Card Text Product', $product->name);
    }

    public function test_blank_card_text_is_cleared(): void
    {
        Sanctum::actingAs($this->admin());

        $product = $this->createProduct([
            'card_title' => 'عنوان قبلی',
            'card_subtitle' => 'زیرعنوان قبلی',
        ]);

        $response = $this->putJson('/api/v1/admin/products/'.$product->id, [
            'card_title' => '   ',
            'card_subtitle' => '',
        ]);

        $response->assertOk();

        $product->refresh();

        $this->assertNull($product->card_title);
        $this->assertNull($product->card_subtitle);
    }

    public function test_partial_update_keeps_card_text(): void
    {
        Sanctum::actingAs($this->admin());

        $product = $this->createProduct([
            'card_title' => 'عنوان ثابت',
            'card_subtitle' => 'زیرعنوان ثابت',
        ]);

        $response = $this->putJson('/api/v1/admin/products/'.$product->id, [
            'name' => 'نام تازه محصول',
        ]);

        $response->assertOk();

        $product->refresh();

        $this->assertSame('نام تازه محصول', $product->name);
        $this->assertSame('عنوان ثابت', $product->card_title);
        $this->assertSame('زیرعنوان ثابت', $product->card_subtitle);
    }

    public function test_card_text_longer_than_limit_is_rejected(): void
    {
        Sanctum::actingAs($this->admin());

        $product = $this->createProduct();

        $response = $this->putJson('/api/v1/admin/products/'.$product->id, [
            'card_title' => str_repeat('ا', 61),
            'card_subtitle' => str_repeat('ب', 91),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'card_title',
                'card_subtitle',
            ]);
    }

    public function test_storefront_listing_exposes_card_text(): void
    {
        $product = $this->createProduct([
            'card_title' => 'عنوان کارت لیست',
            'card_subtitle' => 'زیرعنوان کارت لیست',
        ]);

        $response = $this->getJson('/api/v1/products');

        $response->assertOk();

        $row = collect($response->json('data.data'))
            ->firstWhere('id', $product->id);

        $this->assertNotNull($row, 'محصول فعال باید در فهرست عمومی باشد.');
        $this->assertSame('عنوان کارت لیست', $row['card_title']);
        $this->assertSame('زیرعنوان کارت لیست', $row['card_subtitle']);
    }

    public function test_storefront_detail_exposes_card_text(): void
    {
        $product = $this->createProduct([
            'card_title' => 'عنوان کارت جزئیات',
            'card_subtitle' => null,
        ]);

        $response = $this->getJson('/api/v1/products/'.$product->slug);

        $response->assertOk();

        $this->assertSame(
            'عنوان کارت جزئیات',
            $response->json('data.card_title')
        );
        $this->assertNull($response->json('data.card_subtitle'));
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createProduct(array $overrides = []): Product
    {
        $now = now();

        $categoryId = DB::table('categories')->insertGetId([
            'parent_id' => null,
            'name' => 'Card Text Category',
            'slug' => 'card-text-category',
            'description' => null,
            'image' => null,
            'is_active' => true,
            'sort_order' => 0,
            'meta_title' => null,
            'meta_description' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Product::query()->create(array_merge([
            'category_id' => $categoryId,
            'brand_id' => null,
            'name' => 'Card Text Product',
            'slug' => 'card-text-product',
            'sku' => 'CARD-TEXT-SKU',
            'short_description' => 'توضیح کوتاه پیش‌فرض',
            'card_title' => null,
            'card_subtitle' => null,
            'description' => null,
            'price' => 100000,
            'compare_price' => null,
            'discount_percent' => 0,
            'stock' => 10,
            'thumbnail' => null,
            'is_active' => true,
            'is_featured' => false,
            'is_new' => false,
            'views_count' => 0,
            'sales_count' => 0,
        ], $overrides));
    }
}
