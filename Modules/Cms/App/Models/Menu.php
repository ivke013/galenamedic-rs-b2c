<?php

namespace Modules\Cms\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'cms_menus';

    protected $fillable = ['store_id', 'location', 'name', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(\Modules\Store\App\Models\Store::class, 'store_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'cms_menu_id')->orderBy('sort_order');
    }
}
