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
