<?php

namespace Modules\Catalog\App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;

/**
 * Clear products, brands and their media for quick scraping testing.
 * Deletes: products, brands, url_rewrite (product/brand), media files.
 */
class ClearCatalogForScrapingCommand extends Command
{
    protected $signature = 'catalog:clear-for-scraping
                            {--force : Skip confirmation}
                            {--media-only : Only delete MediaItems (gallery) and their files}';

    protected $description = 'Clear products, brands, their media and url_rewrites for scraping tests';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This will permanently delete all products, brands and their media. Continue?')) {
            $this->warn('Aborted.');
            return 1;
        }

        if ($this->option('media-only')) {
            return $this->clearMediaItemsOnly();
        }

        $productsCount = Product::count();
        $brandsCount = Brand::count();

        $this->info("Deleting {$productsCount} products (media files will be removed automatically)...");
        Product::query()->chunkById(100, function ($products) {
            foreach ($products as $product) {
                $product->delete();
            }
            $this->output->write('.');
        });
        $this->newLine();

        $this->info("Deleting {$brandsCount} brands...");
        Brand::query()->chunkById(100, function ($brands) {
            foreach ($brands as $brand) {
                $brand->delete();
            }
            $this->output->write('.');
        });
        $this->newLine();

        if (Schema::hasTable('url_rewrite')) {
            $deleted = DB::table('url_rewrite')
                ->whereIn('entity_type', [UrlRewrite::ENTITY_PRODUCT, UrlRewrite::ENTITY_BRAND])
                ->delete();
            $this->info("Removed {$deleted} url_rewrite rows (product/brand).");
        }

        $this->clearFeaturedProductIds();

        $this->info('Done. Products, brands and their media cleared.');
        return 0;
    }

    protected function clearFeaturedProductIds(): void
    {
        if (! Schema::hasTable('category_store') || ! Schema::hasColumn('category_store', 'featured_product_ids')) {
            return;
        }
        $updated = DB::table('category_store')->whereNotNull('featured_product_ids')->update(['featured_product_ids' => null]);
        if ($updated > 0) {
            $this->info("Cleared featured_product_ids from {$updated} category_store rows.");
        }
    }

    protected function clearMediaItemsOnly(): int
    {
        $mediaItemClass = \Modules\Media\App\Models\MediaItem::class;
        if (! class_exists($mediaItemClass)) {
            $this->error('MediaItem model not found.');
            return 1;
        }

        $count = $mediaItemClass::count();
        $this->info("Deleting {$count} MediaItems (gallery) and their files...");
        $mediaItemClass::query()->chunkById(50, function ($items) {
            foreach ($items as $item) {
                $item->delete();
            }
            $this->output->write('.');
        });
        $this->newLine();
        $this->info('Done. MediaItems cleared.');
        return 0;
    }
}
