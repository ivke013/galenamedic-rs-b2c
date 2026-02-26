<?php

namespace Modules\Reviews\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\App\Models\Product;
use Modules\Orders\App\Models\Order;
use Modules\Store\App\Models\Store;

class ReviewInvitation extends Model
{
    protected $table = 'review_invitations';

    protected $fillable = [
        'store_id',
        'order_id',
        'product_id',
        'email',
        'token_hash',
        'deliverable_at',
        'sent_at',
        'expires_at',
        'used_at',
        'resend_count',
    ];

    protected $casts = [
        'deliverable_at' => 'datetime',
        'sent_at' => 'datetime',
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'resend_count' => 'integer',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopePendingSend($query)
    {
        return $query->whereNull('sent_at');
    }

    public function scopeNotExpired($query)
    {
        return $query->where('expires_at', '>', now());
    }

    public function scopeNotUsed($query)
    {
        return $query->whereNull('used_at');
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }

    public function isSent(): bool
    {
        return $this->sent_at !== null;
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function statusLabel(): string
    {
        if ($this->used_at) {
            return 'used';
        }
        if ($this->expires_at->isPast()) {
            return 'expired';
        }
        return $this->sent_at ? 'sent' : 'pending';
    }
}
