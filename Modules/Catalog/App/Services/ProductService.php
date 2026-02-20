<?php

namespace Modules\Catalog\App\Services;

use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Store\App\Models\Store;
use App\Services\Core\MoneyService;
use App\Events\Catalog\ProductCreated;
use App\Events\Catalog\ProductUpdated;
use App\Events\Catalog\ProductDeleted;
use Illuminate\Support\Str;

/**
 * ProductService - Business logika za proizvode
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Integracija sa MoneyService za cene
 * - Emituje evente: ProductCreated, ProductUpdated, ProductDeleted
 * - Translatable content handling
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

    /**
     * ProductService constructor
     * 
     * @param MoneyService $moneyService
     */
    public function __construct(MoneyService $moneyService)
    {
        $this->moneyService = $moneyService;
    }

    /**
     * Create a new product
     * 
     * @param array $data Product data
     * @return Product
     */
    public function create(array $data): Product
    {
        // Convert price to smallest unit if provided as decimal
        if (isset($data['price']) && !is_int($data['price'])) {
            $data['price'] = $this->moneyService->toSmallestUnit($data['price']);
        }
        
        // Convert special_price to smallest unit if provided as decimal
        if (isset($data['special_price']) && $data['special_price'] !== '' && !is_int($data['special_price'])) {
            $data['special_price'] = $this->moneyService->toSmallestUnit($data['special_price']);
        } elseif (isset($data['special_price']) && $data['special_price'] === '') {
            $data['special_price'] = null;
        }

        // Extract relationship data
        $storeIds = $data['store_ids'] ?? [];
        $categoryIds = $data['category_ids'] ?? [];
        $relatedProductIds = $data['related_product_ids'] ?? [];
        $upsellProductIds = $data['upsell_product_ids'] ?? [];
        $crosssellProductIds = $data['crosssell_product_ids'] ?? [];

        // Remove relationship data from product data
        unset($data['store_ids'], $data['category_ids'], $data['related_product_ids'], 
              $data['upsell_product_ids'], $data['crosssell_product_ids']);

        $product = Product::create($data);

        // Sync relationships
        if (!empty($storeIds)) {
            $this->syncStores($product, $storeIds);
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

        event(new ProductCreated($product->id));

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
        // Convert price to smallest unit if provided as decimal
        if (isset($data['price']) && !is_int($data['price'])) {
            $data['price'] = $this->moneyService->toSmallestUnit($data['price']);
        }
        
        // Convert special_price to smallest unit if provided as decimal
        if (isset($data['special_price']) && $data['special_price'] !== '' && !is_int($data['special_price'])) {
            $data['special_price'] = $this->moneyService->toSmallestUnit($data['special_price']);
        } elseif (isset($data['special_price']) && $data['special_price'] === '') {
            $data['special_price'] = null;
        }

        // Extract relationship data
        $storeIds = $data['store_ids'] ?? null;
        $categoryIds = $data['category_ids'] ?? null;
        $relatedProductIds = $data['related_product_ids'] ?? null;
        $upsellProductIds = $data['upsell_product_ids'] ?? null;
        $crosssellProductIds = $data['crosssell_product_ids'] ?? null;

        // Remove relationship data from product data
        unset($data['store_ids'], $data['category_ids'], $data['related_product_ids'], 
              $data['upsell_product_ids'], $data['crosssell_product_ids']);

        $product->update($data);

        // Sync relationships if provided
        if ($storeIds !== null) {
            $this->syncStores($product, $storeIds);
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

        event(new ProductUpdated($product->id));

        return $product;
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
        return $this->moneyService->format($product->price);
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
            $product->price,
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

        // Filter by price range
        if (isset($filters['price_min'])) {
            $query->where('price', '>=', $this->moneyService->toSmallestUnit($filters['price_min']));
        }
        if (isset($filters['price_max'])) {
            $query->where('price', '<=', $this->moneyService->toSmallestUnit($filters['price_max']));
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
        // If variant exists and has price, use variant price
        if ($variant && $variant->price) {
            return $variant->price;
        }

        // Otherwise use product base price
        return $product->price;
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
     * Check if slug is available for a given locale
     */
    public function isSlugAvailable(string $slug, string $locale, ?int $excludeProductId = null): bool
    {
        $slug = Str::slug($slug);
        if (!$slug) {
            return true;
        }

        $query = Product::whereRaw("JSON_EXTRACT(slug, '$.\"$locale\"') = ?", [$slug]);
        
        if ($excludeProductId) {
            $query->where('id', '!=', $excludeProductId);
        }

        return !$query->exists();
    }

    /**
     * Ensure unique slug for suggestion (adds number suffix if needed)
     */
    public function ensureUniqueSlugForSuggestion(string $base): string
    {
        $slug = Str::slug($base) ?: 'product';
        $locale = config('app.fallback_locale', 'en');
        
        if ($this->isSlugAvailable($slug, $locale)) {
            return $slug;
        }

        $counter = 1;
        do {
            $newSlug = $slug . '-' . $counter;
            $counter++;
        } while (!$this->isSlugAvailable($newSlug, $locale) && $counter < 1000);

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
}
