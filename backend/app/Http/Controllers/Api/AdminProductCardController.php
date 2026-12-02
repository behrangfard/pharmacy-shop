<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * تنظیمات نمایش اطلاعات کارت محصول (بخش «کارت محصول» در پنل مدیران).
 *
 * کل ساختار پیش‌فرض/مجاز در StoreSetting::PRODUCT_CARD_DEFAULTS است؛ این
 * کنترلر فقط ورودی پنل را اعتبارسنجی و به مدل می‌سپارد تا پاک‌سازی و کش در
 * یک نقطه انجام شود.
 */
class AdminProductCardController extends Controller
{
    /**
     * نمایش تنظیمات فعلی با پیش‌فرض‌ها (حتی اگر هنوز چیزی ذخیره نشده باشد).
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => StoreSetting::productCardSettings(),
        ]);
    }

    /**
     * ذخیرهٔ تنظیمات کارت محصول.
     */
    public function update(Request $request): JsonResponse
    {
        $labelMax = StoreSetting::PRODUCT_CARD_LABEL_MAX;

        /*
         * فقط برچسب‌ها قاعدهٔ صریح دارند؛ سوییچ‌ها در مدل به بولین تبدیل و
         * کلیدهای ناشناخته همان‌جا حذف می‌شوند. از `$request->only` استفاده
         * می‌کنیم چون `validated()` کلیدهای فرزندِ بدون قاعده را حذف می‌کند.
         */
        $request->validate([
            'grid' => ['sometimes', 'array'],
            'home' => ['sometimes', 'array'],
            'rail' => ['sometimes', 'array'],
            'quick_view' => ['sometimes', 'array'],
            'detail' => ['sometimes', 'array'],
            'grid.cta_label' => ['sometimes', 'nullable', 'string', 'max:'.$labelMax],
            'home.cta_label' => ['sometimes', 'nullable', 'string', 'max:'.$labelMax],
        ]);

        $saved = StoreSetting::saveProductCardSettings(
            $request->only(['grid', 'home', 'rail', 'quick_view', 'detail'])
        );

        return response()->json([
            'success' => true,
            'message' => 'تنظیمات کارت محصول با موفقیت ذخیره شد.',
            'data' => $saved,
        ]);
    }
}
