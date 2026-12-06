<?php

namespace App\Support;

/**
 * وضعیت‌های مجاز یک تراکنش پرداخت (`payments.status`).
 *
 * جریان «کارت به کارت»: pending → awaiting_review → paid | failed
 * جریان درگاه آنلاین:   pending → paid | failed (با بازگشت از درگاه)
 * تراکنش رهاشده پس از پایان مهلت: pending → expired
 */
final class PaymentStatus
{
    public const PENDING = 'pending';

    /** مشتری گفته پرداخت کرده و منتظر تایید مدیر است. */
    public const AWAITING_REVIEW = 'awaiting_review';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    public const EXPIRED = 'expired';

    public const ALL = [
        self::PENDING,
        self::AWAITING_REVIEW,
        self::PAID,
        self::FAILED,
        self::CANCELLED,
        self::EXPIRED,
    ];

    /** وضعیت‌هایی که هنوز «باز» هستند و سفارش نباید وسط آن‌ها لغو شود. */
    public const OPEN = [
        self::PENDING,
        self::AWAITING_REVIEW,
    ];

    /** @var array<string, string> */
    public const LABELS = [
        self::PENDING => 'در انتظار پرداخت',
        self::AWAITING_REVIEW => 'در انتظار تایید مدیر',
        self::PAID => 'پرداخت‌شده',
        self::FAILED => 'ناموفق',
        self::CANCELLED => 'لغوشده',
        self::EXPIRED => 'منقضی‌شده',
    ];

    public static function label(?string $status): string
    {
        return self::LABELS[$status ?? ''] ?? 'نامشخص';
    }
}
