<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * ProductBundleSelection Model
 * 
 * Represents a product selection within a bundle option
 * 
 * @package Modules\Catalog\App\Models
 */
class ProductBundleSelection extends Model
{
    use LogsActivity;

    protected $fillable = [
        'bundle_option_id',
        'product_id',
        'qty',
        'price_delta',
        'is_default',
        'position',
    ];

    protected $casts = [
        'qty' => 'integer',
        'price_delta' => 'decimal:4',
        'is_default' => 'boolean',
        'position' => 'integer',
        'bundle_option_id' => 'integer',
        'product_id' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['bundle_option_id', 'product_id', 'qty', 'is_default', 'position'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get the bundle option that owns this selection
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function bundleOption()
    {
        return $this->belongsTo(ProductBundleOption::class, 'bundle_option_id');
    }

    /**
     * Get the product for this selection
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
