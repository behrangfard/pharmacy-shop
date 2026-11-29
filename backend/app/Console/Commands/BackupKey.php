<?php

namespace App\Console\Commands;

use App\Services\Backups\BackupCipher;
use Illuminate\Console\Command;

/**
 * ساخت کلید رمزنگاری بکاپ.
 *
 * کلید فقط در env سرور (`BACKUP_ENCRYPTION_KEY`) قرار می‌گیرد و هیچ‌جا در
 * مخزن/سند نوشته نمی‌شود. اگر این کلید از دست برود، بکاپ‌های رمزگذاری‌شده
 * قابل بازیابی نیستند؛ پس یک نسخهٔ مطمئن از آن را جدا از سرور نگه دارید.
 */
class BackupKey extends Command
{
    protected $signature = 'backup:key';

    protected $description = 'ساخت کلید تازه برای رمزنگاری بکاپ (BACKUP_ENCRYPTION_KEY)';

    public function handle(): int
    {
        $this->warn('این مقدار را فقط در env سرور بگذارید و در چت، سند یا مخزن ننویسید.');
        $this->line(BackupCipher::generateKey());
        $this->line('بدون این کلید، بکاپ‌های رمزگذاری‌شده بازیابی نمی‌شوند؛ نسخهٔ پشتیبان آن را جدا نگه دارید.');

        return self::SUCCESS;
    }
}
