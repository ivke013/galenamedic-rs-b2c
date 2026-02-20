<?php

namespace Modules\Catalog\App\Console;

use Illuminate\Console\Command;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Store\App\Models\Store;

/**
 * Attach categories to stores when their parent is already in the store.
 * Fixes subcategories that were created without category_store pivot rows.
 */
class SyncCategoryStoreCommand extends Command
{
    protected $signature = 'catalog:sync-category-store {--store= : Store ID (optional, syncs all stores if omitted)}';

    protected $description = 'Attach categories to stores when their parent is in the store (fixes missing subcategories in menu)';

    public function handle(CategoryService $categoryService): int
    {
        $storeId = $this->option('store');
        $stores = $storeId
            ? Store::where('id', (int) $storeId)->get()
            : Store::all();

        if ($stores->isEmpty()) {
            $this->warn('No stores found.');
            return 0;
        }

        $totalAttached = 0;

        foreach ($stores as $store) {
            $attached = $this->syncStore($categoryService, $store->id);
            $totalAttached += $attached;
            if ($attached > 0) {
                $this->info("Store {$store->id} ({$store->name}): attached {$attached} categories.");
            }
        }

        if ($totalAttached > 0) {
            $this->info("Total: {$totalAttached} category-store attachments created.");
        } else {
            $this->info('All categories already attached to their stores. Nothing to sync.');
        }

        return 0;
    }

    protected function syncStore(CategoryService $categoryService, int $storeId): int
    {
        $attached = 0;
        $inStore = Category::whereHas('stores', fn ($q) => $q->where('stores.id', $storeId))
            ->pluck('id')
            ->flip()
            ->all();

        $changed = true;
        while ($changed) {
            $changed = false;
            $parentIds = array_keys($inStore);
            $children = Category::whereIn('parent_id', $parentIds)
                ->whereNotIn('id', $parentIds)
                ->get();

            foreach ($children as $cat) {
                try {
                    $categoryService->attachToStore($cat, $storeId);
                    $inStore[$cat->id] = true;
                    $attached++;
                    $changed = true;
                } catch (\Throwable $e) {
                    $this->warn("  Skip cat {$cat->id}: {$e->getMessage()}");
                }
            }
        }

        return $attached;
    }
}
