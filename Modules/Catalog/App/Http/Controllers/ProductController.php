<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Activity\LogNames;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Catalog\App\Actions\RevertProductAction;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\IgnoredDuplicateGroup;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Catalog\App\Models\ProductVideo;
use Modules\Catalog\App\Models\Supplier;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\ProductContentBlockService;
use Modules\Catalog\App\Services\ProductDescriptionAiService;
use Modules\Catalog\App\Services\ProductImageSeoAiService;
use Modules\Catalog\App\Services\ProductImageSeoService;
use Modules\Catalog\App\Services\ProductImageService;
use Modules\Catalog\App\Services\ProductService;
use Modules\Catalog\App\Support\StorefrontProductEditor;
use Modules\Core\App\Entities\Country;
use Modules\Core\App\Entities\UnitOfMeasure;
use Modules\Media\App\Services\MediaService;
use Modules\Store\App\Models\Store;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ProductController - CRUD operations za proizvode
 */
class ProductController extends Controller
{
    /**
     * ProductService instance
     */
    protected ProductService $productService;

    protected MediaService $mediaService;

    protected ProductImageService $productImageService;

    /**
     * ProductController constructor
     */
    public function __construct(
        ProductService $productService,
        MediaService $mediaService,
        ProductImageService $productImageService,
    ) {
        $this->productService = $productService;
        $this->mediaService = $mediaService;
        $this->productImageService = $productImageService;
    }

    /**
     * Build products query with filters
     */
    protected function buildProductsQuery(Request $request)
    {
        $query = Product::query()->with(['brand', 'categories', 'stores', 'supplier']);

        // Magento-style: show only parent products (hide variant children)
        $query->whereNull('parent_id');

        // ID range filter
        $idFrom = $request->input('id_from', '');
        if ($idFrom !== '') {
            $query->where('id', '>=', (int) $idFrom);
        }
        $idTo = $request->input('id_to', '');
        if ($idTo !== '') {
            $query->where('id', '<=', (int) $idTo);
        }

        // Search filter
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('sku', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
        }

        // Enabled filter
        $enabled = $request->input('enabled', '');
        if ($enabled === '1' || $enabled === 'true') {
            $query->where('enabled', true);
        } elseif ($enabled === '0' || $enabled === 'false') {
            $query->where('enabled', false);
        }

        // Brand filter
        $brandId = $request->input('brand_id', '');
        if ($brandId !== '') {
            $query->where('brand_id', (int) $brandId);
        }

        // Category filter
        $categoryId = $request->input('category_id', '');
        if ($categoryId !== '') {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', (int) $categoryId));
        }

        // Store filter
        $storeId = $request->input('store_id', '');
        if ($storeId !== '') {
            $query->whereHas('stores', fn ($q) => $q->where('stores.id', (int) $storeId));
        }

        // Price range filter
        $priceFrom = $request->input('price_from', '');
        if ($priceFrom !== '') {
            $query->where('price', '>=', (float) str_replace(',', '.', $priceFrom));
        }
        $priceTo = $request->input('price_to', '');
        if ($priceTo !== '') {
            $query->where('price', '<=', (float) str_replace(',', '.', $priceTo));
        }

        // SKU filter
        $sku = trim((string) $request->input('sku', ''));
        if ($sku !== '') {
            $query->where('sku', 'like', '%'.$sku.'%');
        }

        // Type filter
        $type = $request->input('type', '');
        if (in_array($type, ['simple', 'configurable', 'grouped', 'virtual', 'bundle', 'downloadable'], true)) {
            $query->where('type', $type);
        }

        // Source filter
        $sourceFilter = trim((string) $request->input('source', ''));
        if (in_array($sourceFilter, ['manual', 'scraping', 'csv', 'api'], true)) {
            $query->where('source', $sourceFilter);
        }

        // Supplier filter
        $supplierId = $request->input('supplier_id', '');
        if ($supplierId !== '') {
            $query->where('supplier_id', (int) $supplierId);
        }

        // Visibility filter (form uses 'both' for catalog_search)
        $visibility = $request->input('visibility', '');
        $visibilityMap = ['catalog' => 'catalog', 'search' => 'search', 'both' => 'catalog_search', 'not_visible' => 'not_visible'];
        if ($visibility !== '' && isset($visibilityMap[$visibility])) {
            $query->where('visibility', $visibilityMap[$visibility]);
        } elseif (in_array($visibility, ['catalog_search', 'search', 'catalog', 'not_visible'], true)) {
            $query->where('visibility', $visibility);
        }

        // Availability filter
        $availability = $request->input('availability', '');
        if (in_array($availability, [Product::AVAILABILITY_AVAILABLE, Product::AVAILABILITY_ON_REQUEST, Product::AVAILABILITY_UNAVAILABLE], true)) {
            $query->where('availability', $availability);
        }

        // SEO status filter (meta length and presence; duplicate_* require computed status)
        $seoStatus = $request->input('seo_status', '');
        if ($seoStatus === 'missing_title') {
            $query->where(function ($q) {
                $q->whereNull('meta_title')->orWhereRaw("TRIM(COALESCE(meta_title, '')) = ''");
            });
        } elseif ($seoStatus === 'missing_description') {
            $query->where(function ($q) {
                $q->whereNull('meta_description')->orWhereRaw("TRIM(COALESCE(meta_description, '')) = ''");
            });
        } elseif ($seoStatus === 'title_too_short') {
            $query->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_title, ""))) > 0')
                ->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_title, ""))) < ?', [self::SEO_TITLE_MIN]);
        } elseif ($seoStatus === 'title_too_long') {
            $query->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_title, ""))) > ?', [self::SEO_TITLE_MAX]);
        } elseif ($seoStatus === 'description_too_short') {
            $query->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_description, ""))) > 0')
                ->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_description, ""))) < ?', [self::SEO_DESCRIPTION_MIN]);
        } elseif ($seoStatus === 'description_too_long') {
            $query->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_description, ""))) > ?', [self::SEO_DESCRIPTION_MAX]);
        } elseif ($seoStatus === 'ok') {
            $query->whereNotNull('meta_title')->whereRaw("TRIM(COALESCE(meta_title, '')) != ''")
                ->whereNotNull('meta_description')->whereRaw("TRIM(COALESCE(meta_description, '')) != ''")
                ->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_title, ""))) >= ?', [self::SEO_TITLE_MIN])
                ->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_title, ""))) <= ?', [self::SEO_TITLE_MAX])
                ->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_description, ""))) >= ?', [self::SEO_DESCRIPTION_MIN])
                ->whereRaw('CHAR_LENGTH(TRIM(COALESCE(meta_description, ""))) <= ?', [self::SEO_DESCRIPTION_MAX]);
        }

        // Sort
        $sortBy = $request->input('sort_by', 'id');
        $sortDir = $request->input('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        return $query;
    }

    /** SEO length limits (characters) for grid health. */
    private const SEO_TITLE_MIN = 25;

    private const SEO_TITLE_MAX = 60;

    private const SEO_DESCRIPTION_MIN = 70;

    private const SEO_DESCRIPTION_MAX = 160;

    /**
     * Compute SEO status and issues for a collection of products (batch, no N+1).
     * SEO status: missing_title|missing_description|title_too_short|title_too_long|description_too_short|description_too_long|duplicate_title|duplicate_description|duplicate_slug|missing_slug|ok.
     * Issues: no_image|price_zero|no_category|no_brand|no_description|no_short_description|no_store.
     */
    protected function appendSeoStatusAndIssues($products): void
    {
        $ids = $products->pluck('id')->toArray();
        if (empty($ids)) {
            return;
        }

        $rewrites = UrlRewrite::where('entity_type', UrlRewrite::ENTITY_PRODUCT)
            ->whereIn('entity_id', $ids)
            ->where('redirect_type', UrlRewrite::REDIRECT_NONE)
            ->get(['entity_id', 'store_id', 'request_path']);

        $productPaths = $rewrites->groupBy('entity_id')->map(fn ($rows) => $rows->keyBy(fn ($r) => $r->store_id.'#'.$r->request_path));
        $duplicatePaths = $rewrites->groupBy(fn ($r) => $r->store_id.'#'.$r->request_path)
            ->filter(fn ($rows) => $rows->pluck('entity_id')->unique()->count() > 1)
            ->keys()->flip()->toArray();

        $duplicateTitles = $products->map(fn ($p) => trim((string) ($p->meta_title ?? '')))
            ->filter(fn ($t) => $t !== '')
            ->countBy()
            ->filter(fn ($c) => $c > 1)
            ->keys()->flip()->toArray();
        $duplicateDescriptions = $products->map(fn ($p) => trim((string) ($p->meta_description ?? '')))
            ->filter(fn ($d) => $d !== '')
            ->countBy()
            ->filter(fn ($c) => $c > 1)
            ->keys()->flip()->toArray();

        foreach ($products as $product) {
            $metaTitle = trim((string) ($product->meta_title ?? ''));
            $metaDesc = trim((string) ($product->meta_description ?? ''));
            $paths = $productPaths->get($product->id, collect());
            $hasSlug = $paths->isNotEmpty() && $paths->first()->request_path !== '';
            $isDuplicateSlug = $paths->contains(fn ($_, $key) => isset($duplicatePaths[$key]));

            $titleLen = mb_strlen($metaTitle);
            $descLen = mb_strlen($metaDesc);

            if ($metaTitle === '') {
                $product->seo_status = 'missing_title';
            } elseif ($metaDesc === '') {
                $product->seo_status = 'missing_description';
            } elseif ($titleLen > 0 && $titleLen < self::SEO_TITLE_MIN) {
                $product->seo_status = 'title_too_short';
            } elseif ($titleLen > self::SEO_TITLE_MAX) {
                $product->seo_status = 'title_too_long';
            } elseif ($descLen > 0 && $descLen < self::SEO_DESCRIPTION_MIN) {
                $product->seo_status = 'description_too_short';
            } elseif ($descLen > self::SEO_DESCRIPTION_MAX) {
                $product->seo_status = 'description_too_long';
            } elseif (isset($duplicateTitles[$metaTitle])) {
                $product->seo_status = 'duplicate_title';
            } elseif (isset($duplicateDescriptions[$metaDesc])) {
                $product->seo_status = 'duplicate_description';
            } elseif ($isDuplicateSlug) {
                $product->seo_status = 'duplicate_slug';
            } elseif (! $hasSlug) {
                $product->seo_status = 'missing_slug';
            } else {
                $product->seo_status = 'ok';
            }

            $issues = [];
            $primaryImage = $product->getMedia('images')->where('custom_properties.is_primary', true)->first()
                ?? $product->getMedia('images')->first();
            if (! $primaryImage) {
                $issues[] = 'no_image';
            }
            if (isset($product->price) && (float) $product->price <= 0) {
                $issues[] = 'price_zero';
            }
            if ($product->categories->isEmpty()) {
                $issues[] = 'no_category';
            }
            if (! $product->brand_id) {
                $issues[] = 'no_brand';
            }
            if (trim((string) ($product->description ?? '')) === '') {
                $issues[] = 'no_description';
            }
            if (trim((string) ($product->short_description ?? '')) === '') {
                $issues[] = 'no_short_description';
            }
            if ($product->stores->isEmpty()) {
                $issues[] = 'no_store';
            }
            $product->issues = $issues;
        }
    }

    /**
     * Display a listing of products
     *
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 30, 50, 100, 200], true) ? $perPage : 20;

        $products = $this->buildProductsQuery($request)
            ->paginate($perPage)
            ->withQueryString();

        $this->appendSeoStatusAndIssues($products);

        $brands = Brand::query()
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn((new Brand)->getTable(), 'status'),
                fn ($q) => $q->where(fn ($q2) => $q2->where('status', 'active')->orWhereNull('status')),
                fn ($q) => $q
            )
            ->orderBy('name')
            ->get();
        $categories = Category::orderBy('name')->get();

        $stores = Store::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        // Define all available columns for the products grid (order: checkbox, thumbnail, name, type, sku, brand, categories, availability, price, seo_status, visibility, enabled, source, websites, action)
        $availableColumns = [
            ['key' => 'thumbnail', 'label' => 'Thumbnail', 'visible' => true],
            ['key' => 'name', 'label' => 'Name', 'visible' => true],
            ['key' => 'type', 'label' => 'Type', 'visible' => true],
            ['key' => 'sku', 'label' => 'SKU', 'visible' => true],
            ['key' => 'brand', 'label' => 'Brand', 'visible' => true],
            ['key' => 'supplier', 'label' => 'Supplier', 'visible' => true],
            ['key' => 'categories', 'label' => 'Categories', 'visible' => true],
            ['key' => 'availability', 'label' => 'Availability', 'visible' => true],
            ['key' => 'price', 'label' => 'Price', 'visible' => true],
            ['key' => 'seo_status', 'label' => 'SEO Status', 'visible' => true],
            ['key' => 'issues', 'label' => 'Issues', 'visible' => true],
            ['key' => 'visibility', 'label' => 'Visibility', 'visible' => true],
            ['key' => 'status', 'label' => 'Enabled', 'visible' => true],
            ['key' => 'source', 'label' => 'Source', 'visible' => true],
            ['key' => 'websites', 'label' => 'Websites', 'visible' => true],
            ['key' => 'action', 'label' => 'Action', 'visible' => true],
            ['key' => 'id', 'label' => 'ID', 'visible' => false],
            ['key' => 'quantity', 'label' => 'Quantity', 'visible' => false],
            ['key' => 'short_description', 'label' => 'Short Description', 'visible' => false],
            ['key' => 'special_price', 'label' => 'Special Price', 'visible' => false],
            ['key' => 'special_price_from_date', 'label' => 'Special Price From Date', 'visible' => false],
            ['key' => 'special_price_to_date', 'label' => 'Special Price To Date', 'visible' => false],
            ['key' => 'cost', 'label' => 'Cost', 'visible' => false],
            ['key' => 'weight', 'label' => 'Weight', 'visible' => false],
            ['key' => 'manufacturer', 'label' => 'Manufacturer', 'visible' => false],
            ['key' => 'meta_title', 'label' => 'Meta Title', 'visible' => false],
            ['key' => 'meta_keywords', 'label' => 'Meta Keywords', 'visible' => false],
            ['key' => 'meta_description', 'label' => 'Meta Description', 'visible' => false],
            ['key' => 'new_from_date', 'label' => 'Set Product as New from Date', 'visible' => false],
            ['key' => 'new_to_date', 'label' => 'Set Product as New to Date', 'visible' => false],
            ['key' => 'new_theme', 'label' => 'New Theme', 'visible' => false],
            ['key' => 'active_from', 'label' => 'Active From', 'visible' => false],
            ['key' => 'active_to', 'label' => 'Active To', 'visible' => false],
            ['key' => 'layout', 'label' => 'Layout', 'visible' => false],
            ['key' => 'country_of_manufacture', 'label' => 'Country of Manufacture', 'visible' => false],
            ['key' => 'new_layout', 'label' => 'New Layout', 'visible' => false],
            ['key' => 'url_key', 'label' => 'URL Key', 'visible' => false],
            ['key' => 'minimum_advertised_price', 'label' => 'Minimum Advertised Price', 'visible' => false],
            ['key' => 'tax_class', 'label' => 'Tax Class', 'visible' => false],
            ['key' => 'color', 'label' => 'Color', 'visible' => false],
        ];

        // Get visible columns count
        $visibleCount = collect($availableColumns)->where('visible', true)->count();
        $totalCount = count($availableColumns);

        $viewData = [
            'products' => $products,
            'brands' => $brands,
            'categories' => $categories,
            'stores' => $stores,
            'suppliers' => $suppliers,
            'availableColumns' => $availableColumns,
            'visibleColumnsCount' => $visibleCount,
            'totalColumnsCount' => $totalCount,
            'filters' => [
                'id_from' => $request->input('id_from', ''),
                'id_to' => $request->input('id_to', ''),
                'search' => $request->input('search', ''),
                'enabled' => $request->input('enabled', ''),
                'brand_id' => $request->input('brand_id', ''),
                'category_id' => $request->input('category_id', ''),
                'store_id' => $request->input('store_id', ''),
                'price_from' => $request->input('price_from', ''),
                'price_to' => $request->input('price_to', ''),
                'sku' => $request->input('sku', ''),
                'type' => $request->input('type', ''),
                'source' => $request->input('source', ''),
                'supplier_id' => $request->input('supplier_id', ''),
                'visibility' => $request->input('visibility', ''),
                'availability' => $request->input('availability', ''),
                'seo_status' => $request->input('seo_status', ''),
                'sort_by' => $request->input('sort_by', 'id'),
                'sort_dir' => $request->input('sort_dir', 'desc'),
                'per_page' => $perPage,
            ],
        ];

        if ($request->header('X-Requested-With') === 'XMLHttpRequest' || $request->expectsJson()) {
            $html = view('catalog::products.partials.product-grid-content', array_merge($viewData, ['products' => $products]))->render();

            return response()->json([
                'html' => $html,
                'total' => $products->total(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
            ]);
        }

        return view('catalog::products.index', $viewData);
    }

    private const DUPLICATES_MIN_NAME_LENGTH = 5;

    private const DUPLICATES_FUZZY_SIMILARITY_THRESHOLD = 85;

    private const DUPLICATES_CACHE_TTL_SECONDS = 300;

    private const DUPLICATES_MAX_ITERATIONS = 500000;

    /**
     * Find duplicate product candidates with fuzzy/substring matching.
     * - Min name length, only different suppliers, ignored groups excluded.
     * - Cached for 5 min, optional cache bust.
     */
    public function duplicateCandidates(Request $request): JsonResponse
    {
        $cacheKey = 'duplicate_candidates_v1';
        if ($request->boolean('nocache')) {
            Cache::forget($cacheKey);
        }
        $groups = Cache::remember($cacheKey, self::DUPLICATES_CACHE_TTL_SECONDS, function () {
            return $this->computeDuplicateGroups();
        });

        $sort = (string) $request->query('sort', 'count_desc');
        $onlyDifferentSuppliers = $request->boolean('different_suppliers', false);

        $filtered = $groups;
        if ($onlyDifferentSuppliers) {
            $filtered = array_filter($groups, function (array $g) {
                $supplierIds = array_unique(array_column(array_map(function ($p) {
                    return ['supplier_id' => $p['supplier_id'] ?? null];
                }, $g['products']), 'supplier_id'));

                return count($supplierIds) >= 2 || (count($supplierIds) === 1 && reset($supplierIds) === null);
            });
        }

        $filtered = array_values($filtered);

        usort($filtered, function ($a, $b) use ($sort) {
            if ($sort === 'name') {
                return strcmp($a['normalized_name'], $b['normalized_name']);
            }

            return ($b['count'] ?? 0) <=> ($a['count'] ?? 0);
        });

        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(5, min(50, (int) $request->query('per_page', 20)));
        $total = count($filtered);
        $paginated = array_slice($filtered, ($page - 1) * $perPage, $perPage);

        return response()->json([
            'groups' => $paginated,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    private function computeDuplicateGroups(): array
    {
        try {
            return $this->computeDuplicateGroupsInternal();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('duplicateCandidates: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return [];
        }
    }

    private function computeDuplicateGroupsInternal(): array
    {
        $products = Product::query()
            ->whereNull('parent_id')
            ->with(['supplier', 'brand', 'categories'])
            ->get(['id', 'name', 'sku', 'supplier_id', 'source', 'price', 'supplier_price', 'supplier_product_url', 'brand_id', 'created_at', 'updated_at']);

        $ignoredHashes = IgnoredDuplicateGroup::pluck('normalized_name_hash')->flip()->all();

        $normById = [];
        $productById = [];
        foreach ($products as $product) {
            $key = $this->normalizeProductNameForDuplicateCheck((string) $product->name);
            if (mb_strlen($key) < self::DUPLICATES_MIN_NAME_LENGTH) {
                continue;
            }
            $normById[$product->id] = $key;
            $categories = $product->categories->pluck('name')->take(3)->implode(', ') ?: '-';
            $productById[$product->id] = [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'supplier_id' => $product->supplier_id,
                'price' => $product->price !== null ? (float) $product->price : null,
                'supplier_price' => $product->supplier_price !== null ? (float) $product->supplier_price : null,
                'supplier_name' => $product->supplier ? $product->supplier->name.($product->supplier->code ? ' ('.$product->supplier->code.')' : '') : '-',
                'source' => $product->source ?? '-',
                'supplier_product_url' => $product->supplier_product_url ? (string) $product->supplier_product_url : null,
                'edit_url' => route('catalog.products.edit', $product),
                'image_url' => $product->getImageUrl(),
                'brand_name' => $product->brand ? $product->brand->name : '-',
                'categories' => $categories,
                'created_at' => $product->created_at?->format('Y-m-d H:i'),
                'updated_at' => $product->updated_at?->format('Y-m-d H:i'),
            ];
        }

        $ids = array_keys($normById);
        $parent = [];
        $find = function (int $id) use (&$parent, &$find): int {
            if (! isset($parent[$id])) {
                $parent[$id] = $id;
            }
            if ($parent[$id] !== $id) {
                $parent[$id] = $find($parent[$id]);
            }

            return $parent[$id];
        };
        $union = function (int $a, int $b) use (&$parent, &$find): void {
            $pa = $find($a);
            $pb = $find($b);
            if ($pa !== $pb) {
                $parent[$pa] = $pb;
            }
        };

        $iterations = 0;
        $n = count($ids);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                if (++$iterations > self::DUPLICATES_MAX_ITERATIONS) {
                    break 2;
                }
                $id1 = $ids[$i];
                $id2 = $ids[$j];
                $n1 = $normById[$id1];
                $n2 = $normById[$id2];
                $supplier1 = $productById[$id1]['supplier_id'] ?? null;
                $supplier2 = $productById[$id2]['supplier_id'] ?? null;
                $sameSupplier = $supplier1 !== null && $supplier2 !== null && $supplier1 === $supplier2;

                $matched = false;
                if (str_contains($n2, $n1) || str_contains($n1, $n2)) {
                    $matched = true;
                } elseif (! $sameSupplier) {
                    similar_text($n1, $n2, $percent);
                    if ($percent >= self::DUPLICATES_FUZZY_SIMILARITY_THRESHOLD) {
                        $matched = true;
                    }
                }
                if ($matched) {
                    $union($id1, $id2);
                }
            }
        }

        $components = [];
        foreach ($ids as $id) {
            $root = $find($id);
            $components[$root][] = $id;
        }

        $groups = [];
        foreach ($components as $root => $memberIds) {
            if (count($memberIds) < 2) {
                continue;
            }
            $uniqueSuppliers = array_unique(array_map(fn ($id) => $productById[$id]['supplier_id'] ?? null, $memberIds));
            $uniqueSuppliers = array_filter($uniqueSuppliers, fn ($v) => $v !== null);
            if (count($uniqueSuppliers) < 2) {
                continue;
            }
            $items = [];
            $shortestNorm = null;
            $maxSimilarity = 0;
            foreach ($memberIds as $id) {
                $items[] = $productById[$id];
                $norm = $normById[$id];
                if ($shortestNorm === null || mb_strlen($norm) < mb_strlen($shortestNorm)) {
                    $shortestNorm = $norm;
                }
            }
            $hash = hash('sha256', $shortestNorm);
            if (isset($ignoredHashes[$hash])) {
                continue;
            }
            foreach ($memberIds as $i1) {
                foreach ($memberIds as $i2) {
                    if ($i1 >= $i2) {
                        continue;
                    }
                    similar_text($normById[$i1], $normById[$i2], $p);
                    $maxSimilarity = max($maxSimilarity, (int) round($p));
                }
            }
            $groups[] = [
                'normalized_name' => $shortestNorm,
                'normalized_name_hash' => $hash,
                'count' => count($items),
                'similarity' => $maxSimilarity,
                'products' => $items,
            ];
        }

        return array_values($groups);
    }

    public function ignoreDuplicateGroup(Request $request): JsonResponse
    {
        $valid = $request->validate([
            'normalized_name_hash' => 'required|string|max:64',
            'normalized_name' => 'nullable|string|max:500',
        ]);
        IgnoredDuplicateGroup::updateOrCreate(
            ['normalized_name_hash' => $valid['normalized_name_hash']],
            [
                'normalized_name' => $valid['normalized_name'] ?? null,
                'ignored_by' => $request->user()?->id,
            ]
        );
        Cache::forget('duplicate_candidates_v1');

        return response()->json(['success' => true]);
    }

    public function exportDuplicates(Request $request): StreamedResponse
    {
        $groups = Cache::remember('duplicate_candidates_v1', self::DUPLICATES_CACHE_TTL_SECONDS, fn () => $this->computeDuplicateGroups());

        $filename = 'duplicates_'.date('Y-m-d_H-i').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        return new StreamedResponse(function () use ($groups) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Grupa #', 'Normalizovan naziv', 'Broj proizvoda', 'Proizvod ID', 'Naziv', 'SKU', 'Cena', 'Supplier cena', 'Dobavljač', 'Source', 'Edit URL']);
            foreach ($groups as $idx => $g) {
                foreach ($g['products'] ?? [] as $p) {
                    fputcsv($out, [
                        $idx + 1,
                        $g['normalized_name'] ?? '',
                        $g['count'] ?? 0,
                        $p['id'] ?? '',
                        $p['name'] ?? '',
                        $p['sku'] ?? '',
                        $p['price'] ?? '',
                        $p['supplier_price'] ?? '',
                        $p['supplier_name'] ?? '',
                        $p['source'] ?? '',
                        $p['edit_url'] ?? '',
                    ]);
                }
            }
            fclose($out);
        }, 200, $headers);
    }

    private function normalizeProductNameForDuplicateCheck(string $name): string
    {
        $s = trim($name);
        $s = mb_strtolower($s, 'UTF-8');
        $s = (string) preg_replace('/\s+/u', ' ', $s);

        return $s;
    }

    /**
     * Suggest slug from product name
     */
    public function suggestSlug(Request $request): JsonResponse
    {
        $name = (string) $request->query('name', '');
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $slug = \Illuminate\Support\Str::slug($name) ?: 'product';
        $slug = $this->productService->ensureUniqueSlugForSuggestion($slug, $storeId);

        return response()->json(['slug' => $slug]);
    }

    /**
     * Check if slug is available
     */
    public function checkSlug(Request $request): JsonResponse
    {
        $slug = (string) $request->query('slug', '');
        $excludeProductId = $request->query('exclude_product_id') ? (int) $request->query('exclude_product_id') : null;
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $available = $this->productService->isSlugAvailable($slug, $excludeProductId, $storeId);

        return response()->json(['available' => $available]);
    }

    /**
     * Return next suggested SKU for create form (AJAX pre-fill).
     */
    public function nextSku(): JsonResponse
    {
        $sku = $this->productService->suggestNextSku();

        return response()->json(['sku' => $sku]);
    }

    /**
     * Check if SKU is available (AJAX live validation).
     */
    public function checkSku(Request $request): JsonResponse
    {
        $sku = trim((string) $request->query('sku', ''));
        $excludeProductId = $request->query('exclude_product_id') ? (int) $request->query('exclude_product_id') : null;

        if ($sku === '') {
            return response()->json(['available' => true]);
        }

        $exists = Product::where('sku', $sku)
            ->when($excludeProductId, fn ($q) => $q->where('id', '!=', $excludeProductId))
            ->exists();

        return response()->json(['available' => ! $exists]);
    }

    /**
     * Export products
     */
    public function export(Request $request): StreamedResponse|Response
    {
        $format = $request->query('format', 'excel');
        $products = $this->buildProductsQuery($request)->get();

        if ($format === 'json') {
            $data = $products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->getName(),
                'sku' => $p->sku,
                'price' => (float) $p->price,
                'enabled' => $p->enabled,
                'brand' => $p->brand?->getName(),
            ])->values();

            return response()->json($data);
        }

        if ($format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="products_'.date('Y-m-d').'.csv"',
            ];

            return response()->stream(function () use ($products) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['ID', 'Name', 'SKU', 'Price', 'Enabled', 'Brand']);

                foreach ($products as $product) {
                    fputcsv($file, [
                        $product->id,
                        $product->getName(),
                        $product->sku,
                        (float) $product->price,
                        $product->enabled ? 'Enabled' : 'Disabled',
                        $product->brand?->getName(),
                    ]);
                }

                fclose($file);
            }, 200, $headers);
        }

        // Excel
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Name');
        $sheet->setCellValue('C1', 'SKU');
        $sheet->setCellValue('D1', 'Price');
        $sheet->setCellValue('E1', 'Enabled');
        $sheet->setCellValue('F1', 'Brand');

        $row = 2;
        foreach ($products as $product) {
            $sheet->setCellValue('A'.$row, $product->id);
            $sheet->setCellValue('B'.$row, $product->getName());
            $sheet->setCellValue('C'.$row, $product->sku);
            $sheet->setCellValue('D'.$row, (float) $product->price);
            $sheet->setCellValue('E'.$row, $product->enabled ? 'Yes' : 'No');
            $sheet->setCellValue('F'.$row, $product->brand?->getName());
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'products_'.date('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename);
    }

    /**
     * Show the form for creating a new product
     *
     * @return \Illuminate\View\View
     */
    public function create(Request $request)
    {
        $type = $request->query('type', Product::TYPE_SIMPLE);

        // Validate product type
        if (! in_array($type, array_keys(Product::getAvailableTypes()), true)) {
            $type = Product::TYPE_SIMPLE;
        }

        $brands = Brand::where('status', 'active')->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $stores = Store::where('is_active', true)->orderBy('name')->get();
        $countries = Country::active()->sorted()->get();
        $unitsOfMeasure = UnitOfMeasure::active()->weight()->sorted()->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('catalog::products.form', [
            'product' => null,
            'type' => $type,
            'isEdit' => false,
            'brands' => $brands,
            'categories' => $categories,
            'stores' => $stores,
            'countries' => $countries,
            'unitsOfMeasure' => $unitsOfMeasure,
            'suppliers' => $suppliers,
            'availableTypes' => Product::getAvailableTypes(),
        ]);
    }

    /**
     * Store a newly created product
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $type = $request->input('type', Product::TYPE_SIMPLE);

        // Validate product type
        if (! in_array($type, array_keys(Product::getAvailableTypes()), true)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('catalog::catalog.invalid_product_type')], 400);
            }

            return redirect()->back()->with('error', __('catalog::catalog.invalid_product_type'));
        }

        $this->validateSpecialPrice($request);
        $this->validateWeightWithUnit($request, $type);
        $request->validate([
            'sku' => 'nullable|string|max:64|unique:products,sku',
        ], [], ['sku' => 'SKU']);

        try {
            $data = $request->all();

            // Handle image uploads
            if ($request->hasFile('images')) {
                // Images will be handled after product creation
            }

            // Process form data
            $data = $this->processFormData($data);

            if (in_array($data['type'] ?? $type ?? '', [Product::TYPE_VIRTUAL, Product::TYPE_DOWNLOADABLE], true)) {
                $data['weight'] = null;
                $data['unit_of_measure_id'] = null;
                $data['country_of_manufacture'] = null;
            }
            if (($data['type'] ?? $type ?? '') === Product::TYPE_DOWNLOADABLE) {
                $data['download_limit'] = isset($data['download_limit']) && $data['download_limit'] !== '' ? (int) $data['download_limit'] : null;
                $data['download_expires_in_days'] = isset($data['download_expires_in_days']) && $data['download_expires_in_days'] !== '' ? (int) $data['download_expires_in_days'] : null;
                $data['download_requires_login'] = isset($data['download_requires_login']) && $data['download_requires_login'] == '1';
            }

            $categoryIds = $data['category_ids'] ?? [];
            if (! is_array($categoryIds) || count($categoryIds) < 1) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => __('catalog::catalog.category_required'),
                        'errors' => ['category_ids' => [__('catalog::catalog.category_required')]],
                    ], 422);
                }

                return redirect()->back()->withInput()->withErrors(['category_ids' => __('catalog::catalog.category_required')]);
            }

            $productVideos = $data['product_videos'] ?? [];
            unset($data['product_videos']);

            $product = $this->productService->create($data);

            $this->syncProductVideos($product, $productVideos);

            // Handle image uploads
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $product->addMediaFromRequest("images.{$index}")
                        ->toMediaCollection('images');
                }
            }

            // Set primary image if specified
            if ($request->has('primary_image_index')) {
                $images = $product->getMedia('images');
                if (isset($images[$request->input('primary_image_index')])) {
                    $images[$request->input('primary_image_index')]->setCustomProperty('is_primary', true);
                    $images[$request->input('primary_image_index')]->save();
                }
            }

            $this->syncProductVideos($product, $request->input('product_videos', []));

            if ($request->expectsJson()) {
                $saveAction = $request->input('save_action', 'save');

                if ($saveAction === 'save_and_new') {
                    session()->flash('sitemap_tip', true);

                    return response()->json([
                        'success' => true,
                        'message' => __('catalog::catalog.product_created'),
                        'redirect' => route('catalog.products.create', ['type' => $this->resolveNewProductType($request, $type)]),
                    ]);
                } elseif ($saveAction === 'save_and_duplicate') {
                    $duplicateData = $product->toArray();
                    unset($duplicateData['id'], $duplicateData['created_at'], $duplicateData['updated_at']);
                    $duplicateData['sku'] = ($duplicateData['sku'] ?? '').'-copy-'.time();
                    $suffix = '-copy-'.time();
                    $duplicateData['slug'] = ($product->getSlug() ?: 'product').$suffix;
                    $duplicate = $this->productService->create($duplicateData);

                    // Copy relationships
                    $duplicate->stores()->sync($product->stores->pluck('id'));
                    $duplicate->categories()->sync($product->categories->pluck('id'));
                    $duplicate->relatedProducts()->sync($product->relatedProducts->pluck('id'));
                    $duplicate->upsellProducts()->sync($product->upsellProducts->pluck('id'));
                    $duplicate->crosssellProducts()->sync($product->crosssellProducts->pluck('id'));
                    if ($product->isGrouped()) {
                        $groupedSync = $product->groupedProducts->mapWithKeys(fn ($p) => [$p->id => ['position' => $p->pivot->position ?? 0, 'qty' => $p->pivot->qty ?? 1]])->toArray();
                        $duplicate->groupedProducts()->sync($groupedSync);
                    }

                    session()->flash('sitemap_tip', true);

                    return response()->json([
                        'success' => true,
                        'message' => __('catalog::catalog.product_created'),
                        'redirect' => route('catalog.products.edit', $duplicate),
                    ]);
                } else {
                    // Regular save - redirect to edit
                    session()->flash('sitemap_tip', true);

                    return response()->json([
                        'success' => true,
                        'message' => __('catalog::catalog.product_created'),
                        'redirect' => route('catalog.products.edit', $product),
                    ]);
                }
            }

            return redirect()->route('catalog.products.index')
                ->with('success', __('catalog::catalog.product_created'))
                ->with('sitemap_tip', true);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Display the specified product
     *
     * @return \Illuminate\View\View
     */
    public function show(Product $product)
    {
        return view('catalog::products.show', compact('product'));
    }

    /**
     * Show the form for editing the specified product
     *
     * @return \Illuminate\View\View
     */
    public function edit(Product $product)
    {
        $type = $product->type ?? Product::TYPE_SIMPLE;

        // Validate product type
        if (! in_array($type, array_keys(Product::getAvailableTypes()), true)) {
            $type = Product::TYPE_SIMPLE;
        }

        $brands = Brand::where('status', 'active')->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $stores = Store::where('is_active', true)->orderBy('name')->get();
        $countries = Country::active()->sorted()->get();
        $unitsOfMeasure = UnitOfMeasure::active()->weight()->sorted()->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('catalog::products.form', [
            'product' => $product,
            'type' => $type,
            'isEdit' => true,
            'brands' => $brands,
            'categories' => $categories,
            'stores' => $stores,
            'countries' => $countries,
            'unitsOfMeasure' => $unitsOfMeasure,
            'suppliers' => $suppliers,
            'availableTypes' => Product::getAvailableTypes(),
        ]);
    }

    /**
     * Update the specified product
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function update(Request $request, Product $product)
    {
        $this->validateSpecialPrice($request);
        $this->validateWeightWithUnit($request, $product->type ?? 'simple');
        $request->validate([
            'sku' => 'required|string|max:64|unique:products,sku,'.$product->id,
        ], [], ['sku' => 'SKU']);

        try {
            $data = $request->all();

            // Process form data
            $data = $this->processFormData($data);

            $categoryIds = $data['category_ids'] ?? [];
            if (! is_array($categoryIds) || count($categoryIds) < 1) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => __('catalog::catalog.category_required'),
                        'errors' => ['category_ids' => [__('catalog::catalog.category_required')]],
                    ], 422);
                }

                return redirect()->back()->withInput()->withErrors(['category_ids' => __('catalog::catalog.category_required')]);
            }

            $productVideos = $data['product_videos'] ?? [];
            unset($data['product_videos']);

            if (in_array($product->type ?? '', [Product::TYPE_VIRTUAL, Product::TYPE_BUNDLE, Product::TYPE_DOWNLOADABLE], true)) {
                $data['weight'] = null;
                $data['unit_of_measure_id'] = null;
                $data['country_of_manufacture'] = null;
            }
            if (($product->type ?? '') === Product::TYPE_DOWNLOADABLE) {
                $data['download_limit'] = $request->input('download_limit') !== '' && $request->input('download_limit') !== null ? (int) $request->input('download_limit') : null;
                $data['download_expires_in_days'] = $request->input('download_expires_in_days') !== '' && $request->input('download_expires_in_days') !== null ? (int) $request->input('download_expires_in_days') : null;
                $data['download_requires_login'] = $request->boolean('download_requires_login');
            }

            $createRedirect = $request->boolean('create_redirect', true);
            $data['create_redirect'] = $createRedirect;
            $this->productService->update($product, $data);
            $redirectInfoPreserved = $product->syncRedirectInfo ?? null;
            $product->refresh();
            if ($redirectInfoPreserved !== null) {
                $product->syncRedirectInfo = $redirectInfoPreserved;
            }

            $this->syncProductVideos($product, $productVideos);

            // Sync product images: keep only IDs sent from the admin grid (prevents orphan duplicates in DB).
            if ($request->has('image_media_ids')) {
                $keepIds = $request->input('image_media_ids', []);
                if (is_string($keepIds)) {
                    $keepIds = json_decode($keepIds, true) ?? [];
                }
                if (is_array($keepIds)) {
                    $this->productImageService->syncImages($product, $keepIds);
                    $product->refresh();
                }
            }

            if ($request->filled('primary_image_id')) {
                $this->productImageService->setPrimary(
                    $product,
                    (int) $request->input('primary_image_id')
                );
            }

            $this->syncProductVideos($product, $request->input('product_videos', []));

            if ($request->expectsJson()) {
                $saveAction = $request->input('save_action', 'save');
                $redirectInfo = $product->syncRedirectInfo ?? null;
                $slugChanged = $redirectInfo && ! empty($redirectInfo['redirect_created']);
                $json = [
                    'success' => true,
                    'message' => __('catalog::catalog.product_updated'),
                    'sitemap_tip' => $slugChanged,
                ];
                if ($redirectInfo && ! empty($redirectInfo['redirect_created'])) {
                    $json['redirect_created'] = true;
                    $json['redirect_from'] = $redirectInfo['redirect_from'] ?? '';
                    $json['redirect_to'] = $redirectInfo['redirect_to'] ?? '';
                }

                if ($saveAction === 'save_and_new') {
                    if ($slugChanged) {
                        session()->flash('sitemap_tip', true);
                    }
                    $json['redirect'] = route('catalog.products.create', ['type' => $this->resolveNewProductType($request, $product->type)]);

                    return response()->json($json);
                } elseif ($saveAction === 'save_and_duplicate') {
                    session()->flash('sitemap_tip', true);
                    $duplicateData = $product->toArray();
                    unset($duplicateData['id'], $duplicateData['created_at'], $duplicateData['updated_at']);
                    $duplicateData['sku'] = ($duplicateData['sku'] ?? '').'-copy-'.time();
                    $suffix = '-copy-'.time();
                    $duplicateData['slug'] = ($product->getSlug() ?: 'product').$suffix;
                    $duplicate = $this->productService->create($duplicateData);

                    // Copy relationships
                    $duplicate->stores()->sync($product->stores->pluck('id'));
                    $duplicate->categories()->sync($product->categories->pluck('id'));
                    $duplicate->relatedProducts()->sync($product->relatedProducts->pluck('id'));
                    $duplicate->upsellProducts()->sync($product->upsellProducts->pluck('id'));
                    $duplicate->crosssellProducts()->sync($product->crosssellProducts->pluck('id'));
                    if ($product->isGrouped()) {
                        $groupedSync = $product->groupedProducts->mapWithKeys(fn ($p) => [$p->id => ['position' => $p->pivot->position ?? 0, 'qty' => $p->pivot->qty ?? 1]])->toArray();
                        $duplicate->groupedProducts()->sync($groupedSync);
                    }

                    $json['redirect'] = route('catalog.products.edit', $duplicate);
                    $json['sitemap_tip'] = true;

                    return response()->json($json);
                } elseif ($saveAction === 'save' || $saveAction === 'save_and_close') {
                    if ($slugChanged) {
                        session()->flash('sitemap_tip', true);
                    }
                    $json['redirect'] = route('catalog.products.index');

                    return response()->json($json);
                } else {
                    if ($slugChanged) {
                        session()->flash('sitemap_tip', true);
                    }
                    $product->load('stores');
                    $json['store_ids'] = $product->stores->pluck('id')->values()->toArray();

                    return response()->json($json);
                }
            }

            $redirectInfo = $product->syncRedirectInfo ?? null;
            $slugChanged = $redirectInfo && ! empty($redirectInfo['redirect_created']);
            $redirect = redirect()->route('catalog.products.index')->with('success', __('catalog::catalog.product_updated'));

            return $slugChanged ? $redirect->with('sitemap_tip', true) : $redirect;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function revisions(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        $perPage = min(50, max(5, (int) $request->query('per_page', 10)));
        $page = max(1, (int) $request->query('page', 1));

        $query = $product->activities()
            ->whereIn('description', ['product_created', 'product_updated'])
            ->with('causer:id,name')
            ->orderByDesc('created_at');

        $total = $query->count();
        $activities = $query->skip(($page - 1) * $perPage)->take($perPage)->get()
            ->map(function ($a) {
                $desc = $a->description === 'product_created' ? 'Created' : ($a->description === 'product_updated' ? 'Updated' : $a->description);
                $props = $a->properties?->toArray() ?? [];
                $oldMain = $props['old']['main'] ?? [];
                $newMain = $props['attributes']['main'] ?? [];
                $brandIds = array_filter(array_unique([
                    $oldMain['brand_id'] ?? null,
                    $newMain['brand_id'] ?? null,
                ]));
                $brandNames = [];
                if (! empty($brandIds)) {
                    $brands = Brand::whereIn('id', $brandIds)->pluck('name', 'id');
                    foreach ($brandIds as $id) {
                        $brandNames[$id] = $brands[$id] ?? ('ID '.$id);
                    }
                }
                if (isset($props['old']['main']['brand_id'])) {
                    $props['old']['main']['brand_name'] = $brandNames[$props['old']['main']['brand_id']] ?? $props['old']['main']['brand_id'];
                }
                if (isset($props['attributes']['main']['brand_id'])) {
                    $props['attributes']['main']['brand_name'] = $brandNames[$props['attributes']['main']['brand_id']] ?? $props['attributes']['main']['brand_id'];
                }
                $unitIds = array_filter(array_unique([
                    $oldMain['unit_of_measure_id'] ?? null,
                    $newMain['unit_of_measure_id'] ?? null,
                ]));
                $unitNames = [];
                if (! empty($unitIds)) {
                    $units = UnitOfMeasure::whereIn('id', $unitIds)->get(['id', 'name', 'code']);
                    foreach ($unitIds as $id) {
                        $u = $units->firstWhere('id', $id);
                        $unitNames[$id] = $u ? ($u->name ?: $u->code) : ('ID '.$id);
                    }
                }
                if (isset($props['old']['main']['unit_of_measure_id'])) {
                    $props['old']['main']['unit_name'] = $unitNames[$props['old']['main']['unit_of_measure_id']] ?? $props['old']['main']['unit_of_measure_id'];
                }
                if (isset($props['attributes']['main']['unit_of_measure_id'])) {
                    $props['attributes']['main']['unit_name'] = $unitNames[$props['attributes']['main']['unit_of_measure_id']] ?? $props['attributes']['main']['unit_of_measure_id'];
                }
                $oldCatIds = array_map(fn ($x) => is_array($x) ? ($x['id'] ?? null) : $x, $props['old']['category_ids'] ?? []);
                $newCatIds = array_map(fn ($x) => is_array($x) ? ($x['id'] ?? null) : $x, $props['attributes']['category_ids'] ?? []);
                $allCatIds = array_filter(array_unique(array_merge($oldCatIds, $newCatIds)));
                $categoryNames = [];
                if (! empty($allCatIds)) {
                    $categories = Category::whereIn('id', $allCatIds)->pluck('name', 'id');
                    foreach ($allCatIds as $id) {
                        $categoryNames[$id] = $categories[$id] ?? ('ID '.$id);
                    }
                }
                $props['old']['category_names'] = $categoryNames;
                $props['attributes']['category_names'] = $categoryNames;
                $rawOldStore = $props['old']['store_ids'] ?? null;
                $rawNewStore = $props['attributes']['store_ids'] ?? null;
                $oldStoreIds = is_array($rawOldStore) ? array_values(array_filter(array_map('intval', $rawOldStore))) : [];
                $newStoreIds = is_array($rawNewStore) ? array_values(array_filter(array_map('intval', $rawNewStore))) : [];
                $allStoreIds = array_filter(array_unique(array_merge($oldStoreIds, $newStoreIds)));
                $storeNames = [];
                if (! empty($allStoreIds)) {
                    $stores = Store::whereIn('id', $allStoreIds)->get(['id', 'name', 'code']);
                    foreach ($allStoreIds as $id) {
                        $s = $stores->firstWhere('id', $id);
                        $storeNames[$id] = $s ? ($s->name ?: '').($s->code ? ' ('.$s->code.')' : '') : ('ID '.$id);
                    }
                }
                $props['old']['store_names'] = $storeNames;
                $props['attributes']['store_names'] = $storeNames;
                $relKeys = ['related_product_ids', 'upsell_product_ids', 'crosssell_product_ids'];
                foreach ($relKeys as $key) {
                    $oldIds = array_map(fn ($x) => is_array($x) ? ($x['id'] ?? null) : $x, $props['old'][$key] ?? []);
                    $newIds = array_map(fn ($x) => is_array($x) ? ($x['id'] ?? null) : $x, $props['attributes'][$key] ?? []);
                    $allIds = array_filter(array_unique(array_merge($oldIds, $newIds)));
                    $productNames = [];
                    if (! empty($allIds)) {
                        $products = Product::whereIn('id', $allIds)->get(['id', 'name', 'sku']);
                        foreach ($allIds as $id) {
                            $p = $products->firstWhere('id', $id);
                            $productNames[$id] = $p ? (($p->getName() ?: $p->name ?: '').($p->sku ? ' ('.$p->sku.')' : '')) : ('ID '.$id);
                        }
                    }
                    $props['old'][str_replace('_ids', '_names', $key)] = $productNames;
                    $props['attributes'][str_replace('_ids', '_names', $key)] = $productNames;
                }
                $countryCodes = array_filter(array_unique([
                    $oldMain['country_of_manufacture'] ?? null,
                    $newMain['country_of_manufacture'] ?? null,
                ]));
                $countryNames = [];
                if (! empty($countryCodes)) {
                    $countries = Country::whereIn('code', $countryCodes)->pluck('name', 'code');
                    foreach ($countryCodes as $code) {
                        $countryNames[$code] = $countries[$code] ?? $code;
                    }
                }
                if (isset($props['old']['main']['country_of_manufacture'])) {
                    $props['old']['main']['country_name'] = $countryNames[$props['old']['main']['country_of_manufacture']] ?? $props['old']['main']['country_of_manufacture'];
                }
                if (isset($props['attributes']['main']['country_of_manufacture'])) {
                    $props['attributes']['main']['country_name'] = $countryNames[$props['attributes']['main']['country_of_manufacture']] ?? $props['attributes']['main']['country_of_manufacture'];
                }
                $supplierIds = array_filter(array_unique([
                    $oldMain['supplier_id'] ?? null,
                    $newMain['supplier_id'] ?? null,
                ]));
                $supplierNames = [];
                if (! empty($supplierIds)) {
                    $suppliers = Supplier::whereIn('id', $supplierIds)->get(['id', 'name', 'code']);
                    foreach ($supplierIds as $id) {
                        $s = $suppliers->firstWhere('id', $id);
                        $supplierNames[$id] = $s ? ($s->name ?: '').($s->code ? ' ('.$s->code.')' : '') : ('ID '.$id);
                    }
                }
                if (isset($props['old']['main']['supplier_id'])) {
                    $props['old']['main']['supplier_name'] = $supplierNames[$props['old']['main']['supplier_id']] ?? $props['old']['main']['supplier_id'];
                }
                if (isset($props['attributes']['main']['supplier_id'])) {
                    $props['attributes']['main']['supplier_name'] = $supplierNames[$props['attributes']['main']['supplier_id']] ?? $props['attributes']['main']['supplier_id'];
                }

                return [
                    'id' => $a->id,
                    'description' => $desc,
                    'properties' => $props,
                    'causer_name' => $a->causer?->name ?? 'System',
                    'created_at' => $a->created_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'revisions' => $activities,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'has_more' => ($page * $perPage) < $total,
            ],
        ]);
    }

    public function revert(Product $product, int $activityId, RevertProductAction $action): JsonResponse
    {
        $this->authorize('update', $product);
        $result = $action->execute($product, $activityId);
        if (! ($result['reverted'] ?? false)) {
            return response()->json(['reverted' => false, 'message' => $result['message'] ?? 'Cannot revert'], 422);
        }

        return response()->json(['reverted' => true]);
    }

    /**
     * Delete a product image (AJAX)
     */
    public function deleteImage(Product $product, int $mediaId): JsonResponse
    {
        $this->authorize('update', $product);

        $media = $product->getMedia(ProductImageService::COLLECTION)->firstWhere('id', $mediaId);

        if (! $media) {
            return response()->json(['success' => false, 'message' => __('catalog::catalog.image_not_found')], 404);
        }

        $oldSnapshot = $this->productService->captureProductSnapshot($product);

        $wasPrimary = $media->getCustomProperty('is_primary');
        $media->delete();

        $newPrimary = null;
        if ($wasPrimary) {
            $remaining = $product->getMedia(ProductImageService::COLLECTION);
            if ($remaining->isNotEmpty()) {
                $newPrimary = $remaining->first();
                $this->productImageService->setPrimary($product, $newPrimary->id);
            }
        }

        $product->refresh();
        $this->logProductImageActivity($product, $oldSnapshot);

        $response = [
            'success' => true,
            'message' => __('catalog::catalog.image_deleted'),
            'image_count' => $product->getMedia(ProductImageService::COLLECTION)->count(),
        ];
        if ($newPrimary) {
            $response['new_primary_id'] = $newPrimary->id;
        }

        return response()->json($response);
    }

    /**
     * Delete all product images (AJAX).
     */
    public function deleteAllImages(Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $oldSnapshot = $this->productService->captureProductSnapshot($product);
        $deleted = $this->productImageService->deleteAll($product);
        $product->refresh();
        $this->logProductImageActivity($product, $oldSnapshot);

        return response()->json([
            'success' => true,
            'message' => __('catalog::catalog.all_images_deleted'),
            'deleted' => $deleted,
            'image_count' => 0,
        ]);
    }

    /**
     * Upload product images (AJAX). Accepts multiple files, attaches to product.
     * If product has no images, first uploaded is set as primary.
     */
    public function uploadImages(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'images' => 'required|array|min:1|max:20',
            'images.*' => 'required|image|mimes:jpeg,png,webp,gif|max:10240',
        ], [], ['images' => __('catalog::catalog.product_images')]);

        $this->authorize('update', $product);

        $oldSnapshot = $this->productService->captureProductSnapshot($product);

        $result = $this->productImageService->uploadFiles($product, $request->file('images', []));

        $product->refresh();
        $this->logProductImageActivity($product, $oldSnapshot);

        $message = __('catalog::catalog.images_uploaded');
        if ($result['skipped_duplicates'] > 0) {
            $message = __('catalog::catalog.images_uploaded_with_duplicates_skipped', [
                'count' => $result['skipped_duplicates'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'media' => $result['uploaded'],
            'skipped_duplicates' => $result['skipped_duplicates'],
            'image_count' => $product->getMedia(ProductImageService::COLLECTION)->count(),
        ]);
    }

    /**
     * Set product primary image (AJAX). Media must belong to this product.
     */
    public function setPrimaryImage(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $validated = $request->validate([
            'media_id' => 'required|integer|exists:media,id',
        ]);

        $media = $product->getMedia(ProductImageService::COLLECTION)->firstWhere('id', $validated['media_id']);
        if (! $media) {
            return response()->json(['success' => false, 'message' => __('catalog::catalog.image_not_found')], 404);
        }

        $oldSnapshot = $this->productService->captureProductSnapshot($product);
        $this->productImageService->setPrimary($product, $media->id);
        $product->refresh();
        $this->logProductImageActivity($product, $oldSnapshot);

        return response()->json([
            'success' => true,
            'url' => $media->getUrl(),
            'thumb_url' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
        ]);
    }

    /**
     * Attach a gallery image to the product and optionally set it as primary (storefront drawer).
     */
    public function attachGalleryImage(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $validated = $request->validate([
            'media_id' => 'required|integer|exists:media,id',
            'set_primary' => 'nullable|boolean',
        ]);

        $oldSnapshot = $this->productService->captureProductSnapshot($product);
        $attached = $this->productImageService->attachFromGallery(
            $product,
            (int) $validated['media_id'],
            $request->boolean('set_primary', true)
        );

        if (! $attached) {
            return response()->json([
                'success' => false,
                'message' => __('catalog::catalog.image_attach_failed'),
            ], 422);
        }

        $product->refresh();
        $this->logProductImageActivity($product, $oldSnapshot);

        return response()->json([
            'success' => true,
            'message' => __('catalog::catalog.image_attached'),
            'media_id' => $attached->id,
            'url' => $attached->getUrl(),
            'thumb_url' => $attached->hasGeneratedConversion('thumb') ? $attached->getUrl('thumb') : $attached->getUrl(),
            'image_count' => $product->getMedia(ProductImageService::COLLECTION)->count(),
        ]);
    }

    /**
     * Log product revision after image changes.
     */
    private function logProductImageActivity(Product $product, array $oldSnapshot): void
    {
        $product->load([
            'categories', 'stores', 'relatedProducts', 'upsellProducts', 'crosssellProducts',
            'groupedProducts', 'bundleOptions.selections', 'configurableAttributes', 'productVariants.attributes',
        ]);
        $newSnapshot = $this->productService->captureProductSnapshot($product);

        activity()
            ->performedOn($product)
            ->causedBy(auth()->user())
            ->withProperties(['old' => $oldSnapshot, 'attributes' => $newSnapshot])
            ->useLog(LogNames::CATALOG)
            ->log('product_updated');
    }

    /**
     * Quick update product (for storefront inline admin edit).
     */
    public function quickUpdate(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $input = $request->all();
        if (array_key_exists('brand_id', $input) && ((string) $input['brand_id'] === '' || $input['brand_id'] === '0')) {
            $input['brand_id'] = null;
        }
        if (array_key_exists('category_ids', $input) && is_string($input['category_ids'])) {
            $input['category_ids'] = json_decode($input['category_ids'], true) ?? [];
        }
        $request->merge($input);

        $validated = $request->validate([
            'name' => 'nullable|string|max:500',
            'sku' => 'nullable|string|max:64|unique:products,sku,'.$product->id,
            'slug' => 'nullable|string|max:500',
            'create_redirect' => 'nullable|boolean',
            'brand_id' => 'nullable|integer|exists:brands,id',
            'stock_status' => 'nullable|string|in:in_stock,out_of_stock,backorder',
            'country_of_manufacture' => 'nullable|string|max:10',
            'category_ids' => 'sometimes|required|array|min:1',
            'category_ids.*' => 'integer|exists:categories,id',
            'related_product_ids' => 'nullable|array',
            'related_product_ids.*' => 'integer|exists:products,id',
            'price' => 'nullable|numeric|min:0',
            'special_price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'short_description' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'primary_image_id' => 'nullable|integer|exists:media,id',
        ]);

        $data = array_filter(
            $validated,
            fn ($v, $k) => $v !== null || in_array($k, ['brand_id', 'special_price'], true),
            ARRAY_FILTER_USE_BOTH
        );

        if (array_key_exists('brand_id', $validated)) {
            $data['brand_id'] = $validated['brand_id'] ? (int) $validated['brand_id'] : null;
        }

        if (array_key_exists('special_price', $validated)) {
            $sp = $validated['special_price'];
            $data['special_price'] = ($sp === null || $sp === '') ? null : $sp;
        }

        if (array_key_exists('sku', $validated)) {
            $data['sku'] = trim((string) $validated['sku']);
        }

        if (array_key_exists('country_of_manufacture', $validated)) {
            $data['country_of_manufacture'] = ($validated['country_of_manufacture'] ?? '') ?: null;
        }
        if (array_key_exists('category_ids', $validated)) {
            $data['category_ids'] = array_map('intval', $validated['category_ids'] ?? []);
        }
        if (array_key_exists('related_product_ids', $validated)) {
            $ids = array_map('intval', $validated['related_product_ids'] ?? []);
            $data['related_product_ids'] = array_values(array_filter($ids, fn ($id) => $id !== $product->id));
        }

        if (isset($data['primary_image_id'])) {
            $mediaId = (int) $data['primary_image_id'];
            unset($data['primary_image_id']);
            $media = $product->getMedia('images')->firstWhere('id', $mediaId);
            if ($media) {
                foreach ($product->getMedia('images') as $img) {
                    $img->setCustomProperty('is_primary', $img->id === $mediaId);
                    $img->save();
                }
            }
        }

        if (array_key_exists('slug', $validated) && $validated['slug'] !== null && $validated['slug'] !== '') {
            $storeId = function_exists('currentStore') ? currentStore()?->id : null;
            if (! $this->productService->isSlugAvailable($validated['slug'], $product->id, $storeId)) {
                return response()->json([
                    'success' => false,
                    'message' => __('catalog::catalog.slug_taken'),
                    'errors' => ['slug' => [__('catalog::catalog.slug_taken')]],
                ], 422);
            }
            $data['create_redirect'] = $request->boolean('create_redirect', true);
        }

        $redirectInfo = null;
        if (! empty($data)) {
            $this->productService->update($product, $data);
            $redirectInfo = $product->syncRedirectInfo ?? null;
            $product->refresh();
            if ($redirectInfo !== null) {
                $product->syncRedirectInfo = $redirectInfo;
            }
        }

        $storeId = function_exists('currentStore') ? currentStore()?->id : null;
        $storefrontPath = $product->getStorefrontPath($storeId);
        $json = [
            'success' => true,
            'message' => __('catalog::catalog.product_updated'),
            'storefront_url' => $storefrontPath ? url('/'.$storefrontPath) : null,
        ];
        if ($redirectInfo && ! empty($redirectInfo['redirect_created'])) {
            $json['redirect_created'] = true;
            $json['redirect_from'] = $redirectInfo['redirect_from'] ?? '';
            $json['redirect_to'] = $redirectInfo['redirect_to'] ?? '';
        }

        return response()->json($json);
    }

    /**
     * Permanently delete product from storefront admin drawer (full cleanup via ProductService).
     */
    public function storefrontDestroy(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $validated = $request->validate([
            'confirm_sku' => 'required|string|max:64',
        ]);

        if (strcasecmp(trim($validated['confirm_sku']), (string) $product->sku) !== 0) {
            return response()->json([
                'success' => false,
                'message' => __('catalog::catalog.product_delete_sku_mismatch'),
            ], 422);
        }

        $storeId = function_exists('currentStore') ? currentStore()?->id : null;
        $redirectUrl = StorefrontProductEditor::resolveRedirectAfterDelete($product, $storeId);

        if (! $this->productService->delete($product)) {
            return response()->json([
                'success' => false,
                'message' => __('catalog::catalog.product_delete_failed'),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => __('catalog::catalog.product_deleted'),
            'redirect' => $redirectUrl,
        ]);
    }

    /**
     * JSON config for storefront product drawer (category list / lazy load).
     */
    public function storefrontEditorConfig(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $product->load(['categories', 'relatedProducts', 'brand']);

        $editor = StorefrontProductEditor::forProduct($product, $request->user());
        if ($editor === null) {
            abort(403);
        }

        return response()->json([
            'success' => true,
            'config' => array_merge($editor->toArray(), [
                'i18n' => StorefrontProductEditor::i18n((string) ($product->sku ?? '')),
            ]),
        ]);
    }

    /**
     * Audit product gallery and content images for SEO (storefront admin drawer).
     */
    public function imageSeoAudit(Request $request, Product $product, ProductImageSeoService $imageSeoService): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        return response()->json([
            'success' => true,
            'data' => $imageSeoService->audit($product),
        ]);
    }

    /**
     * Update alt/title for gallery images and content images (storefront admin drawer).
     */
    public function updateImageSeo(Request $request, Product $product, ProductImageSeoService $imageSeoService): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $validated = $request->validate([
            'gallery' => 'nullable|array',
            'gallery.*.media_id' => 'required_with:gallery|integer',
            'gallery.*.alt' => 'nullable|string|max:125',
            'gallery.*.title' => 'nullable|string|max:255',
            'content' => 'nullable|array',
            'content.*.field' => 'required_with:content|string|in:description,short_description',
            'content.*.src' => 'required_with:content|string|max:2000',
            'content.*.alt' => 'nullable|string|max:125',
            'content.*.title' => 'nullable|string|max:255',
        ]);

        $audit = $imageSeoService->apply($product, [
            'gallery' => $validated['gallery'] ?? [],
            'content' => $validated['content'] ?? [],
        ]);

        return response()->json([
            'success' => true,
            'message' => __('catalog::catalog.image_seo_saved'),
            'data' => $audit,
        ]);
    }

    /**
     * AI suggest alt/title for a single gallery or content image (storefront admin).
     */
    public function suggestImageSeo(Request $request, Product $product, ProductImageSeoAiService $aiService): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $validated = $request->validate([
            'type' => 'required|string|in:gallery,content',
            'media_id' => 'required_if:type,gallery|nullable|integer',
            'field' => 'required_if:type,content|nullable|string|in:description,short_description',
            'src' => 'required_if:type,content|nullable|string|max:2000',
            'locale' => 'nullable|string|max:10',
            'surrounding_text' => 'nullable|string|max:2000',
        ]);

        $locale = (string) ($validated['locale'] ?? config('catalog.image_seo.ai.output_locale', 'sr'));

        try {
            $suggestion = $aiService->suggest(
                $product,
                $validated['type'],
                isset($validated['media_id']) ? (int) $validated['media_id'] : null,
                $validated['field'] ?? null,
                $validated['src'] ?? null,
                $locale,
                isset($validated['surrounding_text']) ? (string) $validated['surrounding_text'] : null,
            );
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $suggestion,
        ]);
    }

    /**
     * Update a single HTML block in product description (storefront fast edit).
     */
    public function updateContentBlock(Request $request, Product $product, ProductContentBlockService $blockService): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $validated = $request->validate([
            'field' => 'required|string|in:description,short_description',
            'block_index' => 'required|integer|min:0',
            'html' => 'required|string|max:50000',
        ]);

        try {
            $result = $blockService->updateBlock(
                $product,
                $validated['field'],
                (int) $validated['block_index'],
                $validated['html']
            );
        } catch (\OutOfRangeException $e) {
            return response()->json([
                'success' => false,
                'message' => __('catalog::catalog.content_block_not_found'),
            ], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('catalog::catalog.content_block_saved'),
            'data' => $result,
        ]);
    }

    /**
     * AI-generate SEO-optimized descriptions from existing product content (storefront drawer).
     */
    public function generateDescription(Request $request, Product $product, ProductDescriptionAiService $aiService): JsonResponse
    {
        $this->authorize('update', $product);
        if (! StorefrontProductEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $validated = $request->validate([
            'system_prompt' => ['nullable', 'string', 'max:12000'],
        ]);

        try {
            $data = $aiService->generate(
                $product,
                app()->getLocale(),
                $validated['system_prompt'] ?? null
            );
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Remove the specified product
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Product $product)
    {
        $this->productService->delete($product);

        return redirect()->route('catalog.products.index')->with('success', __('catalog::catalog.product_deleted'))->with('sitemap_tip', true);
    }

    /**
     * Mass delete products
     */
    public function massDelete(Request $request): RedirectResponse
    {
        $ids = explode(',', $request->input('ids', ''));
        $ids = array_filter(array_map('intval', $ids));

        if (empty($ids)) {
            return $this->redirectToProductsIndex($request)->with('error', __('catalog::catalog.no_products_selected'));
        }

        $deletedCount = 0;
        foreach (Product::whereIn('id', $ids)->get() as $product) {
            if ($this->productService->delete($product)) {
                $deletedCount++;
            }
        }

        return $this->redirectToProductsIndex($request)->with('success', __('catalog::catalog.products_deleted', ['count' => $deletedCount]))->with('sitemap_tip', true);
    }

    /**
     * Mass update product status
     */
    public function massUpdateStatus(Request $request): RedirectResponse
    {
        $ids = explode(',', $request->input('ids', ''));
        $ids = array_filter(array_map('intval', $ids));
        $enabled = filter_var($request->input('enabled', true), FILTER_VALIDATE_BOOLEAN);

        if (empty($ids)) {
            return $this->redirectToProductsIndex($request)->with('error', __('catalog::catalog.no_products_selected'));
        }

        Product::whereIn('id', $ids)->update(['enabled' => $enabled]);

        return $this->redirectToProductsIndex($request)->with('success', __('catalog::catalog.products_updated', ['count' => count($ids)]))->with('sitemap_tip', true);
    }

    /**
     * Mass assign / add / remove category for selected products.
     */
    public function massUpdateCategories(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => 'required|string',
            'category_id' => 'required|integer|exists:categories,id',
            'mode' => 'required|string|in:replace,add,remove',
            '_redirect' => 'nullable|string',
        ]);

        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $validated['ids'])))));
        if ($ids === []) {
            return $this->redirectToProductsIndex($request)->with('error', __('catalog::catalog.no_products_selected'));
        }

        $categoryId = (int) $validated['category_id'];
        $mode = $validated['mode'];

        DB::transaction(function () use ($ids, $categoryId, $mode) {
            $products = Product::query()->whereIn('id', $ids)->with('categories')->get();
            foreach ($products as $product) {
                if ($mode === 'replace') {
                    $product->categories()->sync([$categoryId => ['position' => 0]]);

                    continue;
                }
                if ($mode === 'remove') {
                    $product->categories()->detach($categoryId);

                    continue;
                }
                $product->load('categories');
                $sync = [];
                foreach ($product->categories as $c) {
                    $sync[(int) $c->id] = ['position' => (int) ($c->pivot->position ?? 0)];
                }
                if (! array_key_exists($categoryId, $sync)) {
                    $maxPos = $product->categories->isEmpty()
                        ? -1
                        : (int) $product->categories->max(fn ($c) => (int) ($c->pivot->position ?? 0));
                    $sync[$categoryId] = ['position' => $maxPos + 1];
                }
                $product->categories()->sync($sync);
            }
        });

        return $this->redirectToProductsIndex($request)
            ->with('success', __('catalog::catalog.mass_categories_success', ['count' => count($ids)]))
            ->with('sitemap_tip', true);
    }

    /**
     * Redirect to products index, preserving active filters from _redirect URL.
     */
    protected function redirectToProductsIndex(Request $request): RedirectResponse
    {
        $redirectUrl = $request->input('_redirect');
        if (empty($redirectUrl) || ! is_string($redirectUrl)) {
            return redirect()->route('catalog.products.index');
        }

        $parsed = parse_url($redirectUrl);
        $path = $parsed['path'] ?? '';
        $indexPath = parse_url(route('catalog.products.index'), PHP_URL_PATH);
        if ($path !== $indexPath) {
            return redirect()->route('catalog.products.index');
        }

        parse_str($parsed['query'] ?? '', $params);
        unset($params['page']);
        $params = array_filter($params, fn ($v) => $v !== '' && $v !== null);

        return redirect()->route('catalog.products.index', $params);
    }

    /**
     * Get configurable attributes for a product
     */
    public function getConfigurableAttributes(Product $product): JsonResponse
    {
        try {
            if (! $product->isConfigurable()) {
                return response()->json(['error' => 'Product is not configurable'], 400);
            }

            $available = Attribute::where('type', 'select')
                ->with('values')
                ->orderBy('name')
                ->get()
                ->map(function ($attr) {
                    return [
                        'id' => $attr->id,
                        'name' => $attr->getName() ?? 'Unnamed Attribute',
                        'values' => $attr->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->getValue()])->toArray(),
                    ];
                })
                ->values();

            $selectedAttrs = $product->configurableAttributes()->with('values')->orderBy('product_configurable_attributes.position')->get();
            $selectedIds = $selectedAttrs->pluck('id')->all();
            $attributeDependencies = $this->getAttributeDependencyMap($selectedIds);

            $selected = $selectedAttrs->map(function ($attr) use ($attributeDependencies) {
                $parentIds = $attributeDependencies[$attr->id] ?? [];

                return [
                    'id' => $attr->id,
                    'name' => $attr->getName() ?? 'Unnamed',
                    'values' => $attr->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->getValue()])->toArray(),
                    'parentAttributeIds' => $parentIds,
                ];
            })->values()->toArray();

            return response()->json([
                'available' => $available,
                'selected' => $selected,
                'attributeDependencies' => $attributeDependencies,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading configurable attributes: '.$e->getMessage(), [
                'product_id' => $product->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Error loading attributes: '.$e->getMessage(),
                'available' => [],
                'selected' => [],
            ], 500);
        }
    }

    /**
     * Save configurable attributes for a product
     */
    public function saveConfigurableAttributes(Request $request, Product $product): JsonResponse
    {
        if (! $product->isConfigurable()) {
            return response()->json(['success' => false, 'message' => 'Product is not configurable'], 400);
        }

        $attributeIds = $request->input('attribute_ids', []);
        $attributeIds = array_values(array_filter(array_map('intval', $attributeIds)));

        // Sync configurable attributes with position for ordering
        $syncData = [];
        foreach ($attributeIds as $pos => $id) {
            $syncData[$id] = ['position' => $pos];
        }
        $product->configurableAttributes()->sync($syncData);

        return response()->json(['success' => true]);
    }

    /**
     * Get attribute values for selected attributes.
     * Supports conditional attributes via parent_values: {"parent_attr_id": [value_id, ...]}
     * Child values are filtered to only those valid for the selected parent value(s).
     */
    public function getAttributeValues(Request $request, Product $product): JsonResponse
    {
        $attributeIds = $request->input('attributes', '');
        $attributeIds = array_filter(array_map('intval', explode(',', $attributeIds)));

        if (empty($attributeIds)) {
            return response()->json([]);
        }

        $parentValuesRaw = $request->input('parent_values', '');
        $parentValues = [];
        if (is_string($parentValuesRaw) && $parentValuesRaw !== '') {
            $decoded = json_decode($parentValuesRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $attrId => $valueIds) {
                    $parentValues[(int) $attrId] = array_filter(array_map('intval', (array) $valueIds));
                }
            }
        }

        $attributes = Attribute::whereIn('id', $attributeIds)
            ->with('values')
            ->get();

        $childToParentMap = $this->getAttributeDependencyMap($attributeIds);

        $result = [];
        foreach ($attributes as $attr) {
            $parentAttributeIds = $childToParentMap[$attr->id] ?? [];
            $values = $attr->values;

            if (! empty($parentAttributeIds)) {
                $allParentValuesProvided = true;
                $selectedParentValueIds = [];
                foreach ($parentAttributeIds as $parentAttrId) {
                    $ids = $parentValues[$parentAttrId] ?? [];
                    if (empty($ids)) {
                        $allParentValuesProvided = false;
                        break;
                    }
                    $selectedParentValueIds = array_merge($selectedParentValueIds, $ids);
                }
                $selectedParentValueIds = array_unique($selectedParentValueIds);

                if ($allParentValuesProvided && ! empty($selectedParentValueIds)) {
                    $allowedChildIds = DB::table('attribute_value_dependencies')
                        ->whereIn('parent_value_id', $selectedParentValueIds)
                        ->pluck('child_value_id')
                        ->unique()
                        ->values()
                        ->all();
                    $values = $attr->values->filter(fn ($v) => in_array($v->id, $allowedChildIds));
                } else {
                    $values = collect();
                }
            }

            $result[$attr->id] = [
                'id' => $attr->id,
                'name' => $attr->getName(),
                'values' => $values->map(function ($val) {
                    return [
                        'id' => $val->id,
                        'value' => $val->getValue(),
                    ];
                })->values()->toArray(),
                'parentAttributeIds' => $parentAttributeIds,
            ];
        }

        return response()->json($result);
    }

    /**
     * Get map of child attribute ID => [parent attribute IDs]
     */
    private function getAttributeDependencyMap(array $attributeIds): array
    {
        if (! \Schema::hasTable('attribute_value_dependencies')) {
            return [];
        }

        $rows = DB::table('attribute_value_dependencies')
            ->join('attribute_values as av_child', 'attribute_value_dependencies.child_value_id', '=', 'av_child.id')
            ->join('attribute_values as av_parent', 'attribute_value_dependencies.parent_value_id', '=', 'av_parent.id')
            ->whereIn('av_child.attribute_id', $attributeIds)
            ->selectRaw('DISTINCT av_child.attribute_id as child_attr_id, av_parent.attribute_id as parent_attr_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[$row->child_attr_id] = $map[$row->child_attr_id] ?? [];
            if (! in_array($row->parent_attr_id, $map[$row->child_attr_id])) {
                $map[$row->child_attr_id][] = (int) $row->parent_attr_id;
            }
        }

        return $map;
    }

    /**
     * Get variants for a configurable product (from product_variants table)
     */
    public function getVariants(Product $product): JsonResponse
    {
        if (! $product->isConfigurable()) {
            return response()->json(['error' => 'Product is not configurable'], 400);
        }

        $variants = $product->productVariants()
            ->with(['attributes', 'media', 'unitOfMeasure'])
            ->get()
            ->map(function ($variant) {
                $attributes = [];
                foreach ($variant->attributes as $attr) {
                    $value = $attr->pivot->value ?? null;
                    if ($value) {
                        $attributes[$attr->getName()] = $value;
                    }
                }

                $imgUrl = $variant->getImageUrl();
                $unit = $variant->unitOfMeasure;

                return [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'price' => $variant->price,
                    'quantity' => 0,
                    'status' => $variant->enabled ? 'active' : 'draft',
                    'attributes' => $attributes,
                    'image_url' => $imgUrl,
                    'image_thumb_url' => $imgUrl,
                    'short_description' => $variant->short_description,
                    'weight' => $variant->weight,
                    'unit_of_measure_id' => $variant->unit_of_measure_id,
                    'unit_symbol' => $unit ? $unit->symbol : null,
                ];
            });

        return response()->json(['variants' => $variants]);
    }

    /**
     * Generate variants for a configurable product
     */
    public function generateVariants(Request $request, Product $product): JsonResponse
    {
        if (! $product->isConfigurable()) {
            return response()->json(['success' => false, 'message' => 'Product is not configurable'], 400);
        }

        $attributeIds = $request->input('attribute_ids', []);
        $attributeIds = array_filter(array_map('intval', (array) $attributeIds));

        if (empty($attributeIds)) {
            return response()->json(['success' => false, 'message' => 'No attributes selected'], 400);
        }

        // Get attributes with their values
        $attributes = Attribute::whereIn('id', $attributeIds)
            ->with('values')
            ->get();

        if ($attributes->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No attributes found'], 400);
        }

        // Generate all combinations
        $combinations = $this->generateCombinations($attributes);

        DB::beginTransaction();
        try {
            $count = 0;
            foreach ($combinations as $combination) {
                $valueStrings = [];
                foreach ($combination as $attrId => $valueId) {
                    $attr = $attributes->find($attrId);
                    if ($attr) {
                        $attrValue = $attr->values->find($valueId);
                        if ($attrValue) {
                            $valueStrings[$attrId] = $attrValue->getValue() ?? (string) $attrValue->value;
                        }
                    }
                }

                $q = $product->productVariants();
                foreach ($valueStrings as $attrId => $val) {
                    $q->whereHas('attributes', fn ($aq) => $aq
                        ->where('attributes.id', $attrId)
                        ->where('product_variant_attribute.value', $val));
                }
                $existing = $q->first();

                if ($existing) {
                    continue;
                }

                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => $product->sku.'-'.uniqid(),
                    'price' => $product->price,
                    'vat_rate' => $product->vat_rate ?? 20,
                    'enabled' => false,
                    'weight' => $product->weight,
                    'unit_of_measure_id' => $product->unit_of_measure_id,
                ]);

                foreach ($valueStrings as $attrId => $val) {
                    $variant->attributes()->attach($attrId, ['value' => $val]);
                }

                $count++;
            }

            DB::commit();

            return response()->json(['success' => true, 'count' => $count]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Generate all combinations of attribute values.
     * Respects attribute_value_dependencies: only valid parent+child pairs are combined.
     * Attributes are sorted so parents come before their children (required for dependency filtering).
     */
    private function generateCombinations($attributes): array
    {
        if ($attributes->isEmpty()) {
            return [];
        }

        $attributeIds = $attributes->pluck('id')->all();
        $childToParentMap = $this->getAttributeDependencyMap($attributeIds);

        // Sort so parent attributes are processed before their children
        $sorted = $attributes->sort(function ($a, $b) use ($childToParentMap) {
            $aParents = $childToParentMap[$a->id] ?? [];
            $bParents = $childToParentMap[$b->id] ?? [];
            if (in_array($a->id, $bParents)) {
                return -1; // $a is parent of $b, $a comes first
            }
            if (in_array($b->id, $aParents)) {
                return 1; // $a is child of $b, $b (parent) comes first
            }

            return 0;
        })->values();

        $combinations = [[]];

        foreach ($sorted as $attr) {
            $parentAttrIds = $childToParentMap[$attr->id] ?? [];
            $newCombinations = [];

            foreach ($combinations as $combination) {
                $valuesToUse = $attr->values;
                if (! empty($parentAttrIds)) {
                    $parentValueIds = [];
                    foreach ($parentAttrIds as $pid) {
                        if (isset($combination[$pid])) {
                            $parentValueIds[] = $combination[$pid];
                        }
                    }
                    if (empty($parentValueIds)) {
                        continue;
                    }
                    $allowedChildIds = DB::table('attribute_value_dependencies')
                        ->whereIn('parent_value_id', $parentValueIds)
                        ->pluck('child_value_id')
                        ->unique()
                        ->all();
                    if (! empty($allowedChildIds)) {
                        $valuesToUse = $attr->values->filter(fn ($v) => in_array($v->id, $allowedChildIds));
                    }
                    // else: no dependencies defined for these parent values -> use all child values
                }

                foreach ($valuesToUse as $value) {
                    $newCombination = $combination;
                    $newCombination[$attr->id] = $value->id;
                    $newCombinations[] = $newCombination;
                }
            }
            $combinations = $newCombinations;
        }

        return $combinations;
    }

    /**
     * Save or update a variant
     */
    public function saveVariant(Request $request, Product $product): JsonResponse
    {
        if (! $product->isConfigurable()) {
            return response()->json(['success' => false, 'message' => 'Product is not configurable'], 400);
        }

        $variantId = $request->input('variant_id');
        $sku = $request->input('sku');
        $price = $request->input('price');
        $status = $request->input('status', 'draft');
        $attributes = $request->input('attributes', []);
        $mediaId = $request->input('media_id') ? (int) $request->input('media_id') : null;
        $shortDescription = $request->input('short_description');
        $weight = $request->has('weight') && $request->input('weight') !== '' && $request->input('weight') !== null
            ? (float) str_replace(',', '.', (string) $request->input('weight'))
            : null;
        $unitOfMeasureId = $request->input('unit_of_measure_id') ? (int) $request->input('unit_of_measure_id') : null;

        $priceDecimal = is_numeric($price) ? round((float) $price / 100, 2) : 0;

        DB::beginTransaction();
        try {
            $configurableAttrs = $product->configurableAttributes()->get();

            if ($variantId) {
                $variant = ProductVariant::where('id', $variantId)
                    ->where('product_id', $product->id)
                    ->firstOrFail();

                $variant->update([
                    'sku' => $sku,
                    'price' => $priceDecimal,
                    'enabled' => $status === 'active',
                    'short_description' => $shortDescription,
                    'weight' => $weight,
                    'unit_of_measure_id' => $unitOfMeasureId ?: null,
                ]);

                // Only sync attributes when request sends a non-empty set; otherwise preserve existing (fixes lost header title after inline save)
                if (! empty($attributes) && is_array($attributes)) {
                    $variant->attributes()->detach();
                    foreach ($attributes as $attrName => $attrValue) {
                        $attr = $configurableAttrs->first(fn ($a) => $a->getName() === $attrName);
                        if ($attr) {
                            $variant->attributes()->attach($attr->id, ['value' => $attrValue]);
                        }
                    }
                }
                if ($mediaId) {
                    $variant->clearMediaCollection('images');
                    app(MediaService::class)->attachMediaToModel($variant, $mediaId, 'images');
                }
            } else {
                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => $sku,
                    'price' => $priceDecimal,
                    'vat_rate' => $product->vat_rate ?? 20,
                    'enabled' => $status === 'active',
                    'short_description' => $shortDescription,
                    'weight' => $weight,
                    'unit_of_measure_id' => $unitOfMeasureId ?: null,
                ]);

                foreach ($attributes as $attrName => $attrValue) {
                    $attr = $configurableAttrs->first(fn ($a) => $a->getName() === $attrName);
                    if ($attr) {
                        $variant->attributes()->attach($attr->id, ['value' => $attrValue]);
                    }
                }
                if ($mediaId) {
                    app(MediaService::class)->attachMediaToModel($variant, $mediaId, 'images');
                }
            }

            DB::commit();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Bulk update variants (price, status)
     */
    public function bulkUpdateVariants(Request $request, Product $product): JsonResponse
    {
        if (! $product->isConfigurable()) {
            return response()->json(['success' => false, 'message' => 'Product is not configurable'], 400);
        }

        $variantIds = $request->input('variant_ids', []);
        if (! is_array($variantIds)) {
            $variantIds = array_filter(array_map('intval', explode(',', (string) $variantIds)));
        } else {
            $variantIds = array_filter(array_map('intval', $variantIds));
        }

        if (empty($variantIds)) {
            return response()->json(['success' => false, 'message' => 'No variants selected'], 400);
        }

        $price = $request->input('price');
        $status = $request->input('status');

        $updates = [];
        if ($price !== null && $price !== '') {
            $priceDecimal = is_numeric($price) ? round((float) $price, 2) : null;
            if ($priceDecimal !== null) {
                $updates['price'] = $priceDecimal;
            }
        }
        if (in_array($status, ['active', 'inactive', 'draft'], true)) {
            $updates['enabled'] = $status === 'active';
        }

        if (empty($updates)) {
            return response()->json(['success' => false, 'message' => 'Nothing to update'], 400);
        }

        try {
            $count = ProductVariant::where('product_id', $product->id)
                ->whereIn('id', $variantIds)
                ->update($updates);

            return response()->json(['success' => true, 'count' => $count]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a variant
     */
    public function deleteVariant(Product $product, int $variantId): JsonResponse
    {
        if (! $product->isConfigurable()) {
            return response()->json(['success' => false, 'message' => 'Product is not configurable'], 400);
        }

        ProductVariant::where('id', $variantId)
            ->where('product_id', $product->id)
            ->firstOrFail()
            ->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Search products for modals
     */
    public function search(Request $request): JsonResponse
    {
        $search = $request->input('search', '');
        $excludeId = $request->input('exclude_id');
        $excludeIds = $request->input('exclude_ids');

        $query = Product::query();

        if ($search) {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('sku', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
        }

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        if ($excludeIds) {
            $ids = is_array($excludeIds) ? $excludeIds : array_filter(array_map('intval', explode(',', $excludeIds)));
            if (! empty($ids)) {
                $query->whereNotIn('id', $ids);
            }
        }

        $products = $query->with('media')->limit(50)->get()->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->getName(),
                'sku' => $product->sku,
                'price' => (float) $product->price,
                'image_url' => $product->getImageUrl(),
                'type' => $product->type ?? null,
                'availability' => $product->availability ?? null,
                'enabled' => (bool) $product->enabled,
            ];
        });

        return response()->json($products);
    }

    /**
     * Validate that special_price is not greater than price
     */
    protected function validateSpecialPrice(Request $request): void
    {
        $request->validate([
            'special_price' => [
                'nullable',
                'numeric',
                'min:0',
                function ($attribute, $value, $fail) use ($request) {
                    $price = $request->input('price');
                    if ($value !== null && $value !== '' && $price !== null && $price !== '') {
                        $priceNum = (float) $price;
                        $specialNum = (float) $value;
                        if ($specialNum > $priceNum) {
                            $fail(__('catalog::catalog.special_price_must_be_less_or_equal'));
                        }
                    }
                },
            ],
        ]);
    }

    /**
     * Validate that unit is selected when weight is entered (skipped for virtual products)
     */
    protected function validateWeightWithUnit(Request $request, string $type = 'simple'): void
    {
        if ($type === Product::TYPE_VIRTUAL) {
            return;
        }
        $request->validate([
            'unit_of_measure_id' => [
                'nullable',
                function ($attribute, $value, $fail) use ($request) {
                    $weight = $request->input('weight');
                    $hasWeight = $weight !== null && $weight !== '';
                    $hasUnit = $value !== null && $value !== '';
                    if ($hasWeight && ! $hasUnit) {
                        $fail(__('catalog::catalog.weight_requires_unit'));
                    }
                },
            ],
        ]);
    }

    /**
     * Resolve product type for "Save & New" redirect (from dropdown selection).
     */
    protected function resolveNewProductType(Request $request, string $fallback): string
    {
        $type = trim((string) $request->input('new_product_type', ''));
        if ($type === '') {
            return $fallback;
        }

        $allowed = array_keys(Product::getAvailableTypes());

        return in_array($type, $allowed, true) ? $type : $fallback;
    }

    /**
     * Process form data before saving
     */
    protected function processFormData(array $data): array
    {
        // Handle enabled checkbox (checkbox doesn't send value when unchecked)
        $data['enabled'] = isset($data['enabled']) && $data['enabled'] == '1';

        // Handle category IDs
        if (isset($data['category_ids']) && is_string($data['category_ids'])) {
            $data['category_ids'] = json_decode($data['category_ids'], true) ?? [];
        }

        // Handle store IDs (hidden JSON or checkbox array store_ids[])
        if (array_key_exists('store_ids', $data)) {
            $raw = $data['store_ids'];
            if (is_array($raw)) {
                $data['store_ids'] = array_values(array_filter(array_map('intval', $raw)));
            } else {
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                $data['store_ids'] = is_array($decoded) ? array_values(array_filter(array_map('intval', $decoded))) : [];
            }
        }

        // Handle related product IDs
        if (isset($data['related_product_ids']) && is_string($data['related_product_ids'])) {
            $data['related_product_ids'] = json_decode($data['related_product_ids'], true) ?? [];
        }

        // Handle upsell product IDs
        if (isset($data['upsell_product_ids']) && is_string($data['upsell_product_ids'])) {
            $data['upsell_product_ids'] = json_decode($data['upsell_product_ids'], true) ?? [];
        }

        // Handle crosssell product IDs
        if (isset($data['crosssell_product_ids']) && is_string($data['crosssell_product_ids'])) {
            $data['crosssell_product_ids'] = json_decode($data['crosssell_product_ids'], true) ?? [];
        }

        // Handle grouped product IDs (array of {id, qty})
        if (isset($data['grouped_product_ids']) && is_string($data['grouped_product_ids'])) {
            $data['grouped_product_ids'] = json_decode($data['grouped_product_ids'], true) ?? [];
        }

        // Handle bundle options (JSON array)
        if (isset($data['bundle_options']) && is_string($data['bundle_options'])) {
            $data['bundle_options'] = json_decode($data['bundle_options'], true) ?? [];
        }
        if (isset($data['bundle_pricing_mode']) && ! in_array($data['bundle_pricing_mode'], ['fixed', 'dynamic'], true)) {
            $data['bundle_pricing_mode'] = 'fixed';
        }

        // SKU: if empty, ProductService::create() will auto-assign PR-00001, PR-00002, ...

        // Normalize translatable fields to plain string (single language)
        foreach (['name', 'description', 'short_description', 'slug', 'meta_title', 'meta_description'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                $data[$key] = reset($data[$key]) ?: null;
            }
        }

        // Supplier / manufacturer: empty strings to null, format supplier_price
        foreach (['supplier_id', 'supplier_sku', 'supplier_product_url', 'supplier_price', 'source', 'manufacturer_code', 'manufacturer_product_name'] as $key) {
            if (isset($data[$key]) && $data[$key] === '') {
                $data[$key] = null;
            }
        }
        if (isset($data['supplier_price']) && $data['supplier_price'] !== null) {
            $data['supplier_price'] = (float) str_replace(',', '.', (string) $data['supplier_price']);
        }
        foreach (['supplier_price_updated_at', 'supplier_last_scraped_at'] as $key) {
            if (isset($data[$key]) && $data[$key] === '') {
                $data[$key] = null;
            }
        }

        // Stock: min_qty, max_qty (integer, default 0)
        $data['min_qty'] = isset($data['min_qty']) && $data['min_qty'] !== '' ? max(0, (int) $data['min_qty']) : 0;
        $data['max_qty'] = isset($data['max_qty']) && $data['max_qty'] !== '' ? max(0, (int) $data['max_qty']) : 0;

        return $data;
    }

    /**
     * Fetch video oEmbed info (YouTube/Vimeo) for product form
     */
    public function videoOembed(Request $request): JsonResponse
    {
        $url = trim((string) $request->query('url', ''));
        if (! $url) {
            return response()->json(['success' => false, 'message' => 'URL is required'], 400);
        }

        $oembedUrl = null;
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/)([a-zA-Z0-9_-]+)#', $url, $m)) {
            $oembedUrl = 'https://www.youtube.com/oembed?url='.urlencode($url).'&format=json';
        } elseif (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $m)) {
            $oembedUrl = 'https://vimeo.com/api/oembed.json?url='.urlencode($url);
        }

        if (! $oembedUrl) {
            return response()->json(['success' => false, 'message' => 'Unsupported video URL (YouTube or Vimeo only)'], 400);
        }

        try {
            $response = Http::timeout(10)->get($oembedUrl);
            $oembedData = $response->json();
            if (! $oembedData) {
                return response()->json(['success' => false, 'message' => 'Invalid oEmbed response'], 400);
            }

            $embedUrl = null;
            if (! empty($oembedData['html']) && preg_match('#src=["\']([^"\']+)["\']#', $oembedData['html'], $src)) {
                $embedUrl = $src[1];
            }

            return response()->json([
                'success' => true,
                'title' => $oembedData['title'] ?? '',
                'description' => $oembedData['description'] ?? '',
                'author_name' => $oembedData['author_name'] ?? '',
                'thumbnail_url' => $oembedData['thumbnail_url'] ?? null,
                'html' => $oembedData['html'] ?? null,
                'embed_url' => $embedUrl,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Could not fetch video info: '.$e->getMessage()], 400);
        }
    }

    /**
     * Sync product videos (delete old, create new)
     */
    protected function syncProductVideos(Product $product, array $videos): void
    {
        $product->videos()->delete();

        $videos = array_values(array_filter($videos, function ($v) {
            return ! empty($v['url'] ?? '');
        }));

        foreach ($videos as $position => $item) {
            ProductVideo::create([
                'product_id' => $product->id,
                'url' => $item['url'] ?? '',
                'title' => $item['title'] ?? null,
                'description' => $item['description'] ?? null,
                'position' => (int) ($item['position'] ?? $position),
            ]);
        }
    }
}
