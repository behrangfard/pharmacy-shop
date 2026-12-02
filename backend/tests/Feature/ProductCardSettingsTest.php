<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * تنظیمات «چه اطلاعاتی روی کارت محصول نمایش داده شود» (بخش کارت محصول پنل).
 */
class ProductCardSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_public_store_settings_expose_default_product_card_flags(): void
    {
        $this->getJson('/api/v1/store-settings')
            ->assertOk()
            ->assertJsonPath('data.product_card.grid.cta_label', 'مشاهده محصول')
            ->assertJsonPath('data.product_card.grid.description', true)
            ->assertJsonPath('data.product_card.grid.stock_count', true)
            // قیمت، صرفه‌جویی و ارزش افزوده سه سوییچ مستقل‌اند.
            ->assertJsonPath('data.product_card.grid.price', true)
            ->assertJsonPath('data.product_card.grid.savings', true)
            ->assertJsonPath('data.product_card.grid.vat', true)
            // رفتار قبلی ریل: بدون خط ارزش افزوده.
            ->assertJsonPath('data.product_card.rail.vat', false)
            ->assertJsonPath('data.product_card.rail.savings', true)
            // صفحهٔ اختصاصی محصول هم گروه خودش را دارد.
            ->assertJsonPath('data.product_card.detail.price', true)
            ->assertJsonPath('data.product_card.detail.savings', true)
            ->assertJsonPath('data.product_card.detail.vat', true)
            ->assertJsonPath('data.product_card.rail.price', true)
            ->assertJsonPath('data.product_card.quick_view.brand', true);
    }

    public function test_admin_can_toggle_card_fields_and_change_cta_label(): void
    {
        $this->admin();

        $this->putJson('/api/v1/admin/settings/product-card', [
            'grid' => [
                'description' => false,
                'stock' => false,
                'cta_label' => 'خرید محصول',
            ],
            'quick_view' => ['brand' => false],
            'unknown_group' => ['foo' => true],
        ])
            ->assertOk()
            ->assertJsonPath('data.grid.description', false)
            ->assertJsonPath('data.grid.stock', false)
            ->assertJsonPath('data.grid.cta_label', 'خرید محصول')
            ->assertJsonPath('data.quick_view.brand', false)
            ->assertJsonMissingPath('data.unknown_group');

        // ذخیرهٔ جزئی مجاز است؛ بقیهٔ کلیدها باید پیش‌فرض بمانند.
        $this->getJson('/api/v1/admin/settings/product-card')
            ->assertOk()
            ->assertJsonPath('data.grid.sizes', true)
            ->assertJsonPath('data.rail.quick_view', true);

        // سایت باید بلافاصله مقدار تازه را ببیند (کش تنظیمات پاک می‌شود).
        $this->getJson('/api/v1/store-settings')
            ->assertOk()
            ->assertJsonPath('data.product_card.grid.description', false)
            ->assertJsonPath('data.product_card.grid.cta_label', 'خرید محصول');
    }

    public function test_price_savings_and_vat_toggles_are_independent_per_card(): void
    {
        $this->admin();

        $this->putJson('/api/v1/admin/settings/product-card', [
            'grid' => ['savings' => false, 'vat' => false],
            'rail' => ['vat' => true],
            'detail' => ['price' => false],
        ])
            ->assertOk()
            // قیمت روشن می‌ماند و فقط دو خط دیگر خاموش می‌شوند.
            ->assertJsonPath('data.grid.price', true)
            ->assertJsonPath('data.grid.savings', false)
            ->assertJsonPath('data.grid.vat', false)
            // هر کارت تنظیم خودش را دارد.
            ->assertJsonPath('data.home.vat', true)
            ->assertJsonPath('data.rail.vat', true)
            ->assertJsonPath('data.detail.price', false)
            ->assertJsonPath('data.detail.savings', true);

        // سایت هم همان مقدار را می‌بیند.
        $this->getJson('/api/v1/store-settings')
            ->assertOk()
            ->assertJsonPath('data.product_card.detail.price', false)
            ->assertJsonPath('data.product_card.rail.vat', true);
    }

    public function test_empty_cta_label_falls_back_to_default(): void
    {
        $this->admin();

        $this->putJson('/api/v1/admin/settings/product-card', [
            'grid' => ['cta_label' => '   '],
            'home' => ['cta_label' => ''],
        ])
            ->assertOk()
            ->assertJsonPath('data.grid.cta_label', 'مشاهده محصول')
            ->assertJsonPath('data.home.cta_label', 'مشاهده محصول');
    }

    public function test_cta_label_longer_than_limit_is_rejected(): void
    {
        $this->admin();

        $this->putJson('/api/v1/admin/settings/product-card', [
            'grid' => ['cta_label' => str_repeat('ا', 41)],
        ])->assertStatus(422);
    }

    public function test_guest_cannot_change_product_card_settings(): void
    {
        $this->putJson('/api/v1/admin/settings/product-card', [
            'grid' => ['description' => false],
        ])->assertStatus(401);
    }
}
