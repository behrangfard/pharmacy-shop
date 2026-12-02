<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * متن اختصاصی کارت محصول.
     *
     * اگر خالی بماند، کارت ویترین همان «نام» و «توضیح کوتاه» محصول را نشان
     * می‌دهد. این دو ستون فقط برای کارت‌اند و نام/توضیح صفحهٔ محصول و سئو
     * را تغییر نمی‌دهند.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('card_title', 60)
                ->nullable()
                ->after('short_description');

            $table->string('card_subtitle', 90)
                ->nullable()
                ->after('card_title');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['card_title', 'card_subtitle']);
        });
    }
};
