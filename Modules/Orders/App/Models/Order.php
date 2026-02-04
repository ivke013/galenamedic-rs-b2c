<?php

namespace Modules\Orders\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Order Model - Order sa statusima, customer snapshot, address snapshot
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Order predstavlja porudžbinu sa statusima (pending, processing, shipped, delivered, cancelled)
 * - Order čuva snapshot customer i address podataka
 * - Order ne zavisi od kasnijih promena user profila
 * - Integracija sa MoneyService za totals
 * 
 * @package Modules\Orders\App\Models
 */
class Order extends Model
{
    use LogsActivity;

    /**
     * Order statuses
     */
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_SHIPPED = 'shipped';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'order_number',
        'status',
        'customer', // JSON snapshot of customer data
        'billing_address', // JSON snapshot of billing address
        'shipping_address', // JSON snapshot of shipping address
        'subtotal', // Integer in smallest unit
        'total_vat', // Integer in smallest unit
        'total', // Integer in smallest unit
        'shipping_cost', // Integer in smallest unit
        'payment_method',
        'payment_status',
        'shipping_method',
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'customer' => 'array',
        'billing_address' => 'array',
        'shipping_address' => 'array',
        'subtotal' => 'integer',
        'total_vat' => 'integer',
        'total' => 'integer',
        'shipping_cost' => 'integer',
    ];

    /**
     * Configure activity log
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'payment_status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get order items relationship
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get payments relationship
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function payments()
    {
        return $this->hasMany(\Modules\Payments\App\Models\Payment::class);
    }

    /**
     * Get the latest payment
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function latestPayment()
    {
        return $this->hasOne(\Modules\Payments\App\Models\Payment::class)->latestOfMany();
    }

    /**
     * Check if order can be cancelled
     * 
     * @return bool
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING]);
    }
}
