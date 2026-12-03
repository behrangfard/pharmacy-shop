<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\StoreSetting;
use App\Services\Media\MediaCleaner;
use App\Services\Media\WebpConverter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * تصویر پشت کارت‌های «دسته‌بندی محصولات» صفحهٔ اول.
 *
 * کارت‌های این بخش در فرانت ثابت‌اند (پنج کارت سوتین، شورت، ست لباس زیر،
 * لباس خواب و گن) و مدیر فقط تصویر پشت متن هر کارت را از تب «کارت‌های
 * دسته‌بندی» بخش مدیریت محتوا بارگذاری یا حذف می‌کند. مسیر فایل‌ها داخل مقدار
 * کلیدهای `home_category_cards` (کارت مربع دسکتاپ) و `home_category_cards_mobile`
 * (کارت عریض موبایل/تبلت) جدول store_settings (JSON: slug → مسیر) ذخیره می‌شود؛
 * بنابراین این پوشه در نقشهٔ `media:prune` نیست و فایل قبلی هر کارت هنگام
 * جایگزینی/حذف، خودِ همین کنترلر پاک می‌کند.
 */
class AdminHomeCategoryCardController extends Controller
{
    /** پوشهٔ ذخیرهٔ تصاویر روی دیسک public. */
    private const FOLDER = 'category-cards';

    /** فهرست کارت‌ها با نام دستهٔ هم‌اسلاگ (اگر در دیتابیس موجود باشد). */
    public function index(): JsonResponse
    {
        $images = StoreSetting::homeCategoryCardImages();
        $mobileImages = StoreSetting::homeCategoryCardImages('mobile');

        $names = Category::query()
            ->whereIn('slug', StoreSetting::HOME_CATEGORY_CARD_SLUGS)
            ->pluck('name', 'slug')
            ->all();

        $cards = [];

        foreach (StoreSetting::HOME_CATEGORY_CARD_SLUGS as $slug) {
            $cards[] = [
                'slug' => $slug,
                'name' => (string) ($names[$slug] ?? $slug),
                'image' => $images[$slug] ?? '',
                'url' => isset($images[$slug])
                    ? Storage::disk('public')->url($images[$slug])
                    : null,
                'mobile_image' => $mobileImages[$slug] ?? '',
                'mobile_url' => isset($mobileImages[$slug])
                    ? Storage::disk('public')->url($mobileImages[$slug])
                    : null,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $cards,
        ]);
    }

    /**
     * بارگذاری تصویر یک کارت (دسکتاپ یا موبایل) و جایگزینی همان نسخهٔ قبلی.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => [
                'required',
                'string',
                Rule::in(StoreSetting::HOME_CATEGORY_CARD_SLUGS),
            ],

            /*
             * نسخهٔ تصویر: `desktop` (کارت مربع دسکتاپ) یا `mobile` (کارت عریض
             * موبایل/تبلت). نبودنش یعنی دسکتاپ تا کلاینت‌های قدیمی نشکنند.
             */
            'variant' => [
                'nullable',
                'string',
                Rule::in(StoreSetting::HOME_CATEGORY_CARD_VARIANTS),
            ],

            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],
        ], [
            'slug.in' => 'این کارت دسته‌بندی در صفحهٔ اول وجود ندارد.',
            'variant.in' => 'نسخهٔ تصویر کارت باید desktop یا mobile باشد.',
        ]);

        $slug = (string) $data['slug'];
        $variant = (string) ($data['variant'] ?? 'desktop');

        $path = $request->file('image')->store(self::FOLDER, 'public');

        if (! $path) {
            return response()->json([
                'success' => false,
                'message' => 'بارگذاری تصویر کارت دسته‌بندی انجام نشد.',
            ], 500);
        }

        // تبدیل به WebP (اگر افزونهٔ تصویر روی سرور فعال باشد؛ وگرنه بی‌اثر).
        $path = WebpConverter::convert($path);

        $images = StoreSetting::homeCategoryCardImages($variant);
        $previous = $images[$slug] ?? '';

        $images[$slug] = $path;
        StoreSetting::saveHomeCategoryCardImages($images, $variant);

        // فایل تصویر قبلی همین کارت (فقط همین نسخه) روی دیسک نمی‌ماند.
        $this->deleteReplacedImage($previous, $path);

        return response()->json([
            'success' => true,
            'message' => $variant === 'mobile'
                ? 'تصویر موبایل کارت دسته‌بندی ذخیره شد.'
                : 'تصویر دسکتاپ کارت دسته‌بندی ذخیره شد.',
            'data' => [
                'slug' => $slug,
                'variant' => $variant,
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
            ],
        ], 201);
    }

    /**
     * حذف تصویر یک نسخه از کارت؛ با `?variant=mobile` فقط تصویر موبایل پاک
     * می‌شود و تصویر دسکتاپ دست‌نخورده می‌ماند (و برعکس).
     */
    public function destroy(Request $request, string $slug): JsonResponse
    {
        if (! in_array($slug, StoreSetting::HOME_CATEGORY_CARD_SLUGS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'این کارت دسته‌بندی در صفحهٔ اول وجود ندارد.',
            ], 404);
        }

        $variant = (string) $request->query('variant', 'desktop');

        if (! in_array($variant, StoreSetting::HOME_CATEGORY_CARD_VARIANTS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'نسخهٔ تصویر کارت باید desktop یا mobile باشد.',
            ], 422);
        }

        $images = StoreSetting::homeCategoryCardImages($variant);
        $previous = $images[$slug] ?? '';

        unset($images[$slug]);
        StoreSetting::saveHomeCategoryCardImages($images, $variant);

        $this->deleteReplacedImage($previous, '');

        return response()->json([
            'success' => true,
            'message' => $variant === 'mobile'
                ? 'تصویر موبایل کارت دسته‌بندی حذف شد.'
                : 'تصویر دسکتاپ کارت دسته‌بندی حذف شد.',
        ]);
    }

    /**
     * پاک‌کردن فایل جایگزین‌شده؛ فقط مسیرهای همان پوشهٔ کارت‌ها پاک می‌شوند تا
     * مسیر دستکاری‌شده در تنظیمات به فایل دیگری آسیب نزند.
     */
    private function deleteReplacedImage(string $previous, string $current): void
    {
        $previous = MediaCleaner::normalize($previous);
        $current = MediaCleaner::normalize($current);

        if (
            $previous === ''
            || $previous === $current
            || ! str_starts_with($previous, self::FOLDER.'/')
        ) {
            return;
        }

        MediaCleaner::deleteFile($previous);
    }
}
