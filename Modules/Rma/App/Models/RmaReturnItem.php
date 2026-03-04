<?php

namespace Modules\Rma\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RmaReturnItem extends Model
{
    protected $fillable = [
        'rma_return_id',
        'order_item_id',
        'qty_requested',
        'qty_received',
    ];

    protected $casts = [
        'qty_requested' => 'integer',
        'qty_received' => 'integer',
    ];

    public function rmaReturn(): BelongsTo
    {
        return $this->belongsTo(RmaReturn::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(\Modules\Orders\App\Models\OrderItem::class);
    }
}
