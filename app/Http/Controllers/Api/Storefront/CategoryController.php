<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\CategoryResource;
use App\Http\Resources\Storefront\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\CategoryFilterService;

class CategoryController extends Controller
{
    /**
     * List root-level categories (children of store root).
     */
    public function index(): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $root = $store->rootCategory;
        if (! $root) {
            return response()->json(['categories' => []]);
        }

        $categories = Category::where('parent_id', $root->id)
            ->forStore($store->id)
            ->with(['stores', 'children' => fn ($q) => $q->forStore($store->id)])
            ->get();

        $positions = DB::table('category_store')
            ->where('store_id', $store->id)
            ->whereIn('category_id', $categories->pluck('id'))
            ->pluck('position', 'category_id');

        $categories = $categories->sortBy(fn ($c) => $positions[$c->id] ?? 999)->values();

        return response()->json([
            'categories' => CategoryResource::collection($categories),
        ]);
    }

    /**
     * Get category by ID with products.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $category = Category::query()
            ->forStore($store->id)
            ->with(['stores', 'parent'])
            ->find($id);

        if (! $category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        if (! $category->isVisibleBySchedule($store->id)) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        $children = Category::where('parent_id', $category->id)
            ->forStore($store->id)
            ->with('stores')
            ->get();
        $positions = DB::table('category_store')
            ->where('store_id', $store->id)
            ->whereIn('category_id', $children->pluck('id'))
            ->pluck('position', 'category_id');
        $children = $children->sortBy(fn ($c) => $positions[$c->id] ?? 999)->values();
        $category->setRelation('children', $children);

        $pivot = $category->storePivot($store->id);
        $displayMode = $pivot->display_mode ?? Category::DISPLAY_PRODUCTS_AND_PAGE;
        $sortBy = $request->query('sort', Category::SORT_NEWEST);
        $perPage = (int) $request->query('per_page', 12);
        $perPage = $perPage > 0 && $perPage <= 48 ? $perPage : 12;

        $products = collect();
        $categoryIds = null;
        $selectedCategoryIds = $request->query('category_ids', []);
        $selectedCategoryIds = is_array($selectedCategoryIds) ? array_map('intval', array_filter($selectedCategoryIds)) : [];
        $validBaseIds = array_merge([$category->id], $children->pluck('id')->all());

        if (in_array($displayMode, [Category::DISPLAY_PRODUCTS, Category::DISPLAY_PRODUCTS_AND_PAGE])) {
            $isAnchor = $category->getIsAnchor($store->id);
            $categoryIds = $isAnchor ? $category->getDescendantIds() : [$category->id];
            if (! empty($selectedCategoryIds)) {
                $selectedCategoryIds = array_intersect($selectedCategoryIds, $validBaseIds);
                if (! empty($selectedCategoryIds)) {
                    $categoryIds = [];
                    foreach ($selectedCategoryIds as $cid) {
                        $cat = Category::find($cid);
                        if ($cat) {
                            $categoryIds = array_merge($categoryIds, $cat->getDescendantIds());
                        }
                    }
                    $categoryIds = array_unique($categoryIds);
                }
            }

            $filterableIds = CategoryFilterService::resolveFilterableAttributeIds($category, $store->id, $selectedCategoryIds, $validBaseIds);
            $includeBrandInFilters = $category->getIncludeBrandInFilters($store->id);

            $q = Product::query()
                ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
                ->where('products.enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id));
            if ($includeBrandInFilters) {
                $q = CategoryFilterService::applyBrandFilterToQuery($q, $request);
            }
            $q = CategoryFilterService::applyAttributeFiltersToQuery($q, $request, $filterableIds);

            $priceStats = (clone $q)->selectRaw('COALESCE(MIN(products.price), 0) as min_price, COALESCE(MAX(products.price), 100) as max_price')->first();
            $priceMin = (float) ($priceStats->min_price ?? 0);
            $priceMax = (float) ($priceStats->max_price ?? 100);
            if ($priceMax <= $priceMin) {
                $priceMax = $priceMin + 100;
            }
            $q = CategoryFilterService::applyPriceFilterToQuery($q, $request, $priceMin, $priceMax);

            $sortDirection = $request->query('dir', 'asc');
            if ($sortBy === Category::SORT_POSITION && count($categoryIds) > 1) {
                $idsStr = implode(',', array_map('intval', $categoryIds));
                $q->orderByRaw("(SELECT MIN(pc.position) FROM product_category pc WHERE pc.product_id = products.id AND pc.category_id IN ({$idsStr})) ".($sortDirection === 'desc' ? 'DESC' : 'ASC'));
            } elseif ($sortBy === Category::SORT_POSITION) {
                $q->join('product_category', 'product_category.product_id', '=', 'products.id')
                    ->where('product_category.category_id', $category->id)
                    ->orderBy('product_category.position', $sortDirection === 'desc' ? 'desc' : 'asc')
                    ->select('products.*');
            } else {
                match ($sortBy) {
                    Category::SORT_PRICE => $q->orderBy('products.price', $sortDirection === 'desc' ? 'desc' : 'asc'),
                    Category::SORT_NEWEST => $q->orderByRaw('(products.created_at IS NULL) DESC')->orderByDesc('products.created_at')->orderByDesc('products.id'),
                    Category::SORT_NAME => $q->orderBy('products.name', $sortDirection === 'desc' ? 'desc' : 'asc'),
                    default => $q->orderBy('products.id'),
                };
            }

            $products = $q->with(['media', 'brand'])->paginate($perPage)->withQueryString();
        }

        $filterableAttributes = collect();
        $brandFilters = collect();
        if ($categoryIds !== null && in_array($displayMode, [Category::DISPLAY_PRODUCTS, Category::DISPLAY_PRODUCTS_AND_PAGE])) {
            $isAnchor = $category->getIsAnchor($store->id);
            $filterableIdsForSidebar = $isAnchor ? CategoryFilterService::resolveFilterableAttributeIds($category, $store->id, $selectedCategoryIds, $validBaseIds) : [];
            $priceMin = (float) ($priceMin ?? 0);
            $priceMax = (float) ($priceMax ?? 100);
            if ($priceMax <= $priceMin) {
                $priceMax = $priceMin + 100;
            }
            $brandFilters = CategoryFilterService::buildBrandFilters($category, $store->id, $categoryIds, $request, $filterableIdsForSidebar, $priceMin, $priceMax);
            $filterableAttributes = CategoryFilterService::buildFilterableAttributes(
                $category,
                $store->id,
                $categoryIds,
                $request,
                $filterableIdsForSidebar,
                $priceMin,
                $priceMax,
                $category->getFilterShowCounts($store->id)
            );
        }

        return response()->json([
            'category' => new CategoryResource($category),
            'products' => $products->isEmpty() ? ['data' => [], 'current_page' => 1, 'last_page' => 1, 'per_page' => $perPage, 'total' => 0]
                : [
                    'data' => ProductResource::collection($products->items()),
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
            'filterable_attributes' => $filterableAttributes->values(),
            'brand_filters' => $brandFilters->values(),
        ]);
    }
}
