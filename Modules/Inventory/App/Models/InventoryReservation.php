<?php

namespace Modules\Inventory\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReservation extends Model
{
    const STATUS_PENDING = 'pending';
    const STATUS_CONSUMED = 'consumed';
    const STATUS_RELEASED = 'released';

    protected $fillable = [
        'inventory_stock_id',
        'order_id',
        'order_item_id',
        'qty',
        'status',
        'expires_at',
    ];

    protected $casts = [
        'qty' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function inventoryStock(): BelongsTo
    {
        return $this->belongsTo(InventoryStock::class, 'inventory_stock_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(\Modules\Orders\App\Models\Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(\Modules\Orders\App\Models\OrderItem::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
