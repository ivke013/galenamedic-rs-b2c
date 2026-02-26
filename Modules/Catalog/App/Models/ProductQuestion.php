<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Product Q&A – pitanja kupaca vezana za proizvod, odgovori admina/operatera.
 * Ne mešati sa Reviews ili FAQ.
 */
class ProductQuestion extends Model
{
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_ANSWERED = 'answered';
    const STATUS_HIDDEN = 'hidden';

    protected $fillable = [
        'product_id',
        'store_id',
        'user_id',
        'guest_name',
        'guest_email',
        'question_text',
        'answer_text',
        'answered_by',
        'status',
        'is_featured',
        'answered_at',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'answered_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(\Modules\Store\App\Models\Store::class, 'store_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'user_id');
    }

    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'answered_by');
    }

    public function scopeVisible($query)
    {
        return $query->whereIn('status', [self::STATUS_APPROVED, self::STATUS_ANSWERED])
            ->whereNotNull('answer_text');
    }

    public function scopeForStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    /**
     * Display name for public view (never show email).
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->user_id && $this->user) {
            return $this->user->name ?? (string) $this->guest_name;
        }
        return (string) ($this->guest_name ?? __('catalog::catalog.guest', [], 'Guest'));
    }
}
