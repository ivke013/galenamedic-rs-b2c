<?php

namespace Modules\Cms\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogTag extends Model
{
    protected $table = 'cms_blog_tags';

    protected $fillable = [
        'store_id',
        'name',
        'slug',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(\Modules\Store\App\Models\Store::class, 'store_id');
    }

    public function posts(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(BlogPost::class, 'cms_blog_post_tag', 'blog_tag_id', 'blog_post_id');
    }

    public static function forStore(?int $storeId): \Illuminate\Database\Eloquent\Builder
    {
        $query = static::query()->orderBy('name');
        if ($storeId !== null) {
            $query->where(function ($q) use ($storeId) {
                $q->where('store_id', $storeId)->orWhereNull('store_id');
            });
        }
        return $query;
    }
}
