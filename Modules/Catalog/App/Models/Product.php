<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Modules\Catalog\App\Casts\TranslatableAttribute;

/**
 * Product Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - MediaLibrary ready (spatie/laravel-medialibrary)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Integracija sa MoneyService za cene
 * 
 * @package Modules\Catalog\App\Models
 */
class Product extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    /**
     * Product Type Constants
     */
    const TYPE_SIMPLE = 'simple';
    const TYPE_CONFIGURABLE = 'configurable';
    const TYPE_GROUPED = 'grouped';
    const TYPE_VIRTUAL = 'virtual';
    const TYPE_BUNDLE = 'bundle';
    const TYPE_DOWNLOADABLE = 'downloadable';

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'name', // JSON structure for translations
        'description', // JSON structure for translations
        'slug', // JSON structure for translations (slug per language)
        'sku',
        'type', // Product type: simple, configurable, grouped, virtual, bundle, downloadable
        'parent_id', // Parent product ID (for configurable/grouped/bundle children)
        'price', // Integer in smallest unit (via MoneyService)
        'vat_rate', // VAT rate in percentage (e.g., 20 for 20%)
        'status', // active, inactive, draft
        'brand_id', // Brand ID (foreign key)
        'meta_title', // JSON structure for translations (SEO - override-able per language)
        'meta_description', // JSON structure for translations (SEO - override-able per language)
        'seo_data', // JSON structure for additional SEO data per language
        'enabled', // Enable/disable product
        'stock_status', // in_stock, out_of_stock, backorder
        'weight', // Product weight
        'visibility', // catalog_search, search, catalog, not_visible
        'short_description', // JSON structure for translations
        'country_of_manufacture', // Country code
        'meta_keywords', // JSON structure for translations
        'special_price', // Special price in smallest unit
        'unit_of_measure_id', // Unit of measure for weight
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'name' => TranslatableAttribute::class,
        'description' => 'array',
        'slug' => TranslatableAttribute::class,
        'meta_title' => 'array',
        'meta_description' => 'array',
        'seo_data' => 'array',
        'price' => 'integer',
        'vat_rate' => 'integer',
        'brand_id' => 'integer',
        'parent_id' => 'integer',
        'enabled' => 'boolean',
        'weight' => 'decimal:2',
        'short_description' => 'array',
        'meta_keywords' => 'array',
        'special_price' => 'integer',
    ];

    /**
     * Configure activity log
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'sku', 'price', 'status'])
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
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function children()
    {
        return $this->hasMany(Product::class, 'parent_id');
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
     * 
     * @return bool
     */
    public function isSimple(): bool
    {
        return $this->type === self::TYPE_SIMPLE;
    }

    /**
     * Check if product is configurable type
     * 
     * @return bool
     */
    public function isConfigurable(): bool
    {
        return $this->type === self::TYPE_CONFIGURABLE;
    }

    /**
     * Check if product is grouped type
     * 
     * @return bool
     */
    public function isGrouped(): bool
    {
        return $this->type === self::TYPE_GROUPED;
    }

    /**
     * Check if product is virtual type
     * 
     * @return bool
     */
    public function isVirtual(): bool
    {
        return $this->type === self::TYPE_VIRTUAL;
    }

    /**
     * Check if product is bundle type
     * 
     * @return bool
     */
    public function isBundle(): bool
    {
        return $this->type === self::TYPE_BUNDLE;
    }

    /**
     * Check if product is downloadable type
     * 
     * @return bool
     */
    public function isDownloadable(): bool
    {
        return $this->type === self::TYPE_DOWNLOADABLE;
    }

    /**
     * Check if product has parent
     * 
     * @return bool
     */
    public function hasParent(): bool
    {
        return !is_null($this->parent_id);
    }

    /**
     * Check if product has children
     * 
     * @return bool
     */
    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Get available product types
     * 
     * @return array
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
     * Get translatable name for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getName(?string $locale = null): ?string
    {
        if (!$this->name || !is_array($this->name)) {
            return null;
        }
        $locale = $locale ?? app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');
        return $this->name[$locale] ?? $this->name[$fallbackLocale] ?? null;
    }

    /**
     * Get SEO meta title for current locale (fallback to name if not set)
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getMetaTitle(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');
        
        // Try to get meta_title for current locale
        if (isset($this->meta_title[$locale]) && !empty($this->meta_title[$locale])) {
            return $this->meta_title[$locale];
        }
        
        // Try fallback locale
        if (isset($this->meta_title[$fallbackLocale]) && !empty($this->meta_title[$fallbackLocale])) {
            return $this->meta_title[$fallbackLocale];
        }
        
        // Fallback to name
        return $this->getName($locale);
    }

    /**
     * Get SEO meta description for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getMetaDescription(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');
        
        // Try to get meta_description for current locale
        if (isset($this->meta_description[$locale]) && !empty($this->meta_description[$locale])) {
            return $this->meta_description[$locale];
        }
        
        // Try fallback locale
        if (isset($this->meta_description[$fallbackLocale]) && !empty($this->meta_description[$fallbackLocale])) {
            return $this->meta_description[$fallbackLocale];
        }
        
        // Fallback to description
        return $this->getDescription($locale);
    }

    /**
     * Get SEO data for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return array
     */
    public function getSeoData(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');
        
        $seoData = $this->seo_data[$locale] ?? $this->seo_data[$fallbackLocale] ?? [];
        
        return array_merge([
            'meta_title' => $this->getMetaTitle($locale),
            'meta_description' => $this->getMetaDescription($locale),
        ], $seoData);
    }

    /**
     * Get translatable description for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getDescription(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        return $this->description[$locale] ?? $this->description[config('app.fallback_locale', 'en')] ?? null;
    }

    /**
     * Get translatable slug for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getSlug(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        return $this->slug[$locale] ?? $this->slug[config('app.fallback_locale', 'en')] ?? null;
    }

    /**
     * Get translatable short description for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getShortDescription(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');
        return $this->short_description[$locale] ?? $this->short_description[$fallbackLocale] ?? null;
    }
}
