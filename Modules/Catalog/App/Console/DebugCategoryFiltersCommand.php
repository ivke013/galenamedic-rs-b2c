<?php

namespace Modules\Catalog\App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Category;

class DebugCategoryFiltersCommand extends Command
{
    protected $signature = 'catalog:debug-category-filters {category_id=259 : Category ID to inspect}';

    protected $description = 'Check category_store and product_attribute data for filterable attributes (e.g. category 259)';

    public function handle(): int
    {
        $categoryId = (int) $this->argument('category_id');

        $this->info("=== Category {$categoryId} – category_store (pivot) ===");
        $rows = DB::table('category_store')->where('category_id', $categoryId)->get();
        if ($rows->isEmpty()) {
            $this->warn("No category_store row(s) for category_id={$categoryId}. Category must be assigned to at least one store.");

            return 1;
        }
        foreach ($rows as $r) {
            $filterable = $r->filterable_attribute_ids ?? null;
            if (is_string($filterable)) {
                $filterable = json_decode($filterable, true);
            }
            $this->line("  store_id={$r->store_id} | is_anchor=".($r->is_anchor ? '1' : '0')
                .' | include_brand_in_filters='.(isset($r->include_brand_in_filters) ? ($r->include_brand_in_filters ? '1' : '0') : 'null')
                .' | filter_show_counts='.(isset($r->filter_show_counts) ? ($r->filter_show_counts ? '1' : '0') : 'null')
                .' | display_mode='.($r->display_mode ?? 'null'));
            $this->line('  filterable_attribute_ids: '.(is_array($filterable) ? json_encode($filterable) : (string) $filterable));
        }

        $category = Category::with('stores')->find($categoryId);
        if (! $category) {
            $this->warn("Category {$categoryId} not found.");

            return 1;
        }

        $this->newLine();
        $this->info('=== Attribute table: is_filterable and names (for IDs in pivot) ===');
        $allAttrIds = $rows->flatMap(function ($r) {
            $v = $r->filterable_attribute_ids ?? null;
            if (is_string($v)) {
                $v = json_decode($v, true);
            }

            return is_array($v) ? $v : [];
        })->unique()->filter()->values()->all();
        if (empty($allAttrIds)) {
            $this->warn('  No filterable_attribute_ids in pivot. Add attribute IDs in admin (Filterable attributes).');
        } else {
            $attrs = DB::table('attributes')->whereIn('id', $allAttrIds)->get(['id', 'name', 'code', 'is_filterable']);
            foreach ($attrs as $a) {
                $this->line("  id={$a->id} name={$a->name} code=".($a->code ?? '').' is_filterable='.($a->is_filterable ? '1' : '0'));
            }
        }

        $this->newLine();
        $this->info('=== Products in category (product_category) and product_attribute counts per store ===');
        foreach ($rows as $r) {
            $storeId = $r->store_id;
            $categoryIds = $this->getCategoryIdsForStore($category, $storeId);
            $productIds = DB::table('product_category')
                ->whereIn('category_id', $categoryIds)
                ->distinct()
                ->pluck('product_id');
            $productCount = $productIds->count();
            $this->line("  store_id={$storeId} | categoryIds=".json_encode($categoryIds)." | products in category: {$productCount}");

            if ($productCount === 0) {
                $this->warn('  No products in this category; filter values will be empty.');

                continue;
            }
            $raw = $r->filterable_attribute_ids ?? null;
            $filterableIds = is_array($raw) ? $raw : (is_string($raw) ? (json_decode($raw, true) ?: []) : []);
            if (empty($filterableIds)) {
                $this->warn('  No filterable_attribute_ids for this store.');

                continue;
            }
            foreach ($filterableIds as $attrId) {
                $attrId = (int) $attrId;
                $count = DB::table('product_attribute')
                    ->where('attribute_id', $attrId)
                    ->whereIn('product_id', $productIds->all())
                    ->whereNotNull('value')
                    ->where('value', '!=', '')
                    ->count();
                $this->line("    attribute_id={$attrId} → product_attribute rows with non-empty value: {$count}");
            }
        }

        $this->newLine();
        $this->info('Done. If filterable_attribute_ids is set but product_attribute counts are 0, assign attribute values to products (e.g. in product edit).');

        return 0;
    }

    private function getCategoryIdsForStore(Category $category, int $storeId): array
    {
        $category->load('stores');
        $pivot = $category->storePivot($storeId);
        $isAnchor = $pivot ? (bool) ($pivot->is_anchor ?? true) : true;
        if (! $isAnchor) {
            return [$category->id];
        }

        return $category->getDescendantIds();
    }
}
