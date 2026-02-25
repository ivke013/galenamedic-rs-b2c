<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\CategoryService;

class StorefrontCategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * Show category page by ID (used by URL rewrite dispatcher).
     */
    public function showById(Request $request, int $categoryId): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $category = Category::query()
            ->forStore($store->id)
            ->with(['stores', 'parent'])
            ->findOrFail($categoryId);

        return $this->renderCategoryPage($request, $category);
    }

    /**
     * Show category page by slug (legacy, used when URL rewrite not found).
     */
    public function show(Request $request, string $slug): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $slug = $this->categoryService->normalizeSlug($slug);
        $category = Category::query()
            ->forStore($store->id)
            ->with(['stores', 'parent'])
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id)->where('category_store.slug', $slug))
            ->firstOrFail();

        return $this->renderCategoryPage($request, $category);
    }

    protected function renderCategoryPage(Request $request, Category $category): View
    {
        $store = currentStore();

        if (!$category->isVisibleBySchedule($store->id)) {
            abort(404);
        }
        
        // Load children with proper sorting by position
        $children = Category::where('parent_id', $category->id)
            ->forStore($store->id)
            ->with('stores')
            ->get();
        
        // Sort by position from category_store pivot
        $positions = DB::table('category_store')
            ->where('store_id', $store->id)
            ->whereIn('category_id', $children->pluck('id'))
            ->pluck('position', 'category_id');
        
        $children = $children->sortBy(fn ($c) => $positions[$c->id] ?? 999)->values();
        
        // Load grandchildren for each child category
        foreach ($children as $child) {
            $grandchildren = Category::where('parent_id', $child->id)
                ->forStore($store->id)
                ->with('stores')
                ->get();
            
            if ($grandchildren->isNotEmpty()) {
                $grandPositions = DB::table('category_store')
                    ->where('store_id', $store->id)
                    ->whereIn('category_id', $grandchildren->pluck('id'))
                    ->pluck('position', 'category_id');
                
                $grandchildren = $grandchildren->sortBy(fn ($c) => $grandPositions[$c->id] ?? 999)->values();
                $child->setRelation('children', $grandchildren);
            }
        }
        
        $category->setRelation('children', $children);

        $pivot = $category->storePivot($store->id);
        $displayMode = $pivot->display_mode ?? Category::DISPLAY_PRODUCTS_AND_PAGE;
        
        // Get sort from query parameter or use default (newest first)
        $sortBy = $request->query('sort', Category::SORT_NEWEST);
        $perPage = (int) $request->query('per_page', 12);

        $products = collect();
        if (in_array($displayMode, [Category::DISPLAY_PRODUCTS, Category::DISPLAY_PRODUCTS_AND_PAGE])) {
            $isAnchor = $category->getIsAnchor($store->id);
            $categoryIds = $isAnchor ? $category->getDescendantIds() : [$category->id];

            $q = Product::query()
                ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
                ->where('products.enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id));

            // Apply attribute filters (query: filter_1=val1&filter_1=val2&filter_2=val3) - only when is_anchor
            $filterableIds = [];
            if ($category->getIsAnchor($store->id)) {
                $filterableIds = $category->getFilterableAttributeIds($store->id) ?: Attribute::where('is_filterable', true)->pluck('id')->all();
            }
            if (!empty($filterableIds)) {
                foreach ($filterableIds as $attrId) {
                    $vals = $request->query('filter_' . $attrId, []);
                    if (!is_array($vals)) {
                        $vals = $vals ? [$vals] : [];
                    }
                    $vals = array_filter(array_map('trim', $vals));
                    if (!empty($vals)) {
                        $q->whereExists(function ($sub) use ($attrId, $vals) {
                            $sub->select(DB::raw(1))
                                ->from('product_attribute')
                                ->whereColumn('product_attribute.product_id', 'products.id')
                                ->where('product_attribute.attribute_id', $attrId)
                                ->whereIn('product_attribute.value', $vals);
                        });
                    }
                }
            }

            // Apply sorting
            $sortDirection = $request->query('dir', 'asc');
            if ($sortBy === Category::SORT_POSITION && count($categoryIds) > 1) {
                $idsStr = implode(',', array_map('intval', $categoryIds));
                $q->orderByRaw("(SELECT MIN(pc.position) FROM product_category pc WHERE pc.product_id = products.id AND pc.category_id IN ({$idsStr})) " . ($sortDirection === 'desc' ? 'DESC' : 'ASC'));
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

            // Paginate products (eager load media and brand for thumb badges)
            $products = $q->with(['media', 'brand'])->paginate($perPage > 0 ? $perPage : 12)->withQueryString();
        }

        // Load filterable attributes with distinct values for products in category (only when is_anchor)
        $filterableAttributes = collect();
        $isAnchor = $category->getIsAnchor($store->id);
        $filterableIds = $isAnchor ? ($category->getFilterableAttributeIds($store->id) ?: Attribute::where('is_filterable', true)->pluck('id')->all()) : [];
        if (!empty($filterableIds)) {
            $anchorIds = $isAnchor ? $category->getDescendantIds() : [$category->id];
            $productIdsInCategory = Product::query()
                ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $anchorIds))
                ->where('products.enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
                ->pluck('products.id');
            $filterableAttributes = Attribute::whereIn('id', $filterableIds)
                ->orderBy('name')
                ->get()
                ->map(function ($attr) use ($productIdsInCategory) {
                    $values = DB::table('product_attribute')
                        ->where('attribute_id', $attr->id)
                        ->whereIn('product_id', $productIdsInCategory)
                        ->distinct()
                        ->pluck('value')
                        ->filter()
                        ->sort()
                        ->values()
                        ->all();
                    return [
                        'id' => $attr->id,
                        'name' => $attr->getName(),
                        'code' => $attr->code ?? null,
                        'values' => $values,
                    ];
                })
                ->filter(fn ($a) => !empty($a['values']));
        }

        $featuredProductIds = $category->getFeaturedProductIds($store->id);
        $featuredProducts = collect();
        if (!empty($featuredProductIds)) {
            $featuredProducts = Product::query()
                ->whereIn('id', $featuredProductIds)
                ->where('enabled', true)
                ->with(['media', 'brand'])
                ->get()
                ->sortBy(fn ($p) => array_search($p->id, $featuredProductIds));
        }

        $heroImageUrl = null;
        $heroMediaId = $category->getHeroMediaId($store->id);
        $heroImageUrlOverride = $category->getHeroImageUrl($store->id);
        $heroLinkUrlRaw = $category->getHeroLinkUrl($store->id);
        if ($heroMediaId) {
            $media = \Spatie\MediaLibrary\MediaCollections\Models\Media::find($heroMediaId);
            $url = $media?->getUrl();
            $heroImageUrl = $url ? (str_starts_with($url, 'http') ? $url : url($url)) : null;
        }
        if (!$heroImageUrl && !empty($heroImageUrlOverride)) {
            $heroImageUrl = str_starts_with($heroImageUrlOverride, 'http') ? $heroImageUrlOverride : url($heroImageUrlOverride);
        }
        // Fallback: if user pasted image URL in Hero link URL by mistake, use it as image source
        $imageExtensions = ['.png', '.jpg', '.jpeg', '.gif', '.webp', '.svg'];
        if (!$heroImageUrl && !empty($heroLinkUrlRaw)) {
            $path = parse_url($heroLinkUrlRaw, PHP_URL_PATH);
            foreach ($imageExtensions as $ext) {
                if ($path && str_ends_with(strtolower($path), $ext)) {
                    $heroImageUrl = str_starts_with($heroLinkUrlRaw, 'http') ? $heroLinkUrlRaw : url($heroLinkUrlRaw);
                    break;
                }
            }
        }

        $galleryMediaIds = $category->getGalleryMediaIds($store->id);
        $galleryUrls = collect();
        if (!empty($galleryMediaIds)) {
            $galleryMedia = \Spatie\MediaLibrary\MediaCollections\Models\Media::whereIn('id', $galleryMediaIds)->get()->keyBy('id');
            $galleryUrls = collect($galleryMediaIds)->map(function ($id) use ($galleryMedia) {
                $url = $galleryMedia->get($id)?->getUrl();
                return $url ? (str_starts_with($url, 'http') ? $url : url($url)) : null;
            })->filter();
        }

        return view('category', [
            'category' => $category,
            'products' => $products,
            'featuredProducts' => $featuredProducts,
            'displayMode' => $displayMode,
            'sortBy' => $sortBy,
            'layout' => $category->getLayout($store->id),
            'subcategoryDisplay' => $category->getSubcategoryDisplay($store->id),
            'subcategoryColumns' => $category->getSubcategoryColumns($store->id),
            'productColumns' => $category->getProductColumns($store->id),
            'heroImageUrl' => $heroImageUrl,
            'heroLinkUrl' => $category->getHeroLinkUrl($store->id),
            'galleryUrls' => $galleryUrls,
            'filterableAttributes' => $filterableAttributes,
        ]);
    }
}

