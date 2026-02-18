<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\App\Casts\TranslatableAttribute;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Brand Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - SEO optimizacija (slug, meta tags po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * 
 * @package Modules\Catalog\App\Models
 */
class Brand extends Model implements HasMedia
{
    use LogsActivity, InteractsWithMedia;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'name', // JSON structure for translations
        'slug', // JSON structure for translations (slug per language)
        'description', // JSON structure for translations
        'logo', // Logo file path or media ID
        'meta_title', // JSON structure for translations (SEO - override-able per language)
        'meta_description', // JSON structure for translations (SEO - override-able per language)
        'seo_data', // JSON structure for additional SEO data per language
        'status', // active, inactive
        'website_url', // link to brand's website
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'name' => TranslatableAttribute::class,
        'slug' => TranslatableAttribute::class,
        'description' => 'array',
        'meta_title' => 'array',
        'meta_description' => 'array',
        'seo_data' => 'array',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CATALOG);
    }

    /**
     * Get the products for the brand
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function products()
    {
        return $this->hasMany(Product::class);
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
        $description = $this->description[$locale] ?? $this->description[$fallbackLocale] ?? null;
        return $description;
    }

    /**
     * Get translatable description for current locale
     */
    public function getDescription(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        $fallback = config('app.fallback_locale', 'en');
        return $this->description[$locale] ?? $this->description[$fallback] ?? null;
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
}
