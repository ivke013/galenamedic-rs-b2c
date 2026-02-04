<?php

namespace Modules\Reviews\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Modules\Catalog\App\Models\Product;

/**
 * Review Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Ratings sistem (1-5 stars)
 * - Moderacija komentara (pending, approved, rejected)
 * - Integracija sa Product modelom
 * - ActivityLog ready (spatie/laravel-activitylog)
 * 
 * @package Modules\Reviews\App\Models
 */
class Review extends Model
{
    use LogsActivity;

    /**
     * Review statuses
     */
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id', // Product ID (foreign key)
        'customer_id', // Customer ID (nullable for guest reviews)
        'rating', // Rating (1-5)
        'title', // Review title
        'comment', // Review comment
        'status', // pending, approved, rejected
        'is_verified_purchase', // Whether customer purchased the product
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'rating' => 'integer',
        'is_verified_purchase' => 'boolean',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['product_id', 'customer_id', 'rating', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CATALOG); // Reviews are part of catalog
    }

    /**
     * Get the product that owns the review
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Check if review is approved
     * 
     * @return bool
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Check if review is pending
     * 
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
