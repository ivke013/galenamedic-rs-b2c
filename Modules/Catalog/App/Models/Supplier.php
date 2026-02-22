<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Supplier Model
 */
class Supplier extends Model
{
    protected $fillable = [
        'name',
        'code',
        'base_url',
        'notes',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
