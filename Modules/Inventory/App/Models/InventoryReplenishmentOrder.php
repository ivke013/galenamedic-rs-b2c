<?php

namespace Modules\Inventory\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryReplenishmentOrder extends Model
{
    const STATUS_DRAFT = 'draft';
    const STATUS_ORDERED = 'ordered';
    const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    const STATUS_RECEIVED = 'received';

    const SOURCE_MANUAL = 'manual';
    const SOURCE_AUTO = 'auto';

    protected $fillable = [
        'warehouse_id',
        'supplier_id',
        'source',
        'po_number',
        'status',
        'notes',
        'expected_date',
        'created_by',
        'ordered_by',
        'ordered_at',
        'received_at',
    ];

    protected $casts = [
        'ordered_at' => 'datetime',
        'received_at' => 'datetime',
        'expected_date' => 'date',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryReplenishmentOrderItem::class, 'replenishment_order_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'created_by');
    }

    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'ordered_by');
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }
}
