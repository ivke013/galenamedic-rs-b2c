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
        'include_brand_in_filters' => 'boolean',
        'filter_show_counts' => 'boolean',
        'show_filter_sidebar' => 'boolean',
        'show_subcategories_above_products' => 'boolean',
        'subcategories_above_heading' => 'string',
        'gallery_media_ids' => 'array',
        'featured_product_ids' => 'array',
        'featured_products_columns' => 'integer',
        'featured_products_heading' => 'string',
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
