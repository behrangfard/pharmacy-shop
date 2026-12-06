<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'idempotency_key',
        'recipient_name',
        'user_id',
        'guest_token',
        'guest_access_code',
        'order_number',
        'subtotal',
        'shipping_cost',
        'discount',
        'coupon_code',
        'coupon_discount',
        'tax_percent',
        'tax_amount',
        'cod_fee',
        'total',
        'status',
        'payment_status',
        'payment_method',
        'payment_gateway',
        'paid_at',
        'phone',
        'address',
        'postal_code',
        'shipping_method',
        'tracking_code',
        'shipped_at',
        'delivered_at',
        'notes',
        'sales_channel',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'referrer',
    ];

    /**
     * کد پیگیری مهمان رمز دسترسی است؛ فقط در پاسخ ثبت سفارش (و بازیابی
     * دسترسی) با `makeVisible` نمایش داده می‌شود و در جزئیات/فاکتور/پنل نیست.
     */
    protected $hidden = [
        'guest_access_code',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'discount' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'cod_fee' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function returnRequest(): HasOne
    {
        return $this->hasOne(ReturnRequest::class);
    }

    /**
     * مرسوله‌های این سفارش (یک سفارش می‌تواند چند بسته داشته باشد).
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * تلاش‌های پرداخت آنلاین این سفارش (درگاه، کارت به کارت، آزمایشی).
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}