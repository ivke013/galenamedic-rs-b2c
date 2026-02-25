<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * ProductBundleOption Model
 * 
 * Represents a bundle option for a bundle product
 * 
 * @package Modules\Catalog\App\Models
 */
class ProductBundleOption extends Model
{
    use LogsActivity;

    protected $fillable = [
        'product_id',
        'title',
        'description',
        'type',
        'required',
        'min_selections',
        'max_selections',
        'position',
    ];

    protected $casts = [
        'title' => 'array',
        'description' => 'array',
        'required' => 'boolean',
        'min_selections' => 'integer',
        'max_selections' => 'integer',
        'position' => 'integer',
        'product_id' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['product_id', 'title', 'type', 'required', 'position'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get the product that owns this bundle option
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get bundle selections for this option
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function selections()
    {
        return $this->hasMany(ProductBundleSelection::class, 'bundle_option_id')->orderBy('position');
    }
}
