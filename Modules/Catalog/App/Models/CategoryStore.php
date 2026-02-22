<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Modules\Store\App\Models\Store;

class CategoryStore extends Pivot
{
    protected $table = 'category_store';

    protected $casts = [
        'is_active' => 'boolean',
        'include_in_menu' => 'boolean',
        'include_in_sitemap' => 'boolean',
        'position' => 'integer',
        'seo_data' => 'array',
        'faq_items' => 'array',
        'is_anchor' => 'boolean',
        'subcategory_columns' => 'integer',
        'product_columns' => 'integer',
        'filterable_attribute_ids' => 'array',
        'gallery_media_ids' => 'array',
        'featured_product_ids' => 'array',
        'visible_from' => 'datetime',
        'visible_until' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
