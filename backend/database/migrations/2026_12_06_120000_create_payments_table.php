<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تراکنش‌های پرداخت آنلاین (درگاه واقعی، «کارت به کارت» و حالت آزمایشی).
 *
 * هر تلاش پرداخت یک ردیف می‌سازد تا:
 * - سابقهٔ تلاش‌ها و کد رهگیری بانکی (ref_id) نگه داشته شود،
 * - بازگشت مکرر از درگاه سفارش را دوباره «پرداخت‌شده» نکند (idempotent)،
 * - «کارت به کارت» تا تایید مدیر در وضعیت awaiting_review بماند.
 *
 * `callback_token` کلید تصادفی بازگشت از درگاه است: مسیر callback عمومی است و
 * بدون این توکن نمی‌توان تراکنشی را بست.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            /** کلید درایور: manual | fake | (در آینده zarinpal و…) */
            $table->string('gateway', 32);

            /** pending | awaiting_review | paid | failed | cancelled | expired */
            $table->string('status', 24)->default('pending');

            $table->decimal('amount', 12, 2);

            /** شناسهٔ تراکنش در درگاه/بانک (کد پیگیری). */
            $table->string('ref_id', 191)->nullable();

            /** شناسهٔ نشست پرداخت در درگاه (authority/token). */
            $table->string('authority', 191)->nullable();

            /** توکن بازگشت از درگاه؛ بدون آن callback پذیرفته نمی‌شود. */
            $table->string('callback_token', 64)->nullable();

            /** شماره پیگیری/۴ رقم آخر کارت که مشتری در «کارت به کارت» وارد می‌کند. */
            $table->string('payer_reference', 191)->nullable();

            $table->text('failure_reason')->nullable();
            $table->json('payload')->nullable();

            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['gateway', 'authority']);
            $table->index('status');
        });

        if (! Schema::hasColumn('orders', 'payment_gateway')) {
            Schema::table('orders', function (Blueprint $table) {
                /*
                 * درایوری که سفارش با آن پرداخت شده است؛ برای گزارش‌ها و
                 * هماهنگی با درگاه‌ها لازم است.
                 */
                $table->string('payment_gateway', 32)->nullable()->after('payment_method');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        if (Schema::hasColumn('orders', 'payment_gateway')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('payment_gateway');
            });
        }
    }
};
