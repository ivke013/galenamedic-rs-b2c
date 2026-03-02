<?php

namespace Modules\Inventory\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    const TYPE_RECEIPT = 'receipt';
    const TYPE_SALE = 'sale';
    const TYPE_TRANSFER_IN = 'transfer_in';
    const TYPE_TRANSFER_OUT = 'transfer_out';
    const TYPE_ADJUSTMENT = 'adjustment';
    const TYPE_RETURN = 'return';

    public $timestamps = false;

    protected $fillable = [
        'warehouse_id',
        'product_id',
        'product_variant_id',
        'sku',
        'type',
        'qty',
        'reference_type',
        'reference_id',
        'meta',
        'user_id',
        'created_at',
    ];

    protected $casts = [
        'qty' => 'integer',
        'reference_id' => 'integer',
        'meta' => 'array',
        'created_at' => 'datetime',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class);
    }

    /**
     * Get URL to the document that caused this movement (order, transfer, replenishment, etc.).
     */
    public function getReferenceUrl(): ?string
    {
        if (!$this->reference_type || !$this->reference_id) {
            return null;
        }
        switch ($this->reference_type) {
            case \Modules\Orders\App\Models\Shipment::class:
                $shipment = \Modules\Orders\App\Models\Shipment::find($this->reference_id);
                return $shipment?->order ? route('orders.admin.show', $shipment->order) : null;
            case \Modules\Inventory\App\Models\InventoryTransfer::class:
                return route('inventory.admin.transfers.show', $this->reference_id);
            case \Modules\Inventory\App\Models\InventoryAdjustment::class:
                return route('inventory.admin.adjustments.index');
            case \Modules\Inventory\App\Models\InventoryReplenishmentOrder::class:
                return route('inventory.admin.replenishments.show', $this->reference_id);
            default:
                return null;
        }
    }

    /**
     * Get label for the reference document type.
     */
    public function getReferenceLabel(): string
    {
        if (!$this->reference_type || !$this->reference_id) {
            return '-';
        }
        $labels = [
            \Modules\Orders\App\Models\Shipment::class => 'Order',
            \Modules\Inventory\App\Models\InventoryTransfer::class => 'Transfer',
            \Modules\Inventory\App\Models\InventoryAdjustment::class => 'Adjustment',
            \Modules\Inventory\App\Models\InventoryReplenishmentOrder::class => 'Replenishment',
        ];
        return $labels[$this->reference_type] ?? 'Document';
    }
}
