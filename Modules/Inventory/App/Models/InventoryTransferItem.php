<?php

namespace Modules\Inventory\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryTransferItem extends Model
{
    protected $fillable = [
        'transfer_id',
        'product_id',
        'product_variant_id',
        'sku',
        'qty',
    ];

    protected $casts = [
        'qty' => 'integer',
    ];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(InventoryTransfer::class);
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
