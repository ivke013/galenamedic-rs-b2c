<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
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
        
        // Get sort from query parameter or use default
        $sortBy = $request->query('sort', $pivot->sort_by ?? Category::SORT_POSITION);
        $perPage = (int) $request->query('per_page', 12);

        $products = collect();
        if (in_array($displayMode, [Category::DISPLAY_PRODUCTS, Category::DISPLAY_PRODUCTS_AND_PAGE])) {
            $q = $category->products()->where('products.enabled', true);
            
            // Apply sorting
            $sortDirection = $request->query('dir', 'asc');
            match ($sortBy) {
                Category::SORT_PRICE => $q->orderBy('products.price', $sortDirection === 'desc' ? 'desc' : 'asc'),
                Category::SORT_NEWEST => $q->orderByDesc('products.created_at'),
                Category::SORT_NAME => $q->orderBy('products.name', $sortDirection === 'desc' ? 'desc' : 'asc'),
                default => $q->orderBy('product_category.position'),
            };
            
            // Paginate products
            $products = $q->paginate($perPage > 0 ? $perPage : 12)->withQueryString();
        }

        $featuredProductIds = $category->getFeaturedProductIds($store->id);
        $featuredProducts = collect();
        if (!empty($featuredProductIds)) {
            $featuredProducts = Product::query()
                ->whereIn('id', $featuredProductIds)
                ->where('enabled', true)
                ->get()
                ->sortBy(fn ($p) => array_search($p->id, $featuredProductIds));
        }

        $heroMediaId = $category->getHeroMediaId($store->id);
        $heroImageUrl = null;
        if ($heroMediaId) {
            $media = \Spatie\MediaLibrary\MediaCollections\Models\Media::find($heroMediaId);
            $heroImageUrl = $media?->getUrl();
        }

        $galleryMediaIds = $category->getGalleryMediaIds($store->id);
        $galleryUrls = collect();
        if (!empty($galleryMediaIds)) {
            $galleryMedia = \Spatie\MediaLibrary\MediaCollections\Models\Media::whereIn('id', $galleryMediaIds)->get()->keyBy('id');
            $galleryUrls = collect($galleryMediaIds)->map(fn ($id) => $galleryMedia->get($id)?->getUrl())->filter();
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
            'heroImageUrl' => $heroImageUrl,
            'heroLinkUrl' => $category->getHeroLinkUrl($store->id),
            'galleryUrls' => $galleryUrls,
        ]);
    }
}

