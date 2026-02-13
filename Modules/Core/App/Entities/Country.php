<?php

namespace Modules\Core\App\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Country entity – ISO 3166-1 countries shared across modules.
 */
class Country extends Model
{
    protected $table = 'countries';

    protected $fillable = [
        'code',
        'iso3',
        'name',
        'phone_code',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSorted($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
