<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\CategoryFilterService;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Catalog\App\Services\ProductSeoSummaryService;
use Modules\Catalog\App\Support\StorefrontCategoryEditor;
use Modules\Catalog\App\Support\StorefrontProductEditor;

class StorefrontCategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * Show category page by ID (used by URL rewrite dispatcher).
     */
    public function showById(Request $request, int $categoryId): View|Response
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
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
    public function show(Request $request, string $slug): View|Response
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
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

    protected function renderCategoryPage(Request $request, Category $category): View|Response
    {
        set_time_limit(120);

        $store = currentStore();

        if (! $category->isVisibleBySchedule($store->id)) {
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
        $children = $children->filter(fn ($c) => $c->isEnabledForStore($store->id))->values();

        // Load grandchildren for each child category (only enabled)
        foreach ($children as $child) {
            $grandchildren = Category::where('parent_id', $child->id)
                ->forStore($store->id)
                ->with('stores')
                ->get();
            $grandchildren = $grandchildren->filter(fn ($c) => $c->isEnabledForStore($store->id));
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

        // Filter i kartice: samo stablo trenutne URL kategorije (ona + direktna deca + unuci)
        $validBaseIds = [$category->id];
        foreach ($category->children as $child) {
            $validBaseIds[] = $child->id;
            if ($child->relationLoaded('children') && $child->children->isNotEmpty()) {
                foreach ($child->children as $gc) {
                    $validBaseIds[] = $gc->id;
                }
            }
        }
        $validBaseIds = array_values(array_unique($validBaseIds));

        $pivot = $category->storePivot($store->id);
        $displayMode = $pivot->display_mode ?? Category::DISPLAY_PRODUCTS_AND_PAGE;
        $validSorts = [Category::SORT_POSITION, Category::SORT_NAME, Category::SORT_PRICE, Category::SORT_NEWEST, Category::SORT_ON_SALE, Category::SORT_BESTSELLER];
        $defaultSort = in_array($pivot->sort_by ?? null, $validSorts, true) ? $pivot->sort_by : Category::SORT_NEWEST;
        $defaultPerPage = $category->getPerPage($store->id) ?? 12;

        $sortBy = $request->query('sort', $defaultSort);
        $sortDirection = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = (int) $request->query('per_page', $defaultPerPage);
        $perPage = $perPage > 0 && $perPage <= 48 ? $perPage : $defaultPerPage;

        $products = collect();
        $categoryIds = null;
        $selectedCategoryIds = $request->query('category_ids', []);
        $selectedCategoryIds = is_array($selectedCategoryIds) ? array_map('intval', array_filter($selectedCategoryIds)) : [];

        // When exactly one category from sidebar stabla je izabrana, koristi je za sadržaj stranice (H1, opise, FAQ…)
        $displayCategory = null;
        if (count($selectedCategoryIds) === 1) {
            $sel = (int) $selectedCategoryIds[0];
            if ($sel !== (int) $category->id && in_array($sel, $validBaseIds, true)) {
                $displayCategory = Category::query()
                    ->forStore($store->id)
                    ->with(['stores', 'parent'])
                    ->find($sel);
                if ($displayCategory && ! $displayCategory->isEnabledForStore($store->id)) {
                    $displayCategory = null;
                }
                if ($displayCategory) {
                    $displayChildren = Category::where('parent_id', $displayCategory->id)
                        ->forStore($store->id)
                        ->with('stores')
                        ->get();
                    $displayChildren = $displayChildren->filter(fn ($c) => $c->isEnabledForStore($store->id))->values();
                    $dispPositions = DB::table('category_store')
                        ->where('store_id', $store->id)
                        ->whereIn('category_id', $displayChildren->pluck('id'))
                        ->pluck('position', 'category_id');
                    $displayChildren = $displayChildren->sortBy(fn ($c) => $dispPositions[$c->id] ?? 999)->values();
                    foreach ($displayChildren as $dispChild) {
                        $dispGrandchildren = Category::where('parent_id', $dispChild->id)
                            ->forStore($store->id)
                            ->with('stores')
                            ->get();
                        $dispGrandchildren = $dispGrandchildren->filter(fn ($c) => $c->isEnabledForStore($store->id));
                        if ($dispGrandchildren->isNotEmpty()) {
                            $dispGrandPositions = DB::table('category_store')
                                ->where('store_id', $store->id)
                                ->whereIn('category_id', $dispGrandchildren->pluck('id'))
                                ->pluck('position', 'category_id');
                            $dispGrandchildren = $dispGrandchildren->sortBy(fn ($c) => $dispGrandPositions[$c->id] ?? 999)->values();
                            $dispChild->setRelation('children', $dispGrandchildren);
                        }
                    }
                    $displayCategory->setRelation('children', $displayChildren);
                }
            }
        }

        // When multiple direct children are selected, merge their children for the "subcategories above products" block.
        $subcategoryChildrenForContent = null;
        $childIds = $category->children->pluck('id')->all();
        if ($displayCategory !== null) {
            $subcategoryChildrenForContent = $displayCategory->children;
        } elseif (count($selectedCategoryIds) >= 2) {
            $selectedDirectChildren = array_values(array_intersect($selectedCategoryIds, $childIds));
            if (! empty($selectedDirectChildren)) {
                $merged = collect();
                $seenIds = [];
                foreach ($selectedDirectChildren as $cid) {
                    $cat = Category::query()->forStore($store->id)->with('stores')->find($cid);
                    if (! $cat || ! $cat->isEnabledForStore($store->id)) {
                        continue;
                    }
                    $subs = Category::where('parent_id', $cat->id)
                        ->forStore($store->id)
                        ->with('stores')
                        ->get();
                    $subs = $subs->filter(fn ($c) => $c->isEnabledForStore($store->id))->values();
                    $subPositions = DB::table('category_store')
                        ->where('store_id', $store->id)
                        ->whereIn('category_id', $subs->pluck('id'))
                        ->pluck('position', 'category_id');
                    $subs = $subs->sortBy(fn ($c) => $subPositions[$c->id] ?? 999)->values();
                    foreach ($subs as $sub) {
                        if (! in_array($sub->id, $seenIds, true)) {
                            $seenIds[] = $sub->id;
                            $merged->push($sub);
                        }
                    }
                }
                $subcategoryChildrenForContent = $merged;
            }
        }

        $categoryForContent = $displayCategory ?? $category;

        if (in_array($displayMode, [Category::DISPLAY_PRODUCTS, Category::DISPLAY_PRODUCTS_AND_PAGE])) {
            $isAnchor = $category->getIsAnchor($store->id);
            $categoryIds = $isAnchor ? $category->getDescendantIds() : [$category->id];

            // Filter by category_ids when provided (subcategory checkboxes); otherwise use full category tree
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

            // Union of filterable attribute IDs: when multiple categories selected, merge from each; otherwise current category
            $filterableIds = CategoryFilterService::resolveFilterableAttributeIds($category, $store->id, $selectedCategoryIds, $validBaseIds);
            $includeBrandInFilters = $category->getIncludeBrandInFilters($store->id);
            $filterShowCounts = $category->getFilterShowCounts($store->id);

            $q = Product::query()
                ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
                ->where('products.enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id));

            if ($includeBrandInFilters) {
                $q = CategoryFilterService::applyBrandFilterToQuery($q, $request);
            }
            $q = CategoryFilterService::applyAttributeFiltersToQuery($q, $request, $filterableIds);

            // Price range: get min/max from products in category (before applying price filter)
            $priceStats = (clone $q)->selectRaw('COALESCE(MIN(products.price), 0) as min_price, COALESCE(MAX(products.price), 100) as max_price')->first();
            $priceMin = (float) ($priceStats->min_price ?? 0);
            $priceMax = (float) ($priceStats->max_price ?? 100);
            if ($priceMax <= $priceMin) {
                $priceMax = $priceMin + 100;
            }

            $q = CategoryFilterService::applyPriceFilterToQuery($q, $request, $priceMin, $priceMax);

            // Global filter: minimum rating (from product_review_aggregates when Reviews module is present)
            $minRating = $request->query('min_rating');
            if ($minRating !== null && $minRating !== '' && (int) $minRating >= 1 && (int) $minRating <= 5 && Schema::hasTable('product_review_aggregates')) {
                $minRating = (int) $minRating;
                $storeId = $store->id;
                $q->whereExists(function ($sub) use ($minRating, $storeId) {
                    $sub->select(DB::raw(1))
                        ->from('product_review_aggregates')
                        ->whereColumn('product_review_aggregates.product_id', 'products.id')
                        ->where('product_review_aggregates.store_id', $storeId)
                        ->whereRaw('product_review_aggregates.avg_rating >= ?', [$minRating]);
                });
            }

            $priceMinReq = $request->query('price_min');
            $priceMaxReq = $request->query('price_max');

            $priceMinSelected = $priceMinReq !== null && $priceMinReq !== '' ? (float) $priceMinReq : $priceMin;
            $priceMaxSelected = $priceMaxReq !== null && $priceMaxReq !== '' ? (float) $priceMaxReq : $priceMax;

            // Apply sorting: featured products first, then selected sort
            $q->orderByRaw('(products.is_featured = 1) DESC');
            if ($sortBy === Category::SORT_POSITION && count($categoryIds) > 1) {
                $idsStr = implode(',', array_map('intval', $categoryIds));
                $q->orderByRaw("(SELECT MIN(pc.position) FROM product_category pc WHERE pc.product_id = products.id AND pc.category_id IN ({$idsStr})) ".($sortDirection === 'desc' ? 'DESC' : 'ASC'));
            } elseif ($sortBy === Category::SORT_POSITION) {
                // Jedan ID u opsegu (npr. samo izabrana podkategorija): sortiraj po poziciji u toj kategoriji, ne uvek po URL kategoriji
                $positionCategoryId = count($categoryIds) === 1
                    ? (int) array_values($categoryIds)[0]
                    : (int) $category->id;
                $q->join('product_category', 'product_category.product_id', '=', 'products.id')
                    ->where('product_category.category_id', $positionCategoryId)
                    ->orderBy('product_category.position', $sortDirection === 'desc' ? 'desc' : 'asc')
                    ->select('products.*');
            } else {
                match ($sortBy) {
                    Category::SORT_PRICE => $q->orderBy('products.price', $sortDirection === 'desc' ? 'desc' : 'asc'),
                    Category::SORT_NEWEST => $q->orderByRaw('(products.created_at IS NULL) DESC')->orderByDesc('products.created_at')->orderByDesc('products.id'),
                    Category::SORT_NAME => $q->orderBy('products.name', $sortDirection === 'desc' ? 'desc' : 'asc'),
                    Category::SORT_ON_SALE => $q->orderByRaw('(CASE WHEN products.special_price IS NOT NULL AND products.special_price < products.price THEN 0 ELSE 1 END) ASC')->orderByDesc('products.id'),
                    Category::SORT_BESTSELLER => $q->orderByRaw('(products.is_bestseller = 1) DESC')->orderByDesc('products.id'),
                    default => $q->orderBy('products.id'),
                };
            }

            // Paginate products (eager load media and brand for thumb badges)
            $products = $q->with(['media', 'brand'])->paginate($perPage > 0 ? $perPage : 12)->withQueryString();
        } else {
            $priceMin = 0;
            $priceMax = 100;
            $priceMinSelected = 0;
            $priceMaxSelected = 100;
        }

        if (! isset($priceMin)) {
            $priceMin = 0;
            $priceMax = 100;
            $priceMinSelected = 0;
            $priceMaxSelected = 100;
        }

        // Filter sidebar: filterable attributes + brand (only when display_mode shows products and we have categoryIds)
        $filterableAttributes = collect();
        $brandFilters = collect();
        $filterShowCounts = $category->getFilterShowCounts($store->id);
        $categoryIdsForFilters = $categoryIds ?? null;
        if (isset($categoryIdsForFilters) && in_array($displayMode, [Category::DISPLAY_PRODUCTS, Category::DISPLAY_PRODUCTS_AND_PAGE])) {
            $isAnchor = $category->getIsAnchor($store->id);
            $filterableIdsForSidebar = $isAnchor ? CategoryFilterService::resolveFilterableAttributeIds($category, $store->id, $selectedCategoryIds, $validBaseIds) : [];

            $brandFilters = CategoryFilterService::buildBrandFilters($category, $store->id, $categoryIdsForFilters, $request, $filterableIdsForSidebar, $priceMin ?? null, $priceMax ?? null);

            try {
                $filterableAttributes = CategoryFilterService::buildFilterableAttributes(
                    $category,
                    $store->id,
                    $categoryIdsForFilters,
                    $request,
                    $filterableIdsForSidebar,
                    $priceMin ?? null,
                    $priceMax ?? null,
                    $filterShowCounts
                );
            } catch (\Throwable $e) {
                $filterableAttributes = collect();
            }
        }

        $featuredProductIds = $categoryForContent->getFeaturedProductIds($store->id);
        $featuredProductsHeading = $categoryForContent->getFeaturedProductsHeading($store->id);
        $featuredProducts = collect();
        if (! empty($featuredProductIds)) {
            $featuredProducts = Product::query()
                ->whereIn('id', $featuredProductIds)
                ->where('enabled', true)
                ->with(['media', 'brand'])
                ->get()
                ->sortBy(fn ($p) => array_search($p->id, $featuredProductIds));
        }

        $heroImageUrl = null;
        $heroMediaId = $categoryForContent->getHeroMediaId($store->id);
        $heroImageUrlOverride = $categoryForContent->getHeroImageUrl($store->id);
        $heroLinkUrlRaw = $categoryForContent->getHeroLinkUrl($store->id);
        if ($heroMediaId) {
            $media = \Spatie\MediaLibrary\MediaCollections\Models\Media::find($heroMediaId);
            $url = $media?->getUrl();
            $heroImageUrl = $url ? (str_starts_with($url, 'http') ? $url : url($url)) : null;
        }
        if (! $heroImageUrl && ! empty($heroImageUrlOverride)) {
            $heroImageUrl = str_starts_with($heroImageUrlOverride, 'http') ? $heroImageUrlOverride : url($heroImageUrlOverride);
        }
        // Fallback: if user pasted image URL in Hero link URL by mistake, use it as image source
        $imageExtensions = ['.png', '.jpg', '.jpeg', '.gif', '.webp', '.svg'];
        if (! $heroImageUrl && ! empty($heroLinkUrlRaw)) {
            $path = parse_url($heroLinkUrlRaw, PHP_URL_PATH);
            foreach ($imageExtensions as $ext) {
                if ($path && str_ends_with(strtolower($path), $ext)) {
                    $heroImageUrl = str_starts_with($heroLinkUrlRaw, 'http') ? $heroLinkUrlRaw : url($heroLinkUrlRaw);
                    break;
                }
            }
        }

        $galleryMediaIds = $categoryForContent->getGalleryMediaIds($store->id);
        $galleryUrls = collect();
        if (! empty($galleryMediaIds)) {
            $galleryMedia = \Spatie\MediaLibrary\MediaCollections\Models\Media::whereIn('id', $galleryMediaIds)->get()->keyBy('id');
            $galleryUrls = collect($galleryMediaIds)->map(function ($id) use ($galleryMedia) {
                $url = $galleryMedia->get($id)?->getUrl();

                return $url ? (str_starts_with($url, 'http') ? $url : url($url)) : null;
            })->filter();
        }

        $viewMode = in_array($request->query('view'), ['list', 'grid'], true) ? $request->query('view') : 'grid';

        // AJAX zahtev (npr. iz category-ajax.js): vraćamo samo HTML fragment (toolbar + grid + paginacija).
        // Korisno za učitavanje proizvoda bez full page reload pri promeni filtera/sorta/strane.
        $productSeoSummaries = $this->buildProductSeoSummariesMap($products, $featuredProducts ?? null);

        $canEditProducts = StorefrontProductEditor::userCanEdit(auth()->user());

        if ($request->ajax()) {
            return response()->view('theme::partials.category-products-section', [
                'products' => $products,
                'displayMode' => $displayMode,
                'sortBy' => $sortBy,
                'viewMode' => $viewMode,
                'productColumns' => $category->getProductColumns($store->id),
                'store' => $store,
                'category' => $category,
                'productSeoSummaries' => $productSeoSummaries,
                'showProductSeoBadges' => $productSeoSummaries !== [],
                'canEditProducts' => $canEditProducts,
            ]);
        }

        $descAbove = $categoryForContent->getDescriptionAbove($store->id);
        $descBelow = $categoryForContent->getDescriptionBelow($store->id);

        $blockCounter = 0;
        $shortcodePattern = '/\{\{category:featured_products\}\}/';
        $shortcodesAboveBefore = preg_match_all($shortcodePattern, $descAbove ?? '');
        $shortcodesBelowBefore = preg_match_all($shortcodePattern, $descBelow ?? '');
        $renderFeaturedBlock = function () use (&$blockCounter, $featuredProducts, $featuredProductsHeading, $categoryForContent, $store, $productSeoSummaries, $canEditProducts) {
            $blockCounter++;

            return view('theme::partials.category-featured-products-block', [
                'featuredProducts' => $featuredProducts,
                'featuredProductsColumns' => $categoryForContent->getFeaturedProductsColumns($store->id),
                'featuredProductsHeading' => $featuredProductsHeading,
                'store' => $store,
                'contentCategory' => $categoryForContent,
                'blockId' => 'inline-'.$blockCounter,
                'productSeoSummaries' => $productSeoSummaries,
                'canEditProducts' => $canEditProducts,
            ])->render();
        };
        $totalShortcodesBefore = $shortcodesAboveBefore + $shortcodesBelowBefore;
        if ($totalShortcodesBefore > 0) {
            if ($shortcodesAboveBefore > 0) {
                $descAbove = preg_replace_callback($shortcodePattern, $renderFeaturedBlock, $descAbove ?? '', 1);
                $descAbove = preg_replace($shortcodePattern, '', $descAbove ?? '');
                $descBelow = preg_replace($shortcodePattern, '', $descBelow ?? '');
            } else {
                $descBelow = preg_replace_callback($shortcodePattern, $renderFeaturedBlock, $descBelow ?? '', 1);
                $descAbove = preg_replace($shortcodePattern, '', $descAbove ?? '');
                $descBelow = preg_replace($shortcodePattern, '', $descBelow ?? '');
            }
        } else {
            $descAbove = $descAbove ?? '';
            $descBelow = $descBelow ?? '';
        }

        $landingCtaUrlForBlock = $categoryForContent->getLandingCtaUrl($store->id);
        $landingCtaLabelForBlock = $categoryForContent->getLandingCtaLabel($store->id);
        $landingCtaPattern = '/\{\{category:landing_cta\}\}/';
        $ctaAboveCount = preg_match_all($landingCtaPattern, $descAbove ?? '');
        $ctaBelowCount = preg_match_all($landingCtaPattern, $descBelow ?? '');
        $ctaBlockCounter = 0;
        $renderLandingCtaBlock = function () use (&$ctaBlockCounter, $landingCtaUrlForBlock, $landingCtaLabelForBlock) {
            $ctaBlockCounter++;

            return view('theme::partials.category-landing-cta-block', [
                'landingCtaUrl' => $landingCtaUrlForBlock,
                'landingCtaLabel' => $landingCtaLabelForBlock,
                'blockId' => 'inline-cta-'.$ctaBlockCounter,
            ])->render();
        };
        $totalCtaShortcodes = $ctaAboveCount + $ctaBelowCount;
        if ($totalCtaShortcodes > 0) {
            if ($ctaAboveCount > 0) {
                $descAbove = preg_replace_callback($landingCtaPattern, $renderLandingCtaBlock, $descAbove ?? '', 1);
                $descAbove = preg_replace($landingCtaPattern, '', $descAbove ?? '');
                $descBelow = preg_replace($landingCtaPattern, '', $descBelow ?? '');
            } else {
                $descBelow = preg_replace_callback($landingCtaPattern, $renderLandingCtaBlock, $descBelow ?? '', 1);
                $descAbove = preg_replace($landingCtaPattern, '', $descAbove ?? '');
                $descBelow = preg_replace($landingCtaPattern, '', $descBelow ?? '');
            }
        }

        $isLanding = $category->getLayout($store->id) === 'landing';

        $subcategoriesAboveHeading = $category->getSubcategoriesAboveHeading($store->id);

        $categoryEditor = StorefrontCategoryEditor::forCategory($category, auth()->user());

        $response = response()->view('category', [
            'pageType' => 'category',
            'category' => $category,
            'displayCategory' => $displayCategory,
            'subcategoryChildrenForContent' => $subcategoryChildrenForContent,
            'products' => $products,
            'featuredProducts' => $featuredProducts,
            'featuredProductsHeading' => $featuredProductsHeading,
            'featuredProductsColumns' => $categoryForContent->getFeaturedProductsColumns($store->id),
            'displayMode' => $displayMode,
            'sortBy' => $sortBy,
            'sortDirection' => $sortDirection,
            'viewMode' => $viewMode,
            'layout' => $category->getLayout($store->id),
            'subcategoryDisplay' => $category->getSubcategoryDisplay($store->id),
            'subcategoryColumns' => $category->getSubcategoryColumns($store->id),
            'showSubcategoriesAboveProducts' => $category->getShowSubcategoriesAboveProducts($store->id),
            'subcategoriesAboveHeading' => $subcategoriesAboveHeading,
            'productColumns' => $category->getProductColumns($store->id),
            'categoryH1' => $categoryForContent->getH1Override($store->id) ?: $categoryForContent->name,
            'featuredSnippetParagraph' => $categoryForContent->getFeaturedSnippetParagraph($store->id),
            'descriptionAbove' => $descAbove,
            'descriptionBelow' => $descBelow,
            'heroImageUrl' => $heroImageUrl,
            'heroLinkUrl' => $categoryForContent->getHeroLinkUrl($store->id),
            'galleryUrls' => $galleryUrls,
            'filterableAttributes' => $filterableAttributes,
            'brandFilters' => $brandFilters,
            'filterShowCounts' => $filterShowCounts ?? true,
            'showFilterSidebar' => $category->getShowFilterSidebar($store->id),
            'priceMin' => $priceMin ?? 0,
            'priceMax' => $priceMax ?? 100,
            'priceMinSelected' => $priceMinSelected ?? $priceMin ?? 0,
            'priceMaxSelected' => $priceMaxSelected ?? $priceMax ?? 100,
            'productSeoSummaries' => $productSeoSummaries,
            'showProductSeoBadges' => $productSeoSummaries !== [],
            'categoryEditor' => $categoryEditor,
            'canEditCategory' => $categoryEditor !== null,
            'canEditProducts' => $canEditProducts,
        ]);
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');

        return $response;
    }

    /**
     * @param  \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, Product>|iterable<int, Product>|null  $products
     * @param  iterable<int, Product>|null  $featuredProducts
     * @return array<int, array<string, mixed>>
     */
    private function buildProductSeoSummariesMap(mixed $products, mixed $featuredProducts = null): array
    {
        if (! StorefrontCategoryEditor::userCanEdit(auth()->user())) {
            return [];
        }

        $map = [];
        $service = app(ProductSeoSummaryService::class);

        foreach ($this->productsForSeoSummary($products) as $product) {
            $summary = $service->summarize($product);
            $product->seo_card_summary = $summary;
            $map[(int) $product->id] = $summary;
        }

        foreach ($this->productsForSeoSummary($featuredProducts) as $product) {
            if (isset($map[(int) $product->id])) {
                continue;
            }
            $summary = $service->summarize($product);
            $product->seo_card_summary = $summary;
            $map[(int) $product->id] = $summary;
        }

        return $map;
    }

    /**
     * @return list<Product>
     */
    private function productsForSeoSummary(mixed $products): array
    {
        if ($products === null) {
            return [];
        }

        if ($products instanceof \Illuminate\Pagination\AbstractPaginator) {
            return $products->getCollection()->all();
        }

        if ($products instanceof \Illuminate\Support\Collection) {
            return $products->all();
        }

        if (is_array($products)) {
            return array_values(array_filter($products, fn ($p) => $p instanceof Product));
        }

        return [];
    }
}
