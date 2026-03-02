<?php

namespace Modules\Inventory\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReplenishmentOrderItem extends Model
{
    protected $fillable = [
        'replenishment_order_id',
        'product_id',
        'product_variant_id',
        'sku',
        'qty',
        'received_qty',
        'reorder_point_at_creation',
        'on_hand_at_creation',
    ];

    protected $casts = [
        'qty' => 'integer',
        'received_qty' => 'integer',
        'reorder_point_at_creation' => 'integer',
        'on_hand_at_creation' => 'integer',
    ];

    public function getPendingQtyAttribute(): int
    {
        return max(0, ($this->qty ?? 0) - ($this->received_qty ?? 0));
    }

    public function replenishmentOrder(): BelongsTo
    {
        return $this->belongsTo(InventoryReplenishmentOrder::class, 'replenishment_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\Product::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\ProductVariant::class);
    }
}
