<?php

namespace Modules\Inventory\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryAdjustment extends Model
{
    const STATUS_DRAFT = 'draft';
    const STATUS_APPLIED = 'applied';
    const STATUS_VOIDED = 'voided';

    protected $fillable = [
        'warehouse_id',
        'status',
        'reason',
        'created_by',
        'applied_at',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryAdjustmentItem::class, 'adjustment_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'created_by');
    }
}
