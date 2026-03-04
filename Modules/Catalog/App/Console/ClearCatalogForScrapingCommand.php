<?php

namespace Modules\Catalog\App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductQuestion;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Catalog\App\Models\UrlRewrite;

/**
 * Clear products, brands and their media for quick scraping testing.
 * Deletes: products, brands, url_rewrite (product/brand), media files.
 * Options: --variants, --attributes, --questions, --reviews, --inventory, --sales
 */
class ClearCatalogForScrapingCommand extends Command
{
    protected $signature = 'catalog:clear-for-scraping
                            {--force : Skip confirmation}
                            {--media-only : Only delete MediaItems (gallery) and their files}
                            {--variants : Also delete all product variants}
                            {--attributes : Also delete all attributes and their values}
                            {--questions : Also delete product Q&A (product_questions)}
                            {--reviews : Also delete product reviews and aggregates}
                            {--inventory : Also clear entire inventory (stocks, movements, reservations, adjustments, transfers, replenishments)}
                            {--sales : Also clear orders, invoices, shipments, credit memos, RMA, payments}';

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

        if ($this->option('sales')) {
            $this->clearSales();
        }

        if ($this->option('inventory')) {
            $this->clearInventory();
        }

        if ($this->option('reviews')) {
            $this->clearReviews();
        }

        if ($this->option('questions')) {
            $this->clearQuestions();
        }

        if ($this->option('variants')) {
            $this->clearVariants();
        }

        if ($this->option('attributes')) {
            $this->clearAttributes();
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

    protected function clearVariants(): void
    {
        if (! Schema::hasTable('product_variants')) {
            return;
        }
        $count = ProductVariant::count();
        $this->info("Deleting {$count} product variants...");
        if (Schema::hasTable('product_variant_attribute')) {
            DB::table('product_variant_attribute')->delete();
        }
        ProductVariant::query()->delete();
        $this->newLine();
    }

    protected function clearAttributes(): void
    {
        if (! Schema::hasTable('attributes')) {
            return;
        }
        $count = Attribute::count();
        $this->info("Deleting {$count} attributes (values and dependencies cascade)...");
        if (Schema::hasTable('product_variant_attribute')) {
            DB::table('product_variant_attribute')->delete();
        }
        if (Schema::hasTable('product_configurable_attributes')) {
            DB::table('product_configurable_attributes')->delete();
        }
        if (Schema::hasTable('product_attribute')) {
            DB::table('product_attribute')->delete();
        }
        if (Schema::hasTable('category_store') && Schema::hasColumn('category_store', 'filterable_attribute_ids')) {
            DB::table('category_store')->whereNotNull('filterable_attribute_ids')->update(['filterable_attribute_ids' => null]);
        }
        Attribute::query()->delete();
        $this->newLine();
    }

    protected function clearQuestions(): void
    {
        if (! Schema::hasTable('product_questions')) {
            return;
        }
        $count = ProductQuestion::count();
        $this->info("Deleting {$count} product Q&A (product_questions)...");
        ProductQuestion::query()->delete();
        $this->newLine();
    }

    protected function clearReviews(): void
    {
        if (! Schema::hasTable('product_reviews')) {
            return;
        }
        $tables = [
            'product_review_votes' => 'product_reviews',
            'product_review_photos' => 'product_reviews',
            'product_review_reports' => 'product_reviews',
        ];
        foreach ($tables as $table => $refTable) {
            if (Schema::hasTable($table)) {
                $deleted = DB::table($table)->delete();
                $this->info("Deleted {$deleted} rows from {$table}.");
            }
        }
        $reviewsCount = DB::table('product_reviews')->count();
        DB::table('product_reviews')->delete();
        $this->info("Deleted {$reviewsCount} product reviews.");
        if (Schema::hasTable('product_review_aggregates')) {
            $aggDeleted = DB::table('product_review_aggregates')->delete();
            $this->info("Deleted {$aggDeleted} product_review_aggregates.");
        }
        $this->newLine();
    }

    protected function clearInventory(): void
    {
        $tables = [
            'inventory_reservations',
            'inventory_movements',
            'inventory_adjustment_items',
            'inventory_adjustments',
            'inventory_transfer_items',
            'inventory_transfers',
            'inventory_replenishment_order_items',
            'inventory_replenishment_orders',
            'inventory_stocks',
        ];
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $deleted = DB::table($table)->count();
                DB::table($table)->delete();
                $this->info("Cleared {$table}: {$deleted} rows deleted.");
            }
        }
        $this->newLine();
    }

    protected function clearSales(): void
    {
        $tables = [
            'shipment_events',
            'shipment_items',
            'shipments',
            'invoice_items',
            'invoices',
            'credit_memo_items',
            'credit_memos',
            'rma_return_items',
            'rma_returns',
            'payments',
            'order_status_histories',
            'order_addresses',
            'order_items',
            'orders',
        ];
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $deleted = DB::table($table)->count();
                DB::table($table)->delete();
                $this->info("Cleared {$table}: {$deleted} rows deleted.");
            }
        }
        $this->newLine();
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
