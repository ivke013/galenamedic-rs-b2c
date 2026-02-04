<?php

namespace Modules\Blog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * PostCategory Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - SEO optimizacija (slug, meta tags po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * 
 * @package Modules\Blog\App\Models
 */
class PostCategory extends Model
{
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'name', // JSON structure for translations
        'slug', // JSON structure for translations (slug per language)
        'description', // JSON structure for translations
        'meta_title', // JSON structure for translations
        'meta_description', // JSON structure for translations
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'name' => 'array',
        'slug' => 'array',
        'description' => 'array',
        'meta_title' => 'array',
        'meta_description' => 'array',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CMS); // Blog categories are part of CMS
    }

    /**
     * Get the posts for the category
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function posts()
    {
        return $this->belongsToMany(Post::class, 'post_category');
    }
}
