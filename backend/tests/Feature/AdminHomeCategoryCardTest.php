<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminHomeCategoryCardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        Sanctum::actingAs(
            User::factory()->create(['role' => 'admin'])
        );
    }

    /**
     * یک PNG واقعی یک‌پیکسلی (افزونهٔ GD روی محیط تست نصب نیست و WebP
     * بی‌اثر می‌ماند؛ اعتبارسنجی `image` هدر فایل را بررسی می‌کند).
     */
    private function png(): string
    {
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true
        );
    }

    public function test_guest_cannot_manage_home_category_cards(): void
    {
        $this->getJson('/api/v1/admin/content/category-cards')
            ->assertUnauthorized();
    }

    public function test_regular_user_cannot_manage_home_category_cards(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'user']));

        $this->getJson('/api/v1/admin/content/category-cards')
            ->assertForbidden();
    }

    public function test_index_lists_all_home_cards(): void
    {
        $this->admin();

        $response = $this->getJson('/api/v1/admin/content/category-cards')
            ->assertOk()
            ->assertJsonPath('success', true);

        $slugs = array_column($response->json('data'), 'slug');

        $this->assertSame(
            StoreSetting::HOME_CATEGORY_CARD_SLUGS,
            $slugs
        );

        // بدون تصویر، فیلد image خالی و url تهی است.
        $this->assertSame('', (string) $response->json('data.0.image'));
        $this->assertNull($response->json('data.0.url'));
    }

    public function test_admin_can_upload_home_category_card_image(): void
    {
        $this->admin();

        Storage::fake('public');
        Cache::forget(StoreSetting::CACHE_KEY);

        $response = $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'bra',
                'image' => UploadedFile::fake()->createWithContent(
                    'card.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.slug', 'bra');

        $path = (string) $response->json('data.path');

        $this->assertStringStartsWith('category-cards/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertNotEmpty($response->json('data.url'));

        // مسیر فایل داخل تنظیمات فروشگاه ذخیره شده و از تنظیمات عمومی
        // سایت هم خوانده می‌شود.
        $this->assertSame(
            ['bra' => $path],
            StoreSetting::homeCategoryCardImages()
        );
    }

    public function test_upload_replaces_previous_image_file(): void
    {
        $this->admin();

        Storage::fake('public');
        Cache::forget(StoreSetting::CACHE_KEY);

        $first = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'panties',
                'image' => UploadedFile::fake()->createWithContent(
                    'first.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        $second = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'panties',
                'image' => UploadedFile::fake()->createWithContent(
                    'second.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertExists($second);
        Storage::disk('public')->assertMissing($first);

        $this->assertSame(
            ['panties' => $second],
            StoreSetting::homeCategoryCardImages()
        );
    }

    public function test_upload_rejects_unknown_card_slug(): void
    {
        $this->admin();

        Storage::fake('public');

        $this->postJson('/api/v1/admin/content/category-cards/image', [
            'slug' => 'not-a-card',
            'image' => UploadedFile::fake()->createWithContent(
                'card.png',
                $this->png()
            ),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_upload_rejects_non_image_files(): void
    {
        $this->admin();

        Storage::fake('public');

        $this->postJson('/api/v1/admin/content/category-cards/image', [
            'slug' => 'bra',
            'image' => UploadedFile::fake()->create(
                'card.pdf',
                40,
                'application/pdf'
            ),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }

    public function test_admin_can_remove_home_category_card_image(): void
    {
        $this->admin();

        Storage::fake('public');
        Cache::forget(StoreSetting::CACHE_KEY);

        $path = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'sleepwear',
                'image' => UploadedFile::fake()->createWithContent(
                    'card.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        $this->deleteJson('/api/v1/admin/content/category-cards/sleepwear')
            ->assertOk()
            ->assertJsonPath('success', true);

        Storage::disk('public')->assertMissing($path);
        $this->assertSame([], StoreSetting::homeCategoryCardImages());
    }

    public function test_public_store_settings_expose_card_images(): void
    {
        $this->admin();

        Storage::fake('public');
        Cache::forget(StoreSetting::CACHE_KEY);

        $path = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'bra',
                'image' => UploadedFile::fake()->createWithContent(
                    'card.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        // سایت تصویرها را از همان تنظیمات عمومی فروشگاه می‌خواند.
        $this->getJson('/api/v1/store-settings')
            ->assertOk()
            ->assertJsonPath('data.home_category_cards', ['bra' => $path]);
    }

    public function test_removing_unknown_card_returns_not_found(): void
    {
        $this->admin();

        $this->deleteJson('/api/v1/admin/content/category-cards/unknown')
            ->assertNotFound();
    }

    public function test_index_lists_mobile_variant_fields(): void
    {
        $this->admin();

        $response = $this->getJson('/api/v1/admin/content/category-cards')
            ->assertOk();

        // بدون تصویر موبایل، فیلدهای موبایل هم خالی‌اند.
        $this->assertSame('', (string) $response->json('data.0.mobile_image'));
        $this->assertNull($response->json('data.0.mobile_url'));
    }

    public function test_admin_can_upload_mobile_variant_separately(): void
    {
        $this->admin();

        Storage::fake('public');
        Cache::forget(StoreSetting::CACHE_KEY);

        $response = $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'bra',
                'variant' => 'mobile',
                'image' => UploadedFile::fake()->createWithContent(
                    'mobile.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.variant', 'mobile');

        $path = (string) $response->json('data.path');

        Storage::disk('public')->assertExists($path);
        $this->assertSame(
            ['bra' => $path],
            StoreSetting::homeCategoryCardImages('mobile')
        );

        // نقشهٔ دسکتاپ دست‌نخورده می‌ماند.
        $this->assertSame([], StoreSetting::homeCategoryCardImages());
    }

    public function test_uploading_one_variant_keeps_the_other_variant_file(): void
    {
        $this->admin();

        Storage::fake('public');
        Cache::forget(StoreSetting::CACHE_KEY);

        $desktop = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'shapewear',
                'image' => UploadedFile::fake()->createWithContent(
                    'desktop.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        $mobile = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'shapewear',
                'variant' => 'mobile',
                'image' => UploadedFile::fake()->createWithContent(
                    'mobile.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        $this->assertNotSame($desktop, $mobile);
        Storage::disk('public')->assertExists($desktop);
        Storage::disk('public')->assertExists($mobile);

        // جایگزینی دسکتاپ نباید فایل موبایل را پاک کند.
        $secondDesktop = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'shapewear',
                'variant' => 'desktop',
                'image' => UploadedFile::fake()->createWithContent(
                    'desktop-2.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        Storage::disk('public')->assertMissing($desktop);
        Storage::disk('public')->assertExists($secondDesktop);
        Storage::disk('public')->assertExists($mobile);
    }

    public function test_admin_can_remove_only_the_mobile_image(): void
    {
        $this->admin();

        Storage::fake('public');
        Cache::forget(StoreSetting::CACHE_KEY);

        $desktop = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'sleepwear',
                'image' => UploadedFile::fake()->createWithContent(
                    'desktop.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        $mobile = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'sleepwear',
                'variant' => 'mobile',
                'image' => UploadedFile::fake()->createWithContent(
                    'mobile.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        $this->deleteJson(
            '/api/v1/admin/content/category-cards/sleepwear?variant=mobile'
        )->assertOk()->assertJsonPath('success', true);

        Storage::disk('public')->assertMissing($mobile);
        Storage::disk('public')->assertExists($desktop);

        $this->assertSame([], StoreSetting::homeCategoryCardImages('mobile'));
        $this->assertSame(
            ['sleepwear' => $desktop],
            StoreSetting::homeCategoryCardImages()
        );
    }

    public function test_upload_rejects_unknown_variant(): void
    {
        $this->admin();

        Storage::fake('public');

        $this->postJson('/api/v1/admin/content/category-cards/image', [
            'slug' => 'bra',
            'variant' => 'tablet',
            'image' => UploadedFile::fake()->createWithContent(
                'card.png',
                $this->png()
            ),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['variant']);
    }

    public function test_removing_with_unknown_variant_returns_unprocessable(): void
    {
        $this->admin();

        $this->deleteJson(
            '/api/v1/admin/content/category-cards/bra?variant=tablet'
        )->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_public_store_settings_expose_mobile_card_images(): void
    {
        $this->admin();

        Storage::fake('public');
        Cache::forget(StoreSetting::CACHE_KEY);

        $path = (string) $this->post(
            '/api/v1/admin/content/category-cards/image',
            [
                'slug' => 'bra',
                'variant' => 'mobile',
                'image' => UploadedFile::fake()->createWithContent(
                    'mobile.png',
                    $this->png()
                ),
            ],
            ['Accept' => 'application/json']
        )->assertCreated()->json('data.path');

        $this->getJson('/api/v1/store-settings')
            ->assertOk()
            ->assertJsonPath('data.home_category_cards_mobile', ['bra' => $path])
            ->assertJsonPath('data.home_category_cards', []);
    }
}
