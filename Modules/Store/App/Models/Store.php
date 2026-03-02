<?php

namespace Modules\Store\App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Store model for multi-store support.
 */
class Store extends Model
{
    protected $fillable = [
        'name',
        'domain',
        'code',
        'email',
        'phone',
        'address',
        'city',
        'zip_code',
        'country',
        'currency',
        'currency_symbol',
        'timezone',
        'locale',
        'storefront_theme',
        'is_active',
        'is_default',
        'root_category_id',
        'default_warehouse_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'root_category_id' => 'integer',
        'default_warehouse_id' => 'integer',
    ];

    public function defaultWarehouse()
    {
        return $this->belongsTo(\Modules\Inventory\App\Models\Warehouse::class, 'default_warehouse_id');
    }

    public function warehouses()
    {
        return $this->hasMany(\Modules\Inventory\App\Models\Warehouse::class);
    }

    public function rootCategory()
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\Category::class, 'root_category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
}
