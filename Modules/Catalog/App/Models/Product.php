<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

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
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'name', // JSON structure for translations
        'description', // JSON structure for translations
        'slug', // JSON structure for translations (slug per language)
        'sku',
        'price', // Integer in smallest unit (via MoneyService)
        'vat_rate', // VAT rate in percentage (e.g., 20 for 20%)
        'status', // active, inactive, draft
        'brand_id', // Brand ID (foreign key)
        'meta_title', // JSON structure for translations (SEO - override-able per language)
        'meta_description', // JSON structure for translations (SEO - override-able per language)
        'seo_data', // JSON structure for additional SEO data per language
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'slug' => 'array',
        'meta_title' => 'array',
        'meta_description' => 'array',
        'seo_data' => 'array',
        'price' => 'integer',
        'vat_rate' => 'integer',
        'brand_id' => 'integer',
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
     * Get translatable name for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getName(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        return $this->name[$locale] ?? $this->name[config('app.fallback_locale', 'en')] ?? null;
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
}
