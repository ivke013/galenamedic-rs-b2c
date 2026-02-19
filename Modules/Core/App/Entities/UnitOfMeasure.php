<?php

namespace Modules\Core\App\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Unit of Measure entity – merne jedinice (kg, g, lb, oz, etc.)
 */
class UnitOfMeasure extends Model
{
    protected $table = 'units_of_measure';

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'type',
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

    public function scopeWeight($query)
    {
        return $query->where('type', 'weight');
    }

    public function scopeSorted($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
