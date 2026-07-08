<?php

namespace Modules\Rma\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RmaReturn extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'order_id',
        'customer_id',
        'number',
        'status',
        'reason',
        'note',
        'created_by',
        'approved_at',
        'received_at',
        'credit_memo_id',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(\Modules\Orders\App\Models\Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(\Modules\Customer\App\Models\Customer::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RmaReturnItem::class);
    }

    public function creditMemo(): BelongsTo
    {
        return $this->belongsTo(\Modules\Orders\App\Models\CreditMemo::class);
    }
}
