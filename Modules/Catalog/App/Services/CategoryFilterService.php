<?php

namespace Modules\Catalog\App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;

class CategoryFilterService
{
    /**
     * Union of filterable attribute IDs for category and optionally selected subcategories.
     */
    public static function resolveFilterableAttributeIds(Category $category, int $storeId, array $selectedCategoryIds, array $validBaseIds): array
    {
        if (! $category->getIsAnchor($storeId)) {
            return $category->getFilterableAttributeIds($storeId) ?: [];
        }
        $ids = $category->getFilterableAttributeIds($storeId) ?: [];
        if (! empty($selectedCategoryIds)) {
            $selectedCategoryIds = array_intersect($selectedCategoryIds, $validBaseIds);
            foreach ($selectedCategoryIds as $cid) {
                $cat = Category::find($cid);
                if ($cat) {
                    $ids = array_merge($ids, $cat->getFilterableAttributeIds($storeId) ?: []);
                }
            }
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        return $ids ?: Attribute::where('is_filterable', true)->pluck('id')->all();
    }

    public static function applyBrandFilterToQuery($query, Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $brandIds = $request->query('filter_brand', $request->query('brand_ids', []));
        $brandIds = is_array($brandIds) ? array_map('intval', array_filter($brandIds)) : (array) ($brandIds ? [(int) $brandIds] : []);
        if (! empty($brandIds)) {
            $query->whereIn('products.brand_id', $brandIds);
        }

        return $query;
    }

    public static function applyAttributeFiltersToQuery($query, Request $request, array $filterableIds): \Illuminate\Database\Eloquent\Builder
    {
        foreach ($filterableIds as $attrId) {
            $query = self::applySingleAttributeFilterToQuery($query, $request, $attrId);
        }

        return $query;
    }

    public static function applySingleAttributeFilterToQuery($query, Request $request, int $attrId): \Illuminate\Database\Eloquent\Builder
    {
        $vals = $request->query('filter_'.$attrId, []);
        if (! is_array($vals)) {
            $vals = $vals ? [$vals] : [];
        }
        $vals = array_filter(array_map('trim', $vals));
        if (empty($vals)) {
            return $query;
        }
        // Match products with value in product_attribute (simple) OR in product_variant_attribute (configurable)
        $query->where(function ($q) use ($attrId, $vals) {
            $q->whereExists(function ($sub) use ($attrId, $vals) {
                $sub->select(DB::raw(1))
                    ->from('product_attribute')
                    ->whereColumn('product_attribute.product_id', 'products.id')
                    ->where('product_attribute.attribute_id', $attrId)
                    ->whereIn('product_attribute.value', $vals);
            });
            if (Schema::hasTable('product_variants') && Schema::hasTable('product_variant_attribute')) {
                $q->orWhereExists(function ($sub) use ($attrId, $vals) {
                    $sub->select(DB::raw(1))
                        ->from('product_variant_attribute')
                        ->join('product_variants', 'product_variants.id', '=', 'product_variant_attribute.product_variant_id')
                        ->whereColumn('product_variants.product_id', 'products.id')
                        ->where('product_variant_attribute.attribute_id', $attrId)
                        ->whereIn('product_variant_attribute.value', $vals);
                });
            }
        });

        return $query;
    }

    public static function applyPriceFilterToQuery($query, Request $request, float $priceMin, float $priceMax): \Illuminate\Database\Eloquent\Builder
    {
        $priceMinReq = $request->query('price_min');
        $priceMaxReq = $request->query('price_max');
        if ($priceMinReq !== null && $priceMinReq !== '') {
            $query->where('products.price', '>=', (float) $priceMinReq);
        }
        if ($priceMaxReq !== null && $priceMaxReq !== '') {
            $query->where('products.price', '<=', (float) $priceMaxReq);
        }

        return $query;
    }

    /**
     * Build brand filter list with faceted counts for the given category scope.
     */
    public static function buildBrandFilters(Category $category, int $storeId, array $categoryIds, Request $request, array $filterableIds, ?float $priceMin, ?float $priceMax): \Illuminate\Support\Collection
    {
        if (! $category->getIncludeBrandInFilters($storeId)) {
            return collect();
        }
        $baseFilterQuery = fn () => Product::query()
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
            ->where('products.enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $storeId));
        $brandCountQuery = $baseFilterQuery();
        $brandCountQuery = self::applyAttributeFiltersToQuery($brandCountQuery, $request, $filterableIds);
        $brandCountQuery = self::applyPriceFilterToQuery($brandCountQuery, $request, $priceMin ?? 0, $priceMax ?? 100);

        return $brandCountQuery
            ->whereNotNull('products.brand_id')
            ->select('products.brand_id', DB::raw('COUNT(*) as product_count'))
            ->groupBy('products.brand_id')
            ->get()
            ->map(function ($row) {
                $brand = Brand::find($row->brand_id);

                return [
                    'id' => $row->brand_id,
                    'name' => $brand ? $brand->getName() : (string) $row->brand_id,
                    'count' => (int) $row->product_count,
                ];
            })
            ->filter(fn ($b) => $b['id'] && $b['count'] > 0)
            ->values();
    }

    /**
     * Build filterable attributes with values and optional faceted counts.
     * Includes values from product_attribute (simple products) and product_variant_attribute (configurable products).
     */
    public static function buildFilterableAttributes(Category $category, int $storeId, array $categoryIds, Request $request, array $filterableIds, ?float $priceMin, ?float $priceMax, bool $filterShowCounts): \Illuminate\Support\Collection
    {
        if (empty($filterableIds)) {
            return collect();
        }
        $baseFilterQuery = fn () => Product::query()
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
            ->where('products.enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $storeId));

        $attributes = Attribute::whereIn('id', $filterableIds)->orderBy('name')->get();

        return $attributes->map(function ($attr) use ($baseFilterQuery, $request, $filterableIds, $filterShowCounts, $priceMin, $priceMax) {
            $countQuery = $baseFilterQuery();
            $countQuery = self::applyBrandFilterToQuery($countQuery, $request);
            foreach ($filterableIds as $aid) {
                if ($aid == $attr->id) {
                    continue;
                }
                $countQuery = self::applySingleAttributeFilterToQuery($countQuery, $request, $aid);
            }
            $countQuery = self::applyPriceFilterToQuery($countQuery, $request, $priceMin ?? 0, $priceMax ?? 100);
            $productIdsInScope = $countQuery->pluck('id');

            $valuesWithCount = self::getAttributeValuesWithCounts(
                $attr->id,
                $productIdsInScope->all(),
                $filterShowCounts
            );

            $values = $valuesWithCount->map(function ($row) use ($filterShowCounts) {
                return $filterShowCounts ? ['value' => $row->value, 'count' => (int) $row->cnt] : ['value' => $row->value, 'count' => null];
            })->all();

            return [
                'id' => $attr->id,
                'name' => $attr->getName(),
                'code' => $attr->code ?? null,
                'values' => $values,
            ];
        })->filter(fn ($a) => ! empty($a['values']));
    }

    /**
     * Get attribute values with counts from both product_attribute and product_variant_attribute.
     * Merges values from simple products (product_attribute) and configurable products (product_variant_attribute).
     */
    protected static function getAttributeValuesWithCounts(int $attributeId, array $productIds, bool $filterShowCounts): \Illuminate\Support\Collection
    {
        if (empty($productIds)) {
            return collect();
        }

        $maxIds = 5000;
        $idsToUse = count($productIds) > $maxIds ? array_slice(array_values($productIds), 0, $maxIds) : $productIds;

        $pairs = collect();

        try {
            $fromProductAttr = DB::table('product_attribute')
                ->where('attribute_id', $attributeId)
                ->whereIn('product_id', $idsToUse)
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->select('value', 'product_id');
            foreach ($fromProductAttr->get() as $row) {
                $pairs->push((object) ['value' => $row->value, 'product_id' => $row->product_id]);
            }

            if (Schema::hasTable('product_variants') && Schema::hasTable('product_variant_attribute')) {
                $fromVariantAttr = DB::table('product_variant_attribute')
                    ->join('product_variants', 'product_variants.id', '=', 'product_variant_attribute.product_variant_id')
                    ->where('product_variant_attribute.attribute_id', $attributeId)
                    ->whereIn('product_variants.product_id', $idsToUse)
                    ->whereNotNull('product_variant_attribute.value')
                    ->where('product_variant_attribute.value', '!=', '')
                    ->select('product_variant_attribute.value as value', 'product_variants.product_id');
                foreach ($fromVariantAttr->get() as $row) {
                    $pairs->push((object) ['value' => $row->value, 'product_id' => $row->product_id]);
                }
            }
        } catch (\Throwable $e) {
            return collect();
        }

        return $pairs
            ->groupBy('value')
            ->map(function ($rows, $value) use ($filterShowCounts) {
                $cnt = $filterShowCounts ? $rows->pluck('product_id')->unique()->count() : 1;

                return (object) ['value' => $value, 'cnt' => (int) $cnt];
            })
            ->values()
            ->sortBy('value')
            ->values();
    }
}
