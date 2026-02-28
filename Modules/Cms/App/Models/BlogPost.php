<?php

namespace Modules\Cms\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BlogPost extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $table = 'cms_blog_posts';

    protected $fillable = [
        'store_id',
        'author_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'status',
        'publish_at',
        'unpublish_at',
        'meta_title',
        'meta_description',
        'meta_robots',
        'canonical_url',
        'og_title',
        'og_description',
        'og_image',
        'view_count',
    ];

    protected $casts = [
        'publish_at' => 'datetime',
        'unpublish_at' => 'datetime',
        'view_count' => 'integer',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(\Modules\Store\App\Models\Store::class, 'store_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'author_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(BlogCategory::class, 'cms_blog_post_category', 'blog_post_id', 'blog_category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class, 'cms_blog_post_tag', 'blog_post_id', 'blog_tag_id');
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
