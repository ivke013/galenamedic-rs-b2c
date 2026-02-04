<?php

namespace Modules\Blog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Post Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - SEO optimizacija (slug, meta tags po jeziku)
 * - Categories i Tags relationships
 * - ActivityLog ready (spatie/laravel-activitylog)
 * 
 * @package Modules\Blog\App\Models
 */
class Post extends Model
{
    use LogsActivity;

    /**
     * Post statuses
     */
    const STATUS_DRAFT = 'draft';
    const STATUS_PUBLISHED = 'published';
    const STATUS_ARCHIVED = 'archived';

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'title', // JSON structure for translations
        'slug', // JSON structure for translations (slug per language)
        'excerpt', // JSON structure for translations
        'content', // JSON structure for translations
        'status', // draft, published, archived
        'published_at', // Publication date
        'meta_title', // JSON structure for translations
        'meta_description', // JSON structure for translations
        'author_id', // User ID who created the post
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'title' => 'array',
        'slug' => 'array',
        'excerpt' => 'array',
        'content' => 'array',
        'meta_title' => 'array',
        'meta_description' => 'array',
        'published_at' => 'datetime',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status', 'published_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CMS); // Blog posts are part of CMS
    }

    /**
     * Get the categories for the post
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function categories()
    {
        return $this->belongsToMany(PostCategory::class, 'post_category');
    }

    /**
     * Get the tags for the post
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function tags()
    {
        return $this->belongsToMany(PostTag::class, 'post_tag');
    }

    /**
     * Check if post is published
     * 
     * @return bool
     */
    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
