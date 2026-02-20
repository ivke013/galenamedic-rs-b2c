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
        'position' => 'integer',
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
