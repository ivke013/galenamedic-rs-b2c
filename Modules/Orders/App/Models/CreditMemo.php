<?php

namespace Modules\Orders\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditMemo extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_VOIDED = 'voided';

    protected $fillable = [
        'order_id',
        'invoice_id',
        'number',
        'status',
        'issued_at',
        'voided_at',
        'subtotal',
        'total_vat',
        'discount_total',
        'shipping_refund',
        'total',
        'currency',
        'return_to_stock',
        'warehouse_id',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'voided_at' => 'datetime',
        'subtotal' => 'integer',
        'total_vat' => 'integer',
        'discount_total' => 'integer',
        'shipping_refund' => 'integer',
        'total' => 'integer',
        'return_to_stock' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CreditMemoItem::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\Modules\Inventory\App\Models\Warehouse::class);
    }
}
