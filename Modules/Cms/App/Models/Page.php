<?php

namespace Modules\Cms\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Page Model - CMS stranice (translatable, ActivityLog ready)
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - SEO podrška po jeziku (slug, meta tags)
 * 
 * @package Modules\Cms\App\Models
 */
class Page extends Model
{
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'title', // JSON structure for translations
        'content', // JSON structure for translations
        'slug', // JSON structure for translations (slug per language)
        'status', // published, draft
        'meta_title', // JSON structure for translations
        'meta_description', // JSON structure for translations
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'title' => 'array',
        'content' => 'array',
        'slug' => 'array',
        'meta_title' => 'array',
        'meta_description' => 'array',
    ];

    /**
     * Configure activity log
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'slug', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get translatable title for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getTitle(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        return $this->title[$locale] ?? $this->title[config('app.fallback_locale', 'en')] ?? null;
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
