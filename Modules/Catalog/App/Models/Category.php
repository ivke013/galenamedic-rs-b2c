<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Category Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Hierarchical structure (parent-child relationship)
 * 
 * @package Modules\Catalog\App\Models
 */
class Category extends Model
{
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'name', // JSON structure for translations
        'description', // JSON structure for translations
        'slug', // JSON structure for translations (slug per language)
        'parent_id', // For hierarchical structure
        'status', // active, inactive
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
        'parent_id' => 'integer',
    ];

    /**
     * Configure activity log
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'status', 'parent_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get parent category
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Get child categories
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * Get products relationship
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function products()
    {
        // TODO: Define many-to-many relationship with Product model
        // return $this->belongsToMany(Product::class);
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
