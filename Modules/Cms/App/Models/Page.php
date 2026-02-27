<?php

namespace Modules\Cms\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Page Model - CMS pages with store fallback, SEO, revisions
 */
class Page extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $table = 'cms_pages';

    protected $fillable = [
        'store_id',
        'title',
        'slug',
        'status',
        'content',
        'template_key',
        'publish_at',
        'unpublish_at',
        'meta_title',
        'meta_description',
        'meta_robots',
        'canonical_url',
        'og_title',
        'og_description',
        'og_image_id',
    ];

    protected $casts = [
        'publish_at' => 'datetime',
        'unpublish_at' => 'datetime',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(\Modules\Store\App\Models\Store::class, 'store_id');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class, 'cms_page_id')->orderByDesc('created_at');
    }

    public function isPublished(): bool
    {
        if ($this->status !== self::STATUS_PUBLISHED) {
            return false;
        }
        $now = now();
        if ($this->publish_at && $this->publish_at->isAfter($now)) {
            return false;
        }
        if ($this->unpublish_at && $this->unpublish_at->isBefore($now)) {
            return false;
        }
        return true;
    }
}
