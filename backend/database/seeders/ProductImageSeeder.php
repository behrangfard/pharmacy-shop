<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * تصویر جایگزین (placeholder) برای محصولاتی که هیچ تصویری ندارند.
 *
 * فایل‌ها از `database/seeders/assets/product-placeholders/{slug}.jpg` خوانده
 * و روی دیسک عمومی (`product-images/{id}/{slug}.jpg`) کپی می‌شوند. فقط وقتی
 * محصول از قبل تصویری نداشته باشد تصویر وصل می‌شود، پس عکس واقعیِ آپلودشده از
 * پنل هرگز جایگزین نمی‌شود و اجرای تکراری هم idempotent است.
 */
class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        $sourceDir = database_path('seeders/assets/product-placeholders');

        if (! is_dir($sourceDir)) {
            $this->command?->warn(
                'ProductImageSeeder: assets folder not found, skipped.'
            );

            return;
        }

        $disk = Storage::disk('public');
        $attached = 0;

        foreach (glob($sourceDir.'/*.jpg') ?: [] as $file) {
            $slug = basename($file, '.jpg');

            $product = Product::query()->where('slug', $slug)->first();

            if (! $product instanceof Product || $product->images()->exists()) {
                continue;
            }

            $path = 'product-images/'.$product->id.'/'.$slug.'.jpg';

            DB::transaction(function () use ($disk, $file, $path, $product, &$attached): void {
                $disk->put($path, (string) file_get_contents($file));

                $product->images()->create([
                    'path' => $path,
                    'alt' => $product->getAttribute('name'),
                    'sort_order' => 1,
                    'is_primary' => true,
                ]);

                $product->update([
                    'thumbnail' => $path,
                ]);

                $attached++;
            });
        }

        $this->command?->info(
            "ProductImageSeeder: {$attached} placeholder image(s) attached."
        );
    }
}
