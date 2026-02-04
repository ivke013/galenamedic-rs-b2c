<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Services\Core\MoneyService;

/**
 * ProductVariant Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - SKU varijante proizvoda
 * - MoneyService integracija (integer-based prices)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Varijante imaju svoje cene i SKU-ove
 * 
 * @package Modules\Catalog\App\Models
 */
class ProductVariant extends Model
{
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id', // Product ID (foreign key)
        'sku', // Variant SKU
        'name', // Variant name (e.g., "Red - Large")
        'price', // Integer in smallest unit (via MoneyService) - override product price
        'stock_quantity', // Stock quantity for this variant
        'attribute_values', // JSON structure for attribute values (e.g., {"color": "red", "size": "large"})
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'price' => 'integer',
        'stock_quantity' => 'integer',
        'attribute_values' => 'array',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['product_id', 'sku', 'name', 'price', 'stock_quantity'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CATALOG);
    }

    /**
     * Get the product that owns the variant
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
