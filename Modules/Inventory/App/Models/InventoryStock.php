<?php

namespace Modules\Inventory\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryStock extends Model
{
    protected $fillable = [
        'warehouse_id',
        'product_id',
        'product_variant_id',
        'sku',
        'on_hand',
        'reserved',
        'incoming',
        'min_qty',
        'reorder_point',
        'allow_backorder',
    ];

    protected $casts = [
        'on_hand' => 'integer',
        'reserved' => 'integer',
        'incoming' => 'integer',
        'min_qty' => 'integer',
        'reorder_point' => 'integer',
        'allow_backorder' => 'boolean',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\Product::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\ProductVariant::class, 'product_variant_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class, 'inventory_stock_id');
    }

    public function getAvailableAttribute(): int
    {
        return max(0, $this->on_hand - $this->reserved);
    }

    public function getInStockAttribute(): bool
    {
        return $this->available > 0 || $this->allow_backorder;
    }
}
