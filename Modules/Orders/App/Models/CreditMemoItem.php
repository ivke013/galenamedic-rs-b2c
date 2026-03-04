<?php

namespace Modules\Orders\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditMemoItem extends Model
{
    protected $fillable = [
        'credit_memo_id',
        'order_item_id',
        'qty',
        'price',
        'vat_amount',
        'total',
    ];

    protected $casts = [
        'qty' => 'integer',
        'price' => 'integer',
        'vat_amount' => 'integer',
        'total' => 'integer',
    ];

    public function creditMemo(): BelongsTo
    {
        return $this->belongsTo(CreditMemo::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
