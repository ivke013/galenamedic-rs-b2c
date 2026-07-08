<?php

namespace Modules\Catalog\App\Models;

use Modules\Catalog\App\Services\ProductDescriptionHtmlUrlService;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Product Model
 *
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - MediaLibrary ready (spatie/laravel-medialibrary)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Integracija sa MoneyService za cene
 *
 * Opis: description i short_description u bazi su MEDIUMTEXT i prihvataju HTML.
 * Na storefrontu prikazuj sa {!! $product->getDescription() !!} da se HTML renderuje.
 */
class Product extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    /**
     * Product Type Constants
     */
    const TYPE_SIMPLE = 'simple';

    const TYPE_CONFIGURABLE = 'configurable';

    /** URL path prefix for product in url_rewrite (request_path = PRODUCT_PATH_PREFIX . slug). */
    public const PRODUCT_PATH_PREFIX = 'product/';

    const SOURCE_MANUAL = 'manual';

    const SOURCE_SCRAPING = 'scraping';

    const SOURCE_CSV = 'csv';

    const SOURCE_API = 'api';

    const TYPE_GROUPED = 'grouped';

    const TYPE_VIRTUAL = 'virtual';

    const TYPE_BUNDLE = 'bundle';

    const TYPE_DOWNLOADABLE = 'downloadable';

    /** Availability: in stock / on request / out of stock */
    const AVAILABILITY_AVAILABLE = 'available';

    const AVAILABILITY_ON_REQUEST = 'on_request';

    const AVAILABILITY_UNAVAILABLE = 'unavailable';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sku',
        'type',
        'bundle_pricing_mode',
        'parent_id',
        'price',
        'vat_rate',
        'brand_id',
        'name',
        'description',
        'short_description',
        'meta_title',
        'meta_description',
        'seo_data',
        'enabled',
        'stock_status',
        'weight',
        'min_qty',
        'max_qty',
        'visibility',
        'country_of_manufacture',
        'meta_keywords',
        'special_price',
        'is_bestseller',
        'is_featured',
        'show_on_homepage',
        'unit_of_measure_id',
        'supplier_id',
        'supplier_sku',
        'supplier_product_url',
        'supplier_price',
        'supplier_price_updated_at',
        'supplier_last_scraped_at',
        'source',
        'manufacturer_code',
        'manufacturer_product_name',
        'download_limit',
        'download_expires_in_days',
        'download_requires_login',
        'availability',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'seo_data' => 'array',
        'price' => 'decimal:2',
        'vat_rate' => 'integer',
        'brand_id' => 'integer',
        'parent_id' => 'integer',
        'enabled' => 'boolean',
        'weight' => 'decimal:2',
        'min_qty' => 'integer',
        'max_qty' => 'integer',
        'meta_keywords' => 'array',
        'special_price' => 'decimal:2',
        'is_bestseller' => 'boolean',
        'is_featured' => 'boolean',
        'show_on_homepage' => 'boolean',
        'supplier_id' => 'integer',
        'supplier_price' => 'decimal:2',
        'supplier_price_updated_at' => 'datetime',
        'supplier_last_scraped_at' => 'datetime',
        'download_limit' => 'integer',
        'download_expires_in_days' => 'integer',
        'download_requires_login' => 'boolean',
    ];

    /**
     * Configure activity log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['sku', 'price', 'enabled'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get category relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'product_category')
            ->withPivot('position')
            ->orderBy('product_category.position');
    }

    /**
     * Get brand relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get attributes relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function attributes()
    {
        return $this->belongsToMany(Attribute::class, 'product_attribute')
            ->withPivot('value')
            ->withTimestamps();
    }

    /**
     * Get variants relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Get reviews relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function reviews()
    {
        return $this->hasMany(\Modules\Reviews\App\Models\Review::class);
    }

    /**
     * Get approved reviews relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function approvedReviews()
    {
        return $this->hasMany(\Modules\Reviews\App\Models\Review::class)
            ->where('status', \Modules\Reviews\App\Models\Review::STATUS_APPROVED);
    }

    /**
     * Get parent product relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function parent()
    {
        return $this->belongsTo(Product::class, 'parent_id');
    }

    /**
     * Get child products relationship (for configurable/grouped/bundle)
     * Legacy: variants stored as product rows.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function children()
    {
        return $this->hasMany(Product::class, 'parent_id');
    }

    /**
     * Get product variants (from product_variants table)
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function productVariants()
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    /**
     * Get product videos relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function videos()
    {
        return $this->hasMany(ProductVideo::class)->orderBy('position');
    }

    /**
     * Get configurable attributes relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function configurableAttributes()
    {
        return $this->belongsToMany(Attribute::class, 'product_configurable_attributes')
            ->withPivot('position')
            ->orderBy('product_configurable_attributes.position')
            ->withTimestamps();
    }

    /**
     * Get configurable child products relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function configurableChildren()
    {
        return $this->belongsToMany(Product::class, 'product_configurable_links', 'parent_id', 'child_id')
            ->withPivot('position')
            ->orderBy('product_configurable_links.position')
            ->withTimestamps();
    }

    /**
     * Get grouped products relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function groupedProducts()
    {
        return $this->belongsToMany(Product::class, 'product_grouped', 'parent_id', 'product_id')
            ->withPivot('position', 'qty')
            ->orderBy('product_grouped.position')
            ->withTimestamps();
    }

    /**
     * Get bundle options relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function bundleOptions()
    {
        return $this->hasMany(ProductBundleOption::class)->orderBy('position');
    }

    /**
     * Get downloadable links relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function downloadableLinks()
    {
        return $this->hasMany(ProductDownloadableLink::class)->orderBy('position');
    }

    /**
     * Get stores relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function stores()
    {
        return $this->belongsToMany(\Modules\Store\App\Models\Store::class, 'product_store')
            ->withTimestamps();
    }

    /**
     * Get related products relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function relatedProducts()
    {
        return $this->belongsToMany(Product::class, 'product_related', 'product_id', 'related_product_id')
            ->withPivot('position')
            ->orderBy('product_related.position')
            ->withTimestamps();
    }

    /**
     * Get inventory stocks for this product (across warehouses).
     */
    public function inventoryStocks()
    {
        return $this->hasMany(\Modules\Inventory\App\Models\InventoryStock::class);
    }

    /**
     * Get product Q&A questions (any status; for admin). Use repository for visible-only.
     */
    public function questions()
    {
        return $this->hasMany(ProductQuestion::class);
    }

    /**
     * Get up-sell products relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function upsellProducts()
    {
        return $this->belongsToMany(Product::class, 'product_upsell', 'product_id', 'upsell_product_id')
            ->withPivot('position')
            ->orderBy('product_upsell.position')
            ->withTimestamps();
    }

    /**
     * Get cross-sell products relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function crosssellProducts()
    {
        return $this->belongsToMany(Product::class, 'product_crosssell', 'product_id', 'crosssell_product_id')
            ->withPivot('position')
            ->orderBy('product_crosssell.position')
            ->withTimestamps();
    }

    /**
     * Get unit of measure relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function unitOfMeasure()
    {
        return $this->belongsTo(\Modules\Core\App\Entities\UnitOfMeasure::class);
    }

    /**
     * Check if product is simple type
     */
    public function isSimple(): bool
    {
        return $this->type === self::TYPE_SIMPLE;
    }

    /**
     * Check if product is configurable type
     */
    public function isConfigurable(): bool
    {
        return $this->type === self::TYPE_CONFIGURABLE;
    }

    /**
     * Check if product is grouped type
     */
    public function isGrouped(): bool
    {
        return $this->type === self::TYPE_GROUPED;
    }

    /**
     * Check if product is virtual type
     */
    public function isVirtual(): bool
    {
        return $this->type === self::TYPE_VIRTUAL;
    }

    /**
     * Check if product is bundle type
     */
    public function isBundle(): bool
    {
        return $this->type === self::TYPE_BUNDLE;
    }

    /**
     * Check if product is downloadable type
     */
    public function isDownloadable(): bool
    {
        return $this->type === self::TYPE_DOWNLOADABLE;
    }

    /**
     * Check if product has parent
     */
    public function hasParent(): bool
    {
        return ! is_null($this->parent_id);
    }

    /**
     * Check if product has children
     */
    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Get available product types
     */
    public static function getAvailableTypes(): array
    {
        return [
            self::TYPE_SIMPLE => 'Simple Product',
            self::TYPE_CONFIGURABLE => 'Configurable Product',
            self::TYPE_GROUPED => 'Grouped Product',
            self::TYPE_VIRTUAL => 'Virtual Product',
            self::TYPE_BUNDLE => 'Bundle Product',
            self::TYPE_DOWNLOADABLE => 'Downloadable Product',
        ];
    }

    /**
     * Get primary or first product image URL (collection: images).
     */
    public function getImageUrl(?string $conversion = ''): ?string
    {
        $primary = $this->getMedia('images')->first(fn ($m) => $m->getCustomProperty('is_primary'));
        $media = $primary ?? $this->getFirstMedia('images');

        return $media ? $media->getUrl($conversion) : null;
    }

    /**
     * Images for storefront gallery: primary first, then order_column and id.
     */
    public function getGalleryImages(): \Illuminate\Support\Collection
    {
        return $this->getMedia('images')
            ->sortBy(fn ($m) => [
                $m->getCustomProperty('is_primary') ? 0 : 1,
                (int) ($m->order_column ?? $m->id),
                (int) $m->id,
            ])
            ->values();
    }

    /**
     * Primary gallery media or first image.
     */
    public function getPrimaryImageMedia(): ?\Spatie\MediaLibrary\MediaCollections\Models\Media
    {
        return $this->getMedia('images')->first(fn ($m) => $m->getCustomProperty('is_primary'))
            ?? $this->getFirstMedia('images');
    }

    /**
     * Alt text for a product gallery image (custom property or product name fallback).
     */
    public function getMediaAlt(?\Spatie\MediaLibrary\MediaCollections\Models\Media $media = null): string
    {
        $media ??= $this->getPrimaryImageMedia();
        if (! $media) {
            return (string) ($this->getName() ?? '');
        }

        $alt = trim((string) $media->getCustomProperty('alt', ''));

        return $alt !== '' ? $alt : (string) ($this->getName() ?? '');
    }

    /**
     * Title attribute for a product gallery image.
     */
    public function getMediaTitle(?\Spatie\MediaLibrary\MediaCollections\Models\Media $media = null): string
    {
        $media ??= $this->getPrimaryImageMedia();
        if (! $media) {
            return '';
        }

        return trim((string) $media->getCustomProperty('title', ''));
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Get product slug from url_rewrite (stored per store).
     * If $storeId is null, returns slug from first rewrite found.
     */
    public function getSlug(?int $storeId = null): ?string
    {
        $query = UrlRewrite::where('entity_type', UrlRewrite::ENTITY_PRODUCT)
            ->where('entity_id', $this->id)
            ->where('redirect_type', UrlRewrite::REDIRECT_NONE);

        if ($storeId !== null) {
            $query->where('store_id', $storeId);
        }

        $requestPath = $query->value('request_path');
        if ($requestPath === null || $requestPath === '') {
            return null;
        }
        if (str_starts_with($requestPath, self::PRODUCT_PATH_PREFIX)) {
            return substr($requestPath, strlen(self::PRODUCT_PATH_PREFIX));
        }

        return $requestPath;
    }

    /**
     * Get storefront URL path from url_rewrite for the given store (or current store).
     * Falls back to product/{slug} or product/{id} if no rewrite exists.
     */
    public function getStorefrontPath(?int $storeId = null): ?string
    {
        $storeId = $storeId ?? (function_exists('currentStore') ? currentStore()?->id : null);
        if ($storeId) {
            $path = app(\Modules\Catalog\App\Services\UrlRewriteService::class)
                ->getPathForEntity(UrlRewrite::ENTITY_PRODUCT, (int) $this->id, $storeId);
            if ($path) {
                return $path;
            }
        }
        $slug = $this->getSlug($storeId);

        return self::PRODUCT_PATH_PREFIX.($slug ?: $this->id);
    }

    /**
     * Ispravi UTF-8 mojibake (tekst upisan kao Latin-1/Windows-1250 pa sačuvan kao UTF-8).
     * Zamjenjuje samo poznate mojibake uzorke da ne pokvari ispravan tekst.
     */
    protected static function fixUtf8Mojibake(?string $str): ?string
    {
        if ($str === null || $str === '') {
            return $str;
        }
        if (! mb_check_encoding($str, 'UTF-8')) {
            return $str;
        }
        $map = [
            'Å¾' => 'ž', 'Å¡' => 'š',
            'Ä‡' => 'ć', 'Ä†' => 'Ć', 'Ä' => 'č', 'Ä' => 'Č',
            'Ã' => 'đ', 'Ã' => 'Đ',
        ];
        foreach ($map as $bad => $good) {
            $str = str_replace($bad, $good, $str);
        }

        return $str;
    }

    public function getDescription(): ?string
    {
        return ProductDescriptionHtmlUrlService::resolveForDisplay(
            static::fixUtf8Mojibake($this->description)
        );
    }

    public function getShortDescription(): ?string
    {
        return ProductDescriptionHtmlUrlService::resolveForDisplay(
            static::fixUtf8Mojibake($this->short_description)
        );
    }

    public function getMetaTitle(): ?string
    {
        return $this->meta_title ?: $this->name;
    }

    public function getMetaDescription(): ?string
    {
        $desc = $this->meta_description ?: $this->description;

        return static::fixUtf8Mojibake($desc);
    }

    public function getSeoData(): array
    {
        return [
            'meta_title' => $this->getMetaTitle(),
            'meta_description' => $this->getMetaDescription(),
        ];
    }
}
