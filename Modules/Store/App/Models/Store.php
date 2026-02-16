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
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
}
