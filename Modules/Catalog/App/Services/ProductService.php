<?php

namespace Modules\Catalog\App\Services;

use App\Activity\LogNames;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductBundleOption;
use Modules\Catalog\App\Models\ProductBundleSelection;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Store\App\Models\Store;
use App\Services\Core\MoneyService;
use App\Events\Catalog\ProductCreated;
use App\Events\Catalog\ProductUpdated;
use App\Events\Catalog\ProductDeleted;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

/**
 * ProductService - Business logika za proizvode
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Integracija sa MoneyService za cene
 * - Emituje evente: ProductCreated, ProductUpdated, ProductDeleted
 * - Product slug se čuva u url_rewrite tabeli, ne u products
 * 
 * @package Modules\Catalog\App\Services
 */
class ProductService
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    protected UrlRewriteService $urlRewriteService;

    public function __construct(MoneyService $moneyService, UrlRewriteService $urlRewriteService)
    {
        $this->moneyService = $moneyService;
        $this->urlRewriteService = $urlRewriteService;
    }

    /** SKU prefix for auto-generated codes (e.g. PR-00001). */
    public const SKU_PREFIX = 'PR';

    /**
     * Suggest next SKU for display (PR-00001, PR-00002, ...). Read-only, no lock; for AJAX pre-fill.
     */
    public function suggestNextSku(): string
    {
        $prefix = self::SKU_PREFIX . '-';
        $max = Product::where('sku', 'like', $prefix . '%')
            ->get()
            ->max(function ($p) use ($prefix) {
                $num = substr($p->sku, strlen($prefix));
                return is_numeric($num) ? (int) $num : 0;
            }) ?: 0;

        return $prefix . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Generate next unique SKU (PR-00001, PR-00002, ...). Must be called inside a DB transaction.
     */
    public function generateNextSku(): string
    {
        $prefix = self::SKU_PREFIX . '-';
        $max = Product::where('sku', 'like', $prefix . '%')
            ->lockForUpdate()
            ->get()
            ->max(function ($p) use ($prefix) {
                $num = substr($p->sku, strlen($prefix));
                return is_numeric($num) ? (int) $num : 0;
            }) ?: 0;

        return $prefix . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new product
     * 
     * @param array $data Product data
     * @return Product
     */
    public function create(array $data): Product
    {
        // Store price as decimal (10,2)
        if (isset($data['price'])) {
            $data['price'] = (float) str_replace(',', '.', (string) $data['price']);
        }
        if (isset($data['special_price'])) {
            $data['special_price'] = $data['special_price'] === '' || $data['special_price'] === null
                ? null
                : (float) str_replace(',', '.', (string) $data['special_price']);
        }

        // Extract relationship data
        $storeIds = $data['store_ids'] ?? [];
        if (empty($storeIds)) {
            $storeIds = Store::pluck('id')->all();
        }
        $categoryIds = $data['category_ids'] ?? [];
        $relatedProductIds = $data['related_product_ids'] ?? [];
        $upsellProductIds = $data['upsell_product_ids'] ?? [];
        $crosssellProductIds = $data['crosssell_product_ids'] ?? [];
        $groupedProductItems = $data['grouped_product_ids'] ?? [];
        $bundleOptionsData = $data['bundle_options'] ?? [];
        $slug = isset($data['slug']) ? trim((string) $data['slug']) : null;
        // Remove relationship data and slug from product data (slug lives in url_rewrite)
        unset($data['store_ids'], $data['category_ids'], $data['related_product_ids'],
              $data['upsell_product_ids'], $data['crosssell_product_ids'], $data['grouped_product_ids'], $data['bundle_options'], $data['slug']);

        $product = DB::transaction(function () use ($data, $storeIds, $categoryIds, $relatedProductIds, $upsellProductIds, $crosssellProductIds, $groupedProductItems, $bundleOptionsData, $slug) {
            // Auto-assign SKU if empty (unique sequence PR-00001, PR-00002, ...)
            $sku = isset($data['sku']) ? trim((string) $data['sku']) : '';
            if ($sku === '') {
                $data['sku'] = $this->generateNextSku();
            }

            $product = Product::create($data);

            // Sync relationships
            if (!empty($storeIds)) {
                $this->syncStores($product, $storeIds);
            }
            if ($slug !== null && $slug !== '') {
                $this->syncProductSlugToUrlRewrite($product, $slug);
            }
            if (!empty($categoryIds)) {
                $product->categories()->sync($categoryIds);
            }
            if (!empty($relatedProductIds)) {
                $this->syncRelatedProducts($product, $relatedProductIds);
            }
            if (!empty($upsellProductIds)) {
                $this->syncUpsellProducts($product, $upsellProductIds);
            }
            if (!empty($crosssellProductIds)) {
                $this->syncCrosssellProducts($product, $crosssellProductIds);
            }
            if (!empty($groupedProductItems) && ($data['type'] ?? '') === Product::TYPE_GROUPED) {
                $this->syncGroupedProducts($product, $groupedProductItems);
            }
            if (($data['type'] ?? '') === Product::TYPE_BUNDLE && is_array($bundleOptionsData)) {
                $this->syncBundleOptions($product, $bundleOptionsData);
            }

            event(new ProductCreated($product->id));

            return $product;
        });

        $product->refresh();
        $product->load(['categories', 'stores', 'relatedProducts', 'upsellProducts', 'crosssellProducts', 'groupedProducts', 'bundleOptions.selections', 'configurableAttributes', 'productVariants.attributes']);
        $snapshot = $this->captureProductSnapshot($product);
        activity()
            ->performedOn($product)
            ->causedBy(auth()->user())
            ->withProperties(['attributes' => $snapshot])
            ->useLog(LogNames::CATALOG)
            ->log('product_created');

        return $product;
    }

    /**
     * Update product
     * 
     * @param Product $product Product instance
     * @param array $data Product data
     * @return Product
     */
    public function update(Product $product, array $data): Product
    {
        $oldSnapshot = $this->captureProductSnapshot($product);

        // Store price as decimal (10,2)
        if (isset($data['price'])) {
            $data['price'] = (float) str_replace(',', '.', (string) $data['price']);
        }
        if (isset($data['special_price'])) {
            $data['special_price'] = $data['special_price'] === '' || $data['special_price'] === null
                ? null
                : (float) str_replace(',', '.', (string) $data['special_price']);
        }

        // Extract relationship data
        $storeIds = $data['store_ids'] ?? null;
        $categoryIds = $data['category_ids'] ?? null;
        $relatedProductIds = $data['related_product_ids'] ?? null;
        $upsellProductIds = $data['upsell_product_ids'] ?? null;
        $crosssellProductIds = $data['crosssell_product_ids'] ?? null;
        $groupedProductItems = $data['grouped_product_ids'] ?? null;
        $bundleOptionsData = $data['bundle_options'] ?? null;
        $slug = isset($data['slug']) ? trim((string) $data['slug']) : null;
        $createRedirect = (bool) ($data['create_redirect'] ?? true);
        // Remove relationship data, slug and create_redirect from product data (slug lives in url_rewrite)
        unset($data['store_ids'], $data['category_ids'], $data['related_product_ids'],
              $data['upsell_product_ids'], $data['crosssell_product_ids'], $data['grouped_product_ids'], $data['bundle_options'], $data['slug'], $data['create_redirect']);

        $product->update($data);

        // Sync relationships if provided
        if ($storeIds !== null) {
            $this->syncStores($product, $storeIds);
        }
        $redirectInfoPreserve = null;
        if ($slug !== null && $slug !== '') {
            $oldSlug = $product->getSlug();
            $redirectInfo = $this->syncProductSlugToUrlRewrite($product, $slug, $oldSlug, $createRedirect);
            $product->syncRedirectInfo = $redirectInfo;
            $redirectInfoPreserve = $redirectInfo;
        }
        if ($categoryIds !== null) {
            $product->categories()->sync($categoryIds);
        }
        if ($relatedProductIds !== null) {
            $this->syncRelatedProducts($product, $relatedProductIds);
        }
        if ($upsellProductIds !== null) {
            $this->syncUpsellProducts($product, $upsellProductIds);
        }
        if ($crosssellProductIds !== null) {
            $this->syncCrosssellProducts($product, $crosssellProductIds);
        }
        if ($groupedProductItems !== null && ($product->type ?? '') === Product::TYPE_GROUPED) {
            $this->syncGroupedProducts($product, $groupedProductItems);
        }
        if ($bundleOptionsData !== null && ($product->type ?? '') === Product::TYPE_BUNDLE) {
            $this->syncBundleOptions($product, $bundleOptionsData);
        }

        event(new ProductUpdated($product->id));

        $product->refresh();
        if ($redirectInfoPreserve !== null) {
            $product->syncRedirectInfo = $redirectInfoPreserve;
        }
        $product->load(['categories', 'stores', 'relatedProducts', 'upsellProducts', 'crosssellProducts', 'groupedProducts', 'bundleOptions.selections', 'configurableAttributes', 'productVariants.attributes']);
        $newSnapshot = $this->captureProductSnapshot($product);
        if (json_encode($oldSnapshot) !== json_encode($newSnapshot)) {
            activity()
                ->performedOn($product)
                ->causedBy(auth()->user())
                ->withProperties(['old' => $oldSnapshot, 'attributes' => $newSnapshot])
                ->useLog(LogNames::CATALOG)
                ->log('product_updated');
        }

        return $product;
    }

    /**
     * Capture full product snapshot for history/revert
     */
    public function captureProductSnapshot(Product $product): array
    {
        $product->loadMissing([
            'categories', 'stores', 'relatedProducts', 'upsellProducts', 'crosssellProducts',
            'groupedProducts', 'bundleOptions.selections', 'configurableAttributes', 'productVariants.attributes',
        ]);

        $main = $product->only($product->getFillable());

        $snapshot = [
            'main' => $main,
            'slug' => $product->getSlug(),
            'category_ids' => $product->categories->mapWithKeys(fn ($c, $i) => [$c->id => ['id' => $c->id, 'position' => (int) ($c->pivot->position ?? $i)]])->values()->toArray(),
            'store_ids' => $product->stores->pluck('id')->values()->toArray(),
            'related_product_ids' => $product->relatedProducts->map(fn ($p, $i) => ['id' => $p->id, 'position' => (int) ($p->pivot->position ?? $i)])->values()->toArray(),
            'upsell_product_ids' => $product->upsellProducts->map(fn ($p, $i) => ['id' => $p->id, 'position' => (int) ($p->pivot->position ?? $i)])->values()->toArray(),
            'crosssell_product_ids' => $product->crosssellProducts->map(fn ($p, $i) => ['id' => $p->id, 'position' => (int) ($p->pivot->position ?? $i)])->values()->toArray(),
        ];

        if ($product->type === Product::TYPE_GROUPED) {
            $snapshot['grouped_product_ids'] = $product->groupedProducts->map(fn ($p) => [
                'id' => $p->id,
                'product_id' => $p->id,
                'qty' => (int) ($p->pivot->qty ?? 1),
                'position' => (int) ($p->pivot->position ?? 0),
            ])->values()->toArray();
        }

        if ($product->type === Product::TYPE_BUNDLE) {
            $locale = app()->getLocale() ?: 'en';
            $snapshot['bundle_options'] = [];
            foreach ($product->bundleOptions as $pos => $opt) {
                $title = $opt->title;
                $name = is_array($title) ? (reset($title) ?: '') : (string) $title;
                $desc = $opt->description ?? null;
                $descStr = is_array($desc) ? (reset($desc) ?? '') : (string) ($desc ?? '');
                $selections = [];
                foreach ($opt->selections as $spos => $sel) {
                    $selections[] = [
                        'product_id' => $sel->product_id,
                        'qty' => (int) $sel->qty,
                        'price_delta' => (float) ($sel->price_delta ?? 0),
                        'is_default' => (bool) $sel->is_default,
                        'position' => (int) ($sel->position ?? $spos),
                    ];
                }
                $snapshot['bundle_options'][] = [
                    'title' => $name,
                    'description' => $descStr,
                    'type' => in_array($opt->type ?? '', ['checkbox', 'multi'], true) ? 'checkbox' : (($opt->type ?? '') === 'radio' ? 'radio' : 'select'),
                    'required' => (bool) ($opt->required ?? false),
                    'min_selections' => $opt->min_selections,
                    'max_selections' => $opt->max_selections,
                    'position' => (int) ($opt->position ?? $pos),
                    'selections' => $selections,
                ];
            }
        }

        if ($product->type === Product::TYPE_CONFIGURABLE) {
            $snapshot['configurable_attribute_ids'] = $product->configurableAttributes->pluck('id')->values()->toArray();
            $snapshot['variants'] = [];
            foreach ($product->productVariants as $pos => $v) {
                $vData = [
                    'sku' => $v->sku,
                    'price' => $v->price !== null ? (float) $v->price : null,
                    'special_price' => $v->special_price !== null ? (float) $v->special_price : null,
                    'vat_rate' => $v->vat_rate,
                    'stock_status' => $v->stock_status,
                    'enabled' => $v->enabled ?? true,
                    'weight' => $v->weight !== null ? (float) $v->weight : null,
                    'unit_of_measure_id' => $v->unit_of_measure_id,
                    'short_description' => $v->short_description,
                    'position' => (int) ($v->position ?? $pos),
                    'attributes' => $v->attributes->mapWithKeys(fn ($a) => [$a->id => $a->pivot->value ?? ''])->toArray(),
                ];
                $firstMedia = $v->getFirstMedia('images');
                $vData['image_media_id'] = $firstMedia ? ($firstMedia->getCustomProperty('source_media_id') ?? $firstMedia->id) : null;
                $snapshot['variants'][] = $vData;
            }
        }

        $images = $product->getMedia('images');
        $imageIds = [];
        $primaryId = null;
        foreach ($images as $img) {
            $srcId = $img->getCustomProperty('source_media_id') ?? $img->id;
            $imageIds[] = $srcId;
            if ($img->getCustomProperty('is_primary')) {
                $primaryId = $srcId;
            }
        }
        $snapshot['image_media_ids'] = $imageIds;
        $snapshot['primary_image_id'] = $primaryId;

        return $snapshot;
    }

    /**
     * Delete product
     * 
     * @param Product $product Product instance
     * @return bool
     */
    public function delete(Product $product): bool
    {
        $productId = $product->id;
        $deleted = $product->delete();

        if ($deleted) {
            $this->urlRewriteService->deleteForEntity(UrlRewrite::ENTITY_PRODUCT, $productId);
            event(new ProductDeleted($productId));
        }

        return $deleted;
    }

    /**
     * Get formatted price
     * 
     * @param Product $product Product instance
     * @return string Formatted price string
     */
    public function getFormattedPrice(Product $product): string
    {
        return $this->moneyService->format($this->moneyService->toSmallestUnit((float) $product->price));
    }

    /**
     * Get price with VAT
     * 
     * @param Product $product Product instance
     * @return int Price with VAT in smallest unit
     */
    public function getPriceWithVat(Product $product): int
    {
        return $this->moneyService->calculateTotalWithVat(
            $this->moneyService->toSmallestUnit((float) $product->price),
            $product->vat_rate ?? 0
        );
    }

    /**
     * Get products with filtering
     * 
     * ARHITEKTONSKI PRINCIPI:
     * - Product listing & filtering (atributi/brand/tag filteri)
     * - Skeleton implementation - filtering logic to be implemented
     * 
     * @param array $filters Filter criteria (attributes, brand, tags, etc.)
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getFilteredProducts(array $filters = [])
    {
        $query = Product::query();

        // Filter by brand
        if (isset($filters['brand_id'])) {
            $query->where('brand_id', $filters['brand_id']);
        }

        // Filter by category
        if (isset($filters['category_id'])) {
            $query->whereHas('categories', function ($q) use ($filters) {
                $q->where('categories.id', $filters['category_id']);
            });
        }

        // Filter by attributes
        if (isset($filters['attributes']) && is_array($filters['attributes'])) {
            foreach ($filters['attributes'] as $attributeId => $value) {
                $query->whereHas('attributes', function ($q) use ($attributeId, $value) {
                    $q->where('attributes.id', $attributeId)
                        ->where('product_attribute.value', $value);
                });
            }
        }

        // Filter by price range (decimal)
        if (isset($filters['price_min'])) {
            $query->where('price', '>=', (float) $filters['price_min']);
        }
        if (isset($filters['price_max'])) {
            $query->where('price', '<=', (float) $filters['price_max']);
        }

        // Filter by enabled
        if (isset($filters['enabled'])) {
            $query->where('enabled', filter_var($filters['enabled'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    /**
     * Get variant price (with hooks for extension)
     * 
     * ARHITEKTONSKI PRINCIPI:
     * - Variant pricing/stock hooks (ne implementacija)
     * - Extension point for plugins to modify variant pricing
     * 
     * @param Product $product Product instance
     * @param \Modules\Catalog\App\Models\ProductVariant|null $variant Variant instance (optional)
     * @return int Price in smallest unit
     */
    public function getVariantPrice(Product $product, $variant = null): int
    {
        $price = 0.0;
        if ($variant && $variant->price !== null && $variant->price !== '') {
            $price = (float) $variant->price;
        } else {
            $price = (float) ($product->price ?? 0);
        }
        return $this->moneyService->toSmallestUnit($price);
    }

    /**
     * Get variant stock (with hooks for extension)
     * 
     * ARHITEKTONSKI PRINCIPI:
     * - Variant pricing/stock hooks (ne implementacija)
     * - Extension point for plugins to modify stock calculation
     * 
     * @param Product $product Product instance
     * @param \Modules\Catalog\App\Models\ProductVariant|null $variant Variant instance (optional)
     * @return int|null Stock quantity or null if not tracked
     */
    public function getVariantStock(Product $product, $variant = null): ?int
    {
        // If variant exists and has stock, return variant stock
        if ($variant && isset($variant->stock_quantity)) {
            return $variant->stock_quantity;
        }

        // Otherwise return null (stock not tracked at product level)
        // This is a hook for InventoryService integration
        return null;
    }

    /**
     * Strip "product/" prefix from slug so pasted full path is normalized.
     */
    protected function normalizeProductSlug(string $slug): string
    {
        $prefix = Product::PRODUCT_PATH_PREFIX;
        if (str_starts_with($slug, $prefix)) {
            $slug = substr($slug, strlen($prefix));
        }
        return trim($slug);
    }

    /**
     * Sync product slug to url_rewrite for all stores the product is in.
     * When $oldSlug is provided and $createRedirect is true, creates 301 redirect from old to new path.
     *
     * @return array{redirect_created: bool, redirect_from?: string, redirect_to?: string}|null
     */
    public function syncProductSlugToUrlRewrite(Product $product, string $slug, ?string $oldSlug = null, bool $createRedirect = true): ?array
    {
        $slug = Str::slug($this->normalizeProductSlug($slug));
        if ($slug === '') {
            return null;
        }
        $requestPath = Product::PRODUCT_PATH_PREFIX . $slug;
        $storeIds = $product->stores()->where('stores.is_active', true)->pluck('stores.id')->all();
        if (empty($storeIds)) {
            $storeIds = Store::where('is_active', true)->pluck('id')->all();
        }
        $oldPath = $oldSlug !== null && $oldSlug !== '' ? Product::PRODUCT_PATH_PREFIX . Str::slug($this->normalizeProductSlug($oldSlug)) : null;
        foreach ($storeIds as $storeId) {
            if ($oldPath && $createRedirect && $oldPath !== $requestPath) {
                $this->urlRewriteService->createRedirect($oldPath, $requestPath, $storeId, UrlRewrite::REDIRECT_301);
            }
            $this->urlRewriteService->upsert(
                UrlRewrite::ENTITY_PRODUCT,
                $product->id,
                $requestPath,
                $storeId
            );
        }
        if ($oldPath && $createRedirect && $oldPath !== $requestPath) {
            return ['redirect_created' => true, 'redirect_from' => $oldPath, 'redirect_to' => $requestPath];
        }
        return null;
    }

    /**
     * Check if slug is available in url_rewrite (per store or any store).
     * Normalizes slug so "product/xxx" is treated as "xxx".
     */
    public function isSlugAvailable(string $slug, ?int $excludeProductId = null, ?int $storeId = null): bool
    {
        $slug = Str::slug($this->normalizeProductSlug($slug));
        if (!$slug) {
            return true;
        }
        $requestPath = Product::PRODUCT_PATH_PREFIX . $slug;
        return $this->urlRewriteService->isPathAvailable(
            $requestPath,
            $storeId ?? Store::where('is_active', true)->value('id') ?? 0,
            UrlRewrite::ENTITY_PRODUCT,
            $excludeProductId
        );
    }

    /**
     * Ensure unique slug for suggestion (adds number suffix if needed).
     */
    public function ensureUniqueSlugForSuggestion(string $base, ?int $storeId = null): string
    {
        $slug = Str::slug($base) ?: 'product';
        if ($this->isSlugAvailable($slug, null, $storeId)) {
            return $slug;
        }

        $counter = 1;
        do {
            $newSlug = $slug . '-' . $counter;
            $counter++;
        } while (!$this->isSlugAvailable($newSlug, null, $storeId) && $counter < 1000);

        return $newSlug;
    }

    /**
     * Sync stores for a product
     * 
     * @param Product $product
     * @param array $storeIds
     * @return void
     */
    public function syncStores(Product $product, array $storeIds): void
    {
        $product->stores()->sync($storeIds);
    }

    /**
     * Sync related products
     * 
     * @param Product $product
     * @param array $relatedProductIds
     * @return void
     */
    public function syncRelatedProducts(Product $product, array $relatedProductIds): void
    {
        $syncData = [];
        foreach ($relatedProductIds as $index => $relatedId) {
            $syncData[$relatedId] = ['position' => $index];
        }
        $product->relatedProducts()->sync($syncData);
    }

    /**
     * Sync up-sell products
     * 
     * @param Product $product
     * @param array $upsellProductIds
     * @return void
     */
    public function syncUpsellProducts(Product $product, array $upsellProductIds): void
    {
        $syncData = [];
        foreach ($upsellProductIds as $index => $upsellId) {
            $syncData[$upsellId] = ['position' => $index];
        }
        $product->upsellProducts()->sync($syncData);
    }

    /**
     * Sync cross-sell products
     * 
     * @param Product $product
     * @param array $crosssellProductIds
     * @return void
     */
    public function syncCrosssellProducts(Product $product, array $crosssellProductIds): void
    {
        $syncData = [];
        foreach ($crosssellProductIds as $index => $crosssellId) {
            $syncData[$crosssellId] = ['position' => $index];
        }
        $product->crosssellProducts()->sync($syncData);
    }

    /**
     * Sync grouped products (children of a grouped product).
     * Expects array of [{id: int, qty: int}, ...] or [id, id, ...].
     *
     * @param Product $product
     * @param array $groupedProductItems
     * @return void
     */
    public function syncGroupedProducts(Product $product, array $groupedProductItems): void
    {
        $syncData = [];
        foreach ($groupedProductItems as $index => $item) {
            $productId = is_array($item) ? (int) ($item['id'] ?? $item['product_id'] ?? 0) : (int) $item;
            $qty = is_array($item) ? max(1, (int) ($item['qty'] ?? 1)) : 1;
            if ($productId > 0 && $productId !== $product->id) {
                $syncData[$productId] = ['position' => $index, 'qty' => $qty];
            }
        }
        $product->groupedProducts()->sync($syncData);
    }

    /**
     * Sync bundle options and selections for a bundle product.
     * Replaces all existing options (and their selections) with the given array.
     *
     * @param Product $product Bundle product
     * @param array<int, array{title?: string, type?: string, required?: bool, min_selections?: int|null, max_selections?: int|null, position?: int, selections?: array}> $bundleOptionsData
     */
    public function syncBundleOptions(Product $product, array $bundleOptionsData): void
    {
        $product->bundleOptions()->delete();

        $locale = app()->getLocale() ?: 'en';
        foreach ($bundleOptionsData as $pos => $opt) {
            $title = $opt['title'] ?? '';
            $description = $opt['description'] ?? '';
            $type = isset($opt['type']) && in_array($opt['type'], ['checkbox', 'multi'], true) ? 'checkbox' : (isset($opt['type']) && $opt['type'] === 'radio' ? 'radio' : 'select');
            $minSel = isset($opt['min_selections']) && $opt['min_selections'] !== '' ? (int) $opt['min_selections'] : null;
            $maxSel = isset($opt['max_selections']) && $opt['max_selections'] !== '' ? (int) $opt['max_selections'] : null;
            $selectionCount = isset($opt['selections']) ? count($opt['selections']) : 0;
            if ($minSel !== null && $maxSel !== null && $minSel > $maxSel) {
                $maxSel = $minSel;
            }
            if ($maxSel !== null && $selectionCount > 0 && $maxSel > $selectionCount) {
                $maxSel = $selectionCount;
            }
            $option = ProductBundleOption::create([
                'product_id' => $product->id,
                'title' => [$locale => $title],
                'description' => is_string($description) && $description !== '' ? [$locale => $description] : null,
                'type' => $type,
                'required' => (bool) ($opt['required'] ?? false),
                'min_selections' => $minSel,
                'max_selections' => $maxSel,
                'position' => (int) ($opt['position'] ?? $pos),
            ]);

            $selections = $opt['selections'] ?? [];
            foreach ($selections as $spos => $sel) {
                $childProductId = (int) ($sel['product_id'] ?? 0);
                if ($childProductId <= 0 || $childProductId === $product->id) {
                    continue;
                }
                ProductBundleSelection::create([
                    'bundle_option_id' => $option->id,
                    'product_id' => $childProductId,
                    'qty' => max(1, (int) ($sel['qty'] ?? 1)),
                    'price_delta' => (float) ($sel['price_delta'] ?? 0),
                    'is_default' => (bool) ($sel['is_default'] ?? false),
                    'position' => (int) ($sel['position'] ?? $spos),
                ]);
            }
        }
    }
}
