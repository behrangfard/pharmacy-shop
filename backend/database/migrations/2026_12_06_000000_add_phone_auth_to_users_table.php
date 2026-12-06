<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * ورود و ثبت‌نام با پیامک (OTP):
 * - `email` و `password` اختیاری می‌شوند تا حساب پیامکی فقط با موبایل ساخته شود
 *   (حساب رمزدار قبلی هیچ تغییری نمی‌کند؛ رمز فقط NULLپذیر شده است).
 * - `phone_verified_at` لحظهٔ تأیید مالکیت شماره با کد پیامکی را ثبت می‌کند.
 * - `users.phone` یکتا می‌شود چون شناسهٔ ورود پیامکی است؛ «» ابتدا NULL می‌شود
 *   تا کاربران بدون شماره یکتایی را نشکنند.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
        });

        DB::table('users')->where('phone', '')->update(['phone' => null]);

        try {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('phone');
            });
        } catch (\Throwable $exception) {
            /*
             * اگر داده‌های موجود شمارهٔ تکراری داشته باشند، مهاجرت متوقف نمی‌شود؛
             * ورود پیامکی با اولین حسابِ آن شماره کار می‌کند و یکتاسازی بعد از
             * پاک‌سازی دستی داده تکرار می‌شود.
             */
            Log::warning('users.phone unique index skipped: '.$exception->getMessage());
        }
    }

    public function down(): void
    {
        try {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['phone']);
            });
        } catch (\Throwable) {
            // ایندکس وجود نداشت؛ ادامه می‌دهیم.
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone_verified_at');
        });
    }
};
