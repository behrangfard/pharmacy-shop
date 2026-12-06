<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductPackItem;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StoreSetting;
use App\Services\Inventory\StockLedger;
use App\Services\Notifications\AdminNotificationService;
use App\Services\Orders\OrderCouponService;
use App\Services\Orders\OrderSalesService;
use App\Services\Orders\OrderStockService;
use App\Support\GuestAccessCode;
use App\Support\OrderStatus;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PaymentService;
use App\Support\PaymentMethod;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly AdminNotificationService $notifications,
        private readonly OrderStockService $stock,
        private readonly OrderCouponService $coupons,
        private readonly OrderSalesService $sales,
        private readonly StockLedger $ledger
    ) {
    }

    /**
     * پاک‌سازی پارامترهای انتساب سفارش.
     *
     * این مقدارها از آدرس صفحهٔ مشتری می‌آیند و آزادند؛ برای اینکه در گزارش‌ها،
     * CSV و پنل امن بمانند فقط متن ساده و محدود نگه می‌داریم: تگ و کنترل‌کاراکتر
     * حذف، فاصله‌ها یکسان و طول برش داده می‌شود. مقدار خالی به NULL تبدیل
     * می‌شود تا «ثبت نشده» از «رشتهٔ خالی» قابل تفکیک باشد.
     *
     * @param  array<string, mixed>  $raw
     * @return array{source: string|null, medium: string|null, campaign: string|null, content: string|null, term: string|null, referrer: string|null}
     */
    private function sanitizeAttribution(array $raw): array
    {
        $limits = [
            'source' => 180,
            'medium' => 180,
            'campaign' => 180,
            'content' => 180,
            'term' => 180,
            'referrer' => 500,
        ];

        $clean = [];

        foreach ($limits as $key => $limit) {
            $value = $raw[$key] ?? null;

            if (! is_string($value)) {
                $clean[$key] = null;

                continue;
            }

            $value = strip_tags($value);
            $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
            $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

            $clean[$key] = $value === ''
                ? null
                : mb_substr($value, 0, $limit);
        }

        return $clean;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],
            'items.*.variant_id' => [
                'nullable',
                'integer',
                'exists:product_variants,id',
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.color_name' => ['nullable', 'string', 'max:60'],
            'items.*.pack_colors' => ['nullable', 'array', 'max:12'],
            'items.*.pack_colors.*.name' => ['required', 'string', 'max:120'],
            'items.*.pack_colors.*.color' => ['required', 'string', 'max:60'],
            'coupon_code' => ['nullable', 'string', 'max:60'],
            'payment_method' => [
                'nullable',
                'string',
                Rule::in(PaymentMethod::ALL),
            ],

            /*
             * انتساب سفارش (UTM + referrer): اختیاری است و از آدرس صفحهٔ
             * مشتری می‌آید. سقفِ بزرگ‌تر از حد نهایی (۱۸۰/۵۰۰) فقط گارد
             * درخواست‌های عظیم است؛ برش نهایی و پاک‌سازی در
             * sanitizeAttribution انجام می‌شود.
             */
            'utm' => ['nullable', 'array'],
            'utm.source' => ['nullable', 'string', 'max:500'],
            'utm.medium' => ['nullable', 'string', 'max:500'],
            'utm.campaign' => ['nullable', 'string', 'max:500'],
            'utm.content' => ['nullable', 'string', 'max:500'],
            'utm.term' => ['nullable', 'string', 'max:500'],
            'utm.referrer' => ['nullable', 'string', 'max:1000'],
        ]);

        $paymentMethod = $validated['payment_method'] ?? PaymentMethod::ONLINE;

        $attribution = $this->sanitizeAttribution($validated['utm'] ?? []);

        // جلوگیری از تکرار یک تنوع/رنگ در چند ردیف سفارش
        $uniqueItems = [];

        foreach ($validated['items'] as $item) {
            $key = $this->itemIdentity($item);

            if (isset($uniqueItems[$key])) {
                return response()->json([
                    'success' => false,
                    'message' => 'یک محصول با تنوع و رنگ یکسان نباید در چند ردیف جداگانه ثبت شود.',
                ], 422);
            }

            $uniqueItems[$key] = true;
        }

        /*
         * اگر توکن Sanctum همراه درخواست باشد، سفارش به حساب کاربر وصل
         * می‌شود؛ در غیر این صورت سفارش «مهمان» است. سفارش مهمان فقط با
         * «پرداخت در محل» ثبت می‌شود تا پرداخت و پیگیری آن قابل مدیریت بماند.
         */
        $user = $request->user('sanctum');
        $guestToken = null;

        if ($user === null) {
            $guestToken = $request->header('X-Guest-Token');

            if (! is_string($guestToken) || ! Str::isUuid($guestToken)) {
                return response()->json([
                    'success' => false,
                    'message' => 'شناسهٔ مرورگر برای ثبت سفارش مهمان معتبر نیست.',
                ], 422);
            }

            if ($paymentMethod !== PaymentMethod::COD) {
                return response()->json([
                    'success' => false,
                    'message' => 'سفارش مهمان فقط با روش «پرداخت در محل» ثبت می‌شود. برای پرداخت آنلاین وارد حساب کاربری شوید.',
                ], 422);
            }
        }

        /*
         * کد پیگیری مهمان: اگر localStorage مرورگر پاک شود، مشتری با
         * «شماره سفارش + این کد» دوباره به فاکتور و لغو سفارش خودش می‌رسد.
         * کد فقط در پاسخ ثبت سفارش (و تکرار Idempotency) برگردانده می‌شود.
         */
        $guestAccessCode = $guestToken !== null
            ? $this->newGuestAccessCode()
            : null;

        $idempotencyKey = $request->header('Idempotency-Key');

        if (! is_string($idempotencyKey) || ! Str::isUuid($idempotencyKey)) {
            return response()->json([
                'success' => false,
                'message' => 'کلید یکتای درخواست معتبر نیست.',
            ], 422);
        }

        $existingOrder = $this->findIdempotentOrder(
            $user?->id,
            $guestToken,
            $idempotencyKey
        );

        if ($existingOrder) {
            return $this->respondWithExistingOrder(
                $existingOrder,
                $validated
            );
        }

        try {
            $order = DB::transaction(function () use (
                $validated,
                $user,
                $guestToken,
                $guestAccessCode,
                $idempotencyKey,
                $paymentMethod,
                $attribution
            ) {
                $subtotal = 0;
                $discount = 0;
                $taxableAmount = 0;
                $orderItems = [];

                /*
                 * تغییرهای موجودی برای ثبت در دفتر گردش موجودی. شناسهٔ سفارش
                 * هنگام کاهش موجودی هنوز ساخته نشده، پس ردیف‌ها همین‌جا جمع
                 * می‌شوند و پس از ساخت سفارش (در همان تراکنش) ثبت می‌شوند.
                 *
                 * @var list<array{product_id: int, variant: ProductVariant|null, quantity: int, stock_after: int}> $stockMovements
                 */
                $stockMovements = [];

                foreach ($validated['items'] as $item) {
                    $product = Product::query()
                        ->whereKey($item['product_id'])
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $product) {
                        abort(422, 'یکی از محصولات موجود نیست یا فعال نیست.');
                    }

                    $quantity = (int) $item['quantity'];

                    $activeVariants = ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->where('is_active', true)
                        ->exists();

                    $variant = null;

                    if ($activeVariants) {
                        if (empty($item['variant_id'])) {
                            abort(
                                422,
                                "لطفاً تنوع محصول {$product->name} را انتخاب کنید."
                            );
                        }

                        $variant = ProductVariant::query()
                            ->whereKey($item['variant_id'])
                            ->where('product_id', $product->id)
                            ->where('is_active', true)
                            ->lockForUpdate()
                            ->first();

                        if (! $variant) {
                            abort(
                                422,
                                'تنوع انتخاب‌شده معتبر یا فعال نیست.'
                            );
                        }

                        if ($variant->stock < $quantity) {
                            abort(
                                422,
                                "موجودی تنوع {$variant->name} از محصول {$product->name} کافی نیست."
                            );
                        }
                    } else {
                        if (! empty($item['variant_id'])) {
                            abort(
                                422,
                                'این محصول تنوع فعالی ندارد.'
                            );
                        }

                        if ($product->stock < $quantity) {
                            abort(
                                422,
                                "موجودی محصول {$product->name} کافی نیست."
                            );
                        }
                    }

                    /*
                     * رنگ انتخاب‌شده: برای محصول ساده یک رنگ از پالت رنگ و
                     * برای پک چندعددی، رنگ هر قطعه. انتخاب مشتری همراه با
                     * سفارش ذخیره می‌شود تا تاریخچه دست‌نخورده بماند.
                     */
                    $palette = ProductColor::query()
                        ->where('product_id', $product->id)
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->pluck('name')
                        ->all();

                    $packItems = ProductPackItem::query()
                        ->where('product_id', $product->id)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get();

                    $colorName = null;
                    $packColors = [];

                    if ($packItems->isNotEmpty()) {
                        $submittedPackColors = collect($item['pack_colors'] ?? [])
                            ->mapWithKeys(fn ($entry): array => [
                                trim((string) ($entry['name'] ?? '')) => trim((string) ($entry['color'] ?? '')),
                            ])
                            ->all();

                        foreach ($packItems as $packItem) {
                            $allowedColors = $packItem->colorNames();

                            // قطعه‌ای که رنگ مجاز ندارد، انتخاب رنگ هم ندارد.
                            if ($allowedColors === []) {
                                continue;
                            }

                            $chosenColor = $submittedPackColors[$packItem->name] ?? '';

                            if ($chosenColor === '') {
                                abort(
                                    422,
                                    "لطفاً رنگ «{$packItem->name}» را در پک {$product->name} انتخاب کنید."
                                );
                            }

                            if (! in_array($chosenColor, $allowedColors, true)) {
                                abort(
                                    422,
                                    "رنگ انتخاب‌شده برای «{$packItem->name}» در پک {$product->name} معتبر نیست."
                                );
                            }

                            $packColors[] = [
                                'name' => $packItem->name,
                                'color' => $chosenColor,
                            ];
                        }
                    } elseif ($palette !== []) {
                        $submittedColor = trim((string) ($item['color_name'] ?? ''));

                        if ($submittedColor === '') {
                            abort(
                                422,
                                "لطفاً رنگ محصول {$product->name} را انتخاب کنید."
                            );
                        }

                        if (! in_array($submittedColor, $palette, true)) {
                            abort(
                                422,
                                "رنگ انتخاب‌شده برای محصول {$product->name} معتبر نیست."
                            );
                        }

                        $colorName = $submittedColor;
                    } elseif (
                        trim((string) ($item['color_name'] ?? '')) !== ''
                        || ! empty($item['pack_colors'])
                    ) {
                        abort(
                            422,
                            "محصول {$product->name} رنگ‌بندی ندارد؛ انتخاب رنگ برای آن معتبر نیست."
                        );
                    }

                    $originalUnitPrice = round(
                        (float) (
                            $variant && $variant->price !== null
                                ? $variant->price
                                : $product->price
                        ),
                        2
                    );

                    $discountPercent = min(
                        max((float) $product->discount_percent, 0),
                        100
                    );

                    $unitDiscount = round(
                        $originalUnitPrice * $discountPercent / 100,
                        2
                    );

                    $finalUnitPrice = round(
                        $originalUnitPrice - $unitDiscount,
                        2
                    );

                    $itemSubtotal = round(
                        $originalUnitPrice * $quantity,
                        2
                    );

                    $itemDiscount = round(
                        $unitDiscount * $quantity,
                        2
                    );

                    $totalPrice = round(
                        $finalUnitPrice * $quantity,
                        2
                    );

                    $subtotal += $itemSubtotal;
                    $discount += $itemDiscount;

                    if ($product->is_taxable) {
                        $taxableAmount += $totalPrice;
                    }

                    $orderItems[] = [
                        'product_id' => $product->id,
                        'variant_id' => $variant?->id,
                        'product_name' => $product->name,
                        'variant_name' => $variant?->name,
                        'color_name' => $colorName,
                        'pack_colors' => $packColors === [] ? null : $packColors,
                        'sku' => $variant?->sku ?? $product->sku,
                        'quantity' => $quantity,
                        'unit_price' => $finalUnitPrice,
                        'cost_price' => $product->cost_price !== null
                            ? (float) $product->cost_price
                            : null,
                        'total_price' => $totalPrice,
                    ];

                    if ($variant) {
                        $variant->decrement('stock', $quantity);

                        $stockMovements[] = [
                            'product_id' => $product->id,
                            'variant' => $variant,
                            'quantity' => -$quantity,
                            'stock_after' => (int) $variant->stock,
                        ];
                    } else {
                        $product->decrement('stock', $quantity);

                        $stockMovements[] = [
                            'product_id' => $product->id,
                            'variant' => null,
                            'quantity' => -$quantity,
                            'stock_after' => (int) $product->stock,
                        ];
                    }
                }

                $subtotal = round($subtotal, 2);
                $discount = round($discount, 2);

                $couponCode = isset($validated['coupon_code'])
                    ? Coupon::normalizeCode($validated['coupon_code'])
                    : null;

                $couponDiscount = 0.0;
                $appliedCoupon = null;

                if ($couponCode !== null && $couponCode !== '') {
                    $appliedCoupon = Coupon::query()
                        ->where('code', $couponCode)
                        ->lockForUpdate()
                        ->first();

                    if (! $appliedCoupon || ! $appliedCoupon->is_active) {
                        abort(422, 'کد تخفیف معتبر نیست یا منقضی شده است.');
                    }

                    if (
                        $appliedCoupon->starts_at !== null
                        && $appliedCoupon->starts_at->isFuture()
                    ) {
                        abort(422, 'زمان استفاده از این کد تخفیف فرا نرسیده است.');
                    }

                    if (
                        $appliedCoupon->expires_at !== null
                        && $appliedCoupon->expires_at->isPast()
                    ) {
                        abort(422, 'کد تخفیف منقضی شده است.');
                    }

                    $couponSubtotal = round($subtotal - $discount, 2);

                    $couponError = $appliedCoupon->validationError($couponSubtotal);

                    if ($couponError !== null) {
                        abort(422, $couponError);
                    }

                    /*
                     * سقف استفادهٔ هر مشتری: برای کاربر با user_id و برای مهمان
                     * با شمارهٔ تماس سفارش سنجیده می‌شود. سفارش‌های لغوشده در
                     * شمارش نمی‌آیند (Coupon::perUserUsageError/perPhoneUsageError).
                     */
                    $perUserError = $user !== null
                        ? $appliedCoupon->perUserUsageError((int) $user->id)
                        : $appliedCoupon->perPhoneUsageError(
                            (string) $validated['phone']
                        );

                    if ($perUserError !== null) {
                        abort(422, $perUserError);
                    }

                    $couponDiscount = $appliedCoupon->calculateDiscount($couponSubtotal);

                    if ($couponDiscount <= 0) {
                        abort(
                            422,
                            'این کد تخفیف برای سبد خرید فعلی مبلغی کاهش نمی‌دهد.'
                        );
                    }

                    $discount = round($discount + $couponDiscount, 2);

                    $appliedCoupon->increment('used_count');
                }

                $netSubtotal = round($subtotal - $discount, 2);

                $shippingCost = $this->resolveShippingCost($netSubtotal);

                $vatEnabled = filter_var(
                    (string) StoreSetting::getValue('vat_enabled', '0'),
                    FILTER_VALIDATE_BOOLEAN
                );

                $vatPercent = $vatEnabled
                    ? min(
                        max(
                            (float) StoreSetting::getValue('vat_percent', 10),
                            0
                        ),
                        100
                    )
                    : 0;

                $taxableAmount = round(
                    max($taxableAmount - $couponDiscount, 0) + $shippingCost,
                    2
                );

                $taxAmount = round(
                    $taxableAmount * $vatPercent / 100,
                    2
                );

                /*
                 * کارمزد «پرداخت در محل»: فقط برای COD و بر اساس
                 * config('payment.cod_fee') (صفر = بدون کارمزد). مبلغ در خود
                 * سفارش ذخیره می‌شود تا با تغییر تنظیمات، فاکتورهای قبلی عوض
                 * نشوند.
                 */
                $codFee = $paymentMethod === PaymentMethod::COD
                    ? round(max((float) config('payment.cod_fee', 0), 0), 2)
                    : 0.0;

                $total = round(
                    $subtotal - $discount + $shippingCost + $taxAmount + $codFee,
                    2
                );

                /*
                 * سقف سفارش «پرداخت در محل»: چون هیچ پرداخت اولیه‌ای انجام
                 * نمی‌شود، مبلغ نهایی (شامل کارمزد COD) بیش از حد مجاز پذیرفته
                 * نیست. مقدار صفر در config یعنی بدون سقف. این بررسی داخل
                 * تراکنش است، پس با رد شدن سفارش، موجودی و سهمیهٔ کوپن هم
                 * برمی‌گردد.
                 */
                $codMaxTotal = (float) config('payment.cod_max_total', 0);

                if (
                    $paymentMethod === PaymentMethod::COD
                    && $codMaxTotal > 0
                    && $total > $codMaxTotal
                ) {
                    abort(
                        422,
                        'سقف مبلغ سفارش «پرداخت در محل» '
                        .number_format($codMaxTotal)
                        .' تومان است؛ برای مبالغ بیشتر از پرداخت آنلاین استفاده کنید.'
                    );
                }

                do {
                    $orderNumber = 'ORD-'
                        .now()->format('Ymd')
                        .'-'
                        .strtoupper(Str::random(6));
                } while (
                    Order::where('order_number', $orderNumber)->exists()
                );

                $order = Order::create([
                    'user_id' => $user?->id,
                    'guest_token' => $guestToken,
                    'guest_access_code' => $guestAccessCode,
                    'idempotency_key' => $idempotencyKey,
                    'order_number' => $orderNumber,
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shippingCost,
                    'discount' => $discount,
                    'coupon_code' => $couponDiscount > 0 ? $couponCode : null,
                    'coupon_discount' => $couponDiscount,
                    'tax_percent' => $vatPercent,
                    'tax_amount' => $taxAmount,
                    'cod_fee' => $codFee,
                    'total' => $total,
                    'status' => $paymentMethod === PaymentMethod::COD
                        ? OrderStatus::PROCESSING
                        : OrderStatus::PENDING,
                    'payment_status' => 'unpaid',
                    'payment_method' => $paymentMethod,
                    'recipient_name' => $validated['recipient_name'],
                    'phone' => $validated['phone'],
                    'address' => $validated['address'],
                    'postal_code' => $validated['postal_code'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'sales_channel' => 'website',
                    'utm_source' => $attribution['source'],
                    'utm_medium' => $attribution['medium'],
                    'utm_campaign' => $attribution['campaign'],
                    'utm_content' => $attribution['content'],
                    'utm_term' => $attribution['term'],
                    'referrer' => $attribution['referrer'],
                ]);

                foreach ($orderItems as $orderItem) {
                    $order->items()->create($orderItem);
                }

                /*
                 * دفتر گردش موجودی: کاهش موجودی هر قلم با شناسهٔ سفارش ثبت
                 * می‌شود تا در گزارش پنل معلوم باشد کدام سفارش موجودی را کم
                 * کرده است. اگر تراکنش برگردد، این ردیف‌ها هم برمی‌گردند.
                 */
                foreach ($stockMovements as $movement) {
                    $this->ledger->record(
                        $movement['product_id'],
                        $movement['variant'],
                        $movement['quantity'],
                        StockMovement::TYPE_ORDER,
                        $movement['stock_after'],
                        $order,
                        null,
                        'ثبت سفارش '.$order->order_number,
                    );
                }

                /*
                 * شمارندهٔ فروش محصولات در همان تراکنش بالا می‌رود تا با موجودی
                 * و اقلام سفارش هم‌یشه هم‌خوان بماند؛ لغو سفارش‌ها آن را برمی‌گرداند.
                 */
                $this->sales->record($order);

                return $order->load(
                    'items.product.images',
                    'items.variant'
                );
            }, 3);
        } catch (QueryException $e) {
            $existingOrder = $this->findIdempotentOrder(
                $user?->id,
                $guestToken,
                $idempotencyKey
            );

            if ($existingOrder) {
                return $this->respondWithExistingOrder(
                    $existingOrder,
                    $validated
                );
            }

            throw $e;
        }

        // اعلان زنگولهٔ پنل برای سفارش تازه ثبت‌شده (خطای اعلان هرگز ثبت سفارش
        // را خراب نمی‌کند).
        try {
            $this->notifications->orderPlaced($order);
        } catch (Throwable) {
            // بی‌صدا رد می‌شویم؛ سفارش ثبت شده است.
        }

        return response()->json([
            'success' => true,
            'message' => $paymentMethod === PaymentMethod::COD
                ? 'سفارش شما با روش پرداخت در محل ثبت شد؛ مبلغ را هنگام تحویل بپردازید.'
                : 'سفارش با موفقیت ایجاد شد و آماده پرداخت است.',
            'data' => $order->makeVisible('guest_access_code'),
        ], 201);
    }

    /**
     * هزینه ارسال بر اساس تنظیمات فروشگاه و مبلغ نهایی سبد.
     */
    private function resolveShippingCost(float $netSubtotal): float
    {
        $settings = StoreSetting::publicSettings();

        $freeShippingEnabled = filter_var(
            (string) $settings['free_shipping_enabled'],
            FILTER_VALIDATE_BOOLEAN
        );

        $threshold = (float) $settings['free_shipping_threshold'];

        if ($freeShippingEnabled && $threshold > 0 && $netSubtotal >= $threshold) {
            return 0.0;
        }

        return round(max((float) $settings['shipping_cost'], 0), 2);
    }

    private function requestMatchesOrder(
        Order $order,
        array $validated
    ): bool {
        $sameDetails =
            $order->recipient_name === $validated['recipient_name']
            && $order->phone === $validated['phone']
            && $order->address === $validated['address']
            && ($order->postal_code ?? null)
                === ($validated['postal_code'] ?? null)
            && ($order->notes ?? null)
                === ($validated['notes'] ?? null)
            /*
             * تغییر روش پرداخت با همان کلید Idempotency، سفارش متفاوتی است
             * و نباید سفارش قبلی را برگرداند.
             */
            && ($order->payment_method ?? PaymentMethod::ONLINE)
                === ($validated['payment_method'] ?? PaymentMethod::ONLINE);

        if (! $sameDetails) {
            return false;
        }

        $requestedItems = collect($validated['items'])
            ->mapWithKeys(function ($item) {
                $key = $item['product_id'].':'
                    .($item['variant_id'] ?? 'null');

                return [$key => (int) $item['quantity']];
            })
            ->sortKeys()
            ->all();

        $existingItems = $order->items()
            ->get(['product_id', 'variant_id', 'quantity'])
            ->mapWithKeys(function ($item) {
                $key = $item->product_id.':'
                    .($item->variant_id ?? 'null');

                return [$key => (int) $item->quantity];
            })
            ->sortKeys()
            ->all();

        return $requestedItems === $existingItems;
    }

    /**
     * یافتن سفارش قبلی با همان کلید Idempotency.
     *
     * برای کاربر ثبت‌شده مالکیت با user_id و برای مهمان با guest_token
     * سنجیده می‌شود؛ مهمان دیگری با همان کلید تصادفی به سفارش دست نمی‌یابد.
     */
    private function findIdempotentOrder(
        ?int $userId,
        ?string $guestToken,
        string $idempotencyKey
    ): ?Order {
        return Order::query()
            ->when(
                $userId !== null,
                fn ($query) => $query->where('user_id', $userId),
                fn ($query) => $query
                    ->whereNull('user_id')
                    ->where('guest_token', $guestToken)
            )
            ->where('idempotency_key', $idempotencyKey)
            ->with('items.product.images', 'items.variant')
            ->first();
    }

    /**
     * کد پیگیری یکتا برای سفارش مهمان.
     *
     * تکرار کد بعید است، اما چون ستون unique است پیش از ذخیره بررسی می‌کنیم
     * تا خطای دیتابیس رخ ندهد.
     */
    private function newGuestAccessCode(): string
    {
        do {
            $code = GuestAccessCode::generate();
        } while (
            Order::query()->where('guest_access_code', $code)->exists()
        );

        return $code;
    }

    private function respondWithExistingOrder(
        Order $order,
        array $validated
    ) {
        if (! $this->requestMatchesOrder($order, $validated)) {
            return response()->json([
                'success' => false,
                'message' => 'این کلید قبلاً برای اطلاعات سفارش دیگری استفاده شده است.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'این درخواست قبلاً ثبت شده است.',
            'data' => $order->makeVisible('guest_access_code'),
        ], 200);
    }

    public function index(Request $request)
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with('items.product.images', 'items.variant')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * جزئیات سفارش برای صاحب سفارش.
     *
     * مالکیت با توکن Sanctum (کاربر) یا هدر X-Guest-Token (سفارش مهمان)
     * سنجیده می‌شود؛ مهمان فقط سفارش خودش را می‌بیند و همین پاسخ مبنای
     * صفحهٔ فاکتور است.
     */
    public function show(Request $request, string $orderNumber)
    {
        if (! $this->hasCustomerIdentity($request)) {
            return response()->json([
                'success' => false,
                'message' => 'برای مشاهدهٔ این سفارش باید وارد حساب کاربری شوید یا شناسهٔ مرورگر مهمان ارسال شود.',
            ], 401);
        }

        $order = $this->findOwnedOrder($request, $orderNumber);

        $order?->load(
            'items.product.images',
            'items.variant',
            'returnRequest'
        );

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'سفارش موردنظر پیدا نشد.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * لغو سفارش توسط مشتری (کاربر یا مهمان با X-Guest-Token).
     *
     * قواعد قبلی دست‌نخورده است: فقط سفارش پرداخت‌نشده، لغونشده و
     * ارسال‌نشده؛ بازگردانی موجودی همچنان از OrderStockService انجام می‌شود.
     */
    public function cancel(Request $request, string $orderNumber)
    {
        if (! $this->hasCustomerIdentity($request)) {
            return response()->json([
                'success' => false,
                'message' => 'برای لغو سفارش باید وارد حساب کاربری شوید یا شناسهٔ مرورگر مهمان ارسال شود.',
            ], 401);
        }

        $result = DB::transaction(function () use ($request, $orderNumber) {
            $order = $this->findOwnedOrder($request, $orderNumber, true);

            if (! $order) {
                return [
                    'error' => 'سفارش موردنظر پیدا نشد.',
                    'status' => 404,
                ];
            }

            if (in_array($order->status, ['cancelled', 'canceled'], true)) {
                return [
                    'error' => 'این سفارش قبلاً لغو شده است.',
                    'status' => 422,
                ];
            }

            if (in_array($order->status, ['shipped', 'delivered'], true)) {
                return [
                    'error' => 'سفارش ارسال‌شده یا تحویل‌شده قابل لغو نیست.',
                    'status' => 422,
                ];
            }

            if ($order->payment_status !== 'unpaid') {
                return [
                    'error' => 'فقط سفارش پرداخت‌نشده از این مسیر قابل لغو است.',
                    'status' => 422,
                ];
            }

            if ($order->stock_restored_at !== null) {
                return [
                    'error' => 'موجودی این سفارش قبلاً بازگردانده شده است.',
                    'status' => 422,
                ];
            }

            $this->stock->restore($order);

            $order->status = 'cancelled';
            $order->save();

            // فروش ثبت‌شدهٔ این سفارش هم باید از شمارندهٔ محصولات کم شود.
            $this->sales->revert($order);

            /*
             * تخفیف کوپن با لغو سفارش مصرف‌شده نمی‌ماند؛ همان تراکنش سهمیهٔ
             * کوپن را آزاد می‌کند تا سقف کل زودتر از واقعیت پر نشود.
             */
            $this->coupons->release($order);

            return [
                'order' => $order->fresh()->load(
                    'items.product.images',
                    'items.variant'
                ),
            ];
        }, 3);

        if (isset($result['error'])) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'message' => 'سفارش با موفقیت لغو شد و موجودی آن بازگردانده شد.',
            'data' => $result['order'],
        ]);
    }

    public function destroy(Request $request, string $orderNumber)
    {
        $user = $request->user();

        $order = Order::query()
            ->where('user_id', $user->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'سفارش موردنظر پیدا نشد.',
            ], 404);
        }

        if ($order->status !== 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'فقط سفارش‌های لغوشده قابل حذف هستند.',
            ], 422);
        }

        DB::transaction(function () use ($order) {
            $order->items()->delete();
            $order->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'سفارش با موفقیت از لیست سفارش‌ها حذف شد.',
        ]);
    }

    /**
     * شروع/انجام پرداخت آنلاین سفارش.
     *
     * - در محیط local با `PAYMENT_MODE=demo`: همان پرداخت آزمایشی قبلی (بدون درگاه).
     * - در غیر این صورت: درایور پرداخت فعال (`manual` کارت به کارت به‌صورت
     *   پیش‌فرض) از مسیر `PaymentService`؛ خروجی یا `payment_url` (انتقال به
     *   درگاه) است یا `instructions` (شمارهٔ کارت و مهلت).
     */
    public function pay(Request $request, string $orderNumber)
    {
        if ($this->demoPaymentEnabled()) {
            return $this->payDemo($request, $orderNumber);
        }

        /*
         * اگر هیچ درگاهی (درگاه واقعی، کارت به کارت یا حالت آزمایشی) فعال
         * نباشد، همان قرارداد قبلی حفظ می‌شود: 403 با پیام روشن.
         */
        if (! app(PaymentGatewayManager::class)->onlineEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'پرداخت آنلاین فروشگاه فعال نیست.',
            ], 403);
        }

        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->where('user_id', $request->user()?->id)
            ->first();

        if ($order === null) {
            return response()->json([
                'success' => false,
                'message' => 'سفارش موردنظر پیدا نشد.',
            ], 404);
        }

        $gatewayKey = $request->input('gateway');

        $result = app(PaymentService::class)->start(
            $order,
            is_string($gatewayKey) ? $gatewayKey : null
        );

        if (($result['ok'] ?? false) !== true) {
            return response()->json([
                'success' => false,
                'message' => $result['error'] ?? 'شروع پرداخت ممکن نشد.',
            ], (int) ($result['status'] ?? 422));
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'] ?? 'ادامهٔ پرداخت را انجام دهید.',
            'data' => [
                'order' => $order->fresh()->load(
                    'items.product.images',
                    'items.variant'
                ),
                'payment' => $result['payment'] ?? null,
                'payment_mode' => $result['payment_mode'] ?? 'redirect',
                'payment_url' => $result['payment_url'] ?? null,
                'instructions' => $result['instructions'] ?? null,
                'awaiting_review' => (bool) ($result['awaiting_review'] ?? false),
                'already_paid' => (bool) ($result['already_paid'] ?? false),
            ],
        ]);
    }

    /** آیا حالت «پرداخت آزمایشی» محلی فعال است؟ */
    private function demoPaymentEnabled(): bool
    {
        return ! app()->environment('production')
            && config('payment.mode') === 'demo'
            && (bool) config('payment.demo_enabled');
    }

    /** پرداخت آزمایشی محلی (بدون درگاه و فقط خارج از production). */
    private function payDemo(Request $request, string $orderNumber)
    {
        /*
         * لایه دفاعی دوم: حتی اگر پیکربندی اشتباه باشد،
         * پرداخت آزمایشی هرگز در محیط production اجرا نمی‌شود.
         */
        if (
            app()->environment('production')
            || config('payment.mode') !== 'demo'
            || ! config('payment.demo_enabled')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'پرداخت آزمایشی غیرفعال است.',
            ], 403);
        }

        $user = $request->user();

        $result = DB::transaction(function () use ($user, $orderNumber) {
            $order = Order::query()
                ->where('user_id', $user->id)
                ->where('order_number', $orderNumber)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return [
                    'error' => 'سفارش موردنظر پیدا نشد.',
                    'status' => 404,
                ];
            }

            if (in_array($order->status, ['cancelled', 'canceled'], true)) {
                return [
                    'error' => 'این سفارش لغو شده و امکان پرداخت آن وجود ندارد.',
                    'status' => 422,
                ];
            }

            /*
             * سفارش پرداخت در محل از درگاه آنلاین پرداخت نمی‌شود؛ وجه هنگام
             * تحویل دریافت و توسط مدیر ثبت می‌شود.
             */
            if ($order->payment_method === PaymentMethod::COD) {
                return [
                    'error' => 'این سفارش با روش «پرداخت در محل» ثبت شده است و پرداخت آنلاین برای آن امکان‌پذیر نیست.',
                    'status' => 422,
                ];
            }

            if ($order->payment_status === 'paid') {
                return [
                    'order' => $order->load(
                        'items.product.images',
                        'items.variant'
                    ),
                    'already_paid' => true,
                ];
            }

            if ($order->payment_status !== 'unpaid') {
                return [
                    'error' => 'وضعیت پرداخت این سفارش قابل پرداخت نیست.',
                    'status' => 422,
                ];
            }

            $order->payment_status = 'paid';
            $order->paid_at = now();
            $order->status = 'processing';
            $order->save();

            return [
                'order' => $order->fresh()->load(
                    'items.product.images',
                    'items.variant'
                ),
            ];
        }, 3);

        if (isset($result['error'])) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'message' => ! empty($result['already_paid'])
                ? 'این سفارش قبلاً پرداخت شده است.'
                : 'پرداخت آزمایشی با موفقیت انجام شد.',
            'data' => $result['order'],
        ]);
    }

    /**
     * شناسهٔ معتبر مرورگر مهمان از هدر؛ در صورت نبود/نامعتبر بودن null.
     */
    private function guestTokenFrom(Request $request): ?string
    {
        $guestToken = $request->header('X-Guest-Token');

        return is_string($guestToken) && Str::isUuid($guestToken)
            ? $guestToken
            : null;
    }

    /**
     * آیا درخواست هویت مشتری دارد؟ (توکن Sanctum یا شناسهٔ مهمان)
     */
    private function hasCustomerIdentity(Request $request): bool
    {
        return $request->user('sanctum') !== null
            || $this->guestTokenFrom($request) !== null;
    }

    /**
     * یافتن سفارش متعلق به همان کاربر یا همان مرورگر مهمان.
     *
     * برای کاربر با user_id و برای مهمان با (user_id = NULL و guest_token)
     * فیلتر می‌شود تا هیچ سفارشی بین هویت‌ها جابه‌جا نشود.
     */
    private function findOwnedOrder(
        Request $request,
        string $orderNumber,
        bool $lock = false
    ): ?Order {
        $user = $request->user('sanctum');

        $query = Order::query()->where('order_number', $orderNumber);

        if ($user !== null) {
            $query->where('user_id', $user->id);
        } else {
            $guestToken = $this->guestTokenFrom($request);

            if ($guestToken === null) {
                return null;
            }

            $query->whereNull('user_id')->where('guest_token', $guestToken);
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * شناسهٔ یکتای یک قلم سفارش.
     *
     * محصول یکسان با تنوع یا رنگ متفاوت، دو قلم مستقل است؛ اما تکرار دقیق
     * همان ترکیب در دو ردیف پذیرفته نمی‌شود.
     *
     * @param  array<string, mixed>  $item
     */
    private function itemIdentity(array $item): string
    {
        $packSignature = collect($item['pack_colors'] ?? [])
            ->map(fn ($entry): string => trim((string) ($entry['name'] ?? ''))
                .'='.trim((string) ($entry['color'] ?? '')))
            ->sort()
            ->implode('|');

        return implode(':', [
            (string) ($item['product_id'] ?? ''),
            (string) ($item['variant_id'] ?? 'null'),
            trim((string) ($item['color_name'] ?? '')),
            $packSignature,
        ]);
    }
}
