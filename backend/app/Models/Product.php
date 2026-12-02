<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'sku',
        'short_description',
        'card_title',
        'card_subtitle',
        'description',
        'price',
        'cost_price',
        'compare_price',
        'discount_percent',
        'stock',
        'low_stock_threshold',
        'weight',
        'thumbnail',
        'is_active',
        'is_featured',
        'is_new',
        'is_adult',
        'is_taxable',
        'is_returnable',
        'views_count',
        'sales_count',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'compare_price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'weight' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'is_adult' => 'boolean',
        'is_taxable' => 'boolean',
        'is_returnable' => 'boolean',
        'low_stock_threshold' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * پالت رنگ این محصول (ترتیب نمایش در صفحهٔ محصول).
     */
    public function colors(): HasMany
    {
        return $this->hasMany(ProductColor::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * ماتریس «موجودی هر رنگ در هر سایز» (فقط اطلاعاتی؛ موجودی رسمی روی
     * محصول/تنوع است و سفارش‌ها از آن کم می‌کنند).
     */
    public function variantColors(): HasMany
    {
        return $this->hasMany(ProductVariantColor::class);
    }

    /**
     * قطعات پک چندعددی این محصول.
     */
    public function packItems(): HasMany
    {
        return $this->hasMany(ProductPackItem::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * راهنمای سایز اختصاصی همین محصول (اختیاری).
     */
    public function sizeGuide(): HasOne
    {
        return $this->hasOne(ProductSizeGuide::class);
    }

    /**
     * ردیف‌های علاقه‌مندی که این محصول در آن‌ها ذخیره شده است.
     */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    /**
     * آستانهٔ هشدار موجودی این محصول؛ نبود مقدار یعنی پیش‌فرض فروشگاه.
     */
    public function effectiveLowStockThreshold(): int
    {
        return self::thresholdValue($this->low_stock_threshold);
    }

    /**
     * تبدیل مقدار خام آستانه به عدد معتبر (NULL = پیش‌فرض `config/inventory`).
     */
    public static function thresholdValue(mixed $value): int
    {
        if ($value === null || $value === '') {
            return max(0, (int) config('inventory.low_stock_threshold', 5));
        }

        return max(0, (int) $value);
    }

    public function getDiscountAmountAttribute()
    {
        return round(
            ((float) $this->price * (float) $this->discount_percent) / 100,
            2
        );
    }

    public function getFinalPriceAttribute()
    {
        return round(
            (float) $this->price - $this->discount_amount,
            2
        );
    }
}