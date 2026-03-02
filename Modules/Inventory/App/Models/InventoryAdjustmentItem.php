<?php

namespace Modules\Inventory\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAdjustmentItem extends Model
{
    const TYPE_ADD = 'add';
    const TYPE_REMOVE = 'remove';

    protected $fillable = [
        'adjustment_id',
        'product_id',
        'product_variant_id',
        'sku',
        'qty',
        'type',
    ];

    protected $casts = [
        'qty' => 'integer',
    ];

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(InventoryAdjustment::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\Product::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\ProductVariant::class, 'product_variant_id');
    }
}
