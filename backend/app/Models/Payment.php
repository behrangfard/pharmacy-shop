<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * یک تلاش پرداخت برای سفارش.
 *
 * رابطه: هر سفارش می‌تواند چند تراکنش داشته باشد (تلاش ناموفق، کارت به کارتِ
 * تاییدنشده، …) ولی فقط یکی از آن‌ها `paid` می‌شود و همان مبنای
 * `orders.payment_status` است.
 */
class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'gateway',
        'status',
        'amount',
        'ref_id',
        'authority',
        'callback_token',
        'payer_reference',
        'failure_reason',
        'payload',
        'claimed_at',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload' => 'array',
        'claimed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** آیا این تراکنش هنوز باز است (پرداخت‌نشده و لغو/منقضی نشده)؟ */
    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'awaiting_review'], true);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
