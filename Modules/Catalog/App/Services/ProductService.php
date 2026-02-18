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

        $product = Product::create($data);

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

        $product->update($data);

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

        // Filter by status
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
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
}
