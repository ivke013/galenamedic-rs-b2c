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

    public const REFUND_METHOD_ONLINE = 'online';

    public const REFUND_METHOD_OFFLINE = 'offline';

    public const REFUND_METHOD_STORE_CREDIT = 'store_credit';

    protected $fillable = [
        'order_id',
        'invoice_id',
        'rma_return_id',
        'number',
        'status',
        'issued_at',
        'voided_at',
        'subtotal',
        'total_vat',
        'discount_total',
        'shipping_refund',
        'adjustment_refund',
        'adjustment_fee',
        'comment',
        'refund_method',
        'send_email',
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
        'adjustment_refund' => 'integer',
        'adjustment_fee' => 'integer',
        'total' => 'integer',
        'return_to_stock' => 'boolean',
        'send_email' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function rmaReturn(): BelongsTo
    {
        return $this->belongsTo(\Modules\Rma\App\Models\RmaReturn::class, 'rma_return_id');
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
