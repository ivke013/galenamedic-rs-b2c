<?php

namespace Modules\Promotions\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Services\Core\MoneyService;

/**
 * Coupon Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Coupon code sistem
 * - MoneyService integracija (integer-based prices)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Catalog nikad ne zna da postoji popust
 * 
 * @package Modules\Promotions\App\Models
 */
class Coupon extends Model
{
    use LogsActivity;

    /**
     * Coupon statuses
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_EXPIRED = 'expired';

    /**
     * Discount types
     */
    const DISCOUNT_TYPE_PERCENTAGE = 'percentage';
    const DISCOUNT_TYPE_FIXED = 'fixed';

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'code', // Unique coupon code
        'name',
        'description',
        'discount_type', // percentage, fixed
        'discount_value', // Integer in smallest unit (via MoneyService) for fixed, percentage (1-100) for percentage
        'status', // active, inactive, expired
        'starts_at',
        'ends_at',
        'usage_limit', // Maximum number of times coupon can be used (null = unlimited)
        'usage_count', // Current usage count
        'min_purchase_amount', // Minimum purchase amount in smallest unit (via MoneyService)
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'discount_value' => 'integer',
        'usage_limit' => 'integer',
        'usage_count' => 'integer',
        'min_purchase_amount' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'status', 'discount_type', 'discount_value', 'usage_count'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::SYSTEM); // Coupons are system-level
    }

    /**
     * Check if coupon is active
     * 
     * @return bool
     */
    public function isActive(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        if ($this->usage_limit && $this->usage_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    /**
     * Calculate discount amount
     * 
     * @param int $amount Amount in smallest unit (via MoneyService)
     * @return int Discount amount in smallest unit
     */
    public function calculateDiscount(int $amount): int
    {
        if ($this->discount_type === self::DISCOUNT_TYPE_PERCENTAGE) {
            return (int) round($amount * $this->discount_value / 100);
        }

        // Fixed discount
        return min($this->discount_value, $amount);
    }

    /**
     * Increment usage count
     * 
     * @return void
     */
    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }
}
