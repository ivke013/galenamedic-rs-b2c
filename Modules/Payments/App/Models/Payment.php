<?php

namespace Modules\Payments\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Services\Core\MoneyService;

/**
 * Payment Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Payment entitet sa status lifecycle-om
 * - Order ↔ Payment relationship
 * - Status sync via events (OrderStatusChanged → Payment status update)
 * - MoneyService integracija (integer-based amounts)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * 
 * @package Modules\Payments\App\Models
 */
class Payment extends Model
{
    use LogsActivity;

    /**
     * Payment statuses
     */
    const STATUS_PENDING = 'pending';
    const STATUS_PAID = 'paid';
    const STATUS_FAILED = 'failed';
    const STATUS_REFUNDED = 'refunded';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id', // Order ID (foreign key to Orders module)
        'gateway', // Payment gateway name (e.g., 'stripe', 'cash_on_delivery')
        'status', // pending, paid, failed, refunded, cancelled
        'amount', // Integer in smallest unit (via MoneyService)
        'currency', // Currency code (e.g., 'USD', 'EUR', 'RSD')
        'transaction_id', // Gateway transaction ID
        'gateway_response', // JSON structure for gateway response data
        'paid_at', // Timestamp when payment was completed
        'failed_at', // Timestamp when payment failed
        'refunded_at', // Timestamp when payment was refunded
        'metadata', // JSON structure for additional payment metadata
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'integer',
        'gateway_response' => 'array',
        'metadata' => 'array',
        'paid_at' => 'datetime',
        'failed_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['order_id', 'gateway', 'status', 'amount', 'transaction_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::PAYMENTS);
    }

    /**
     * Get the order that owns the payment
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function order()
    {
        return $this->belongsTo(\Modules\Orders\App\Models\Order::class);
    }

    /**
     * Check if payment is pending
     * 
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if payment is paid
     * 
     * @return bool
     */
    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Check if payment is failed
     * 
     * @return bool
     */
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Check if payment is refunded
     * 
     * @return bool
     */
    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }

    /**
     * Check if payment is cancelled
     * 
     * @return bool
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Get formatted amount
     * 
     * @return string Formatted amount string
     */
    public function getFormattedAmount(): string
    {
        $moneyService = app(MoneyService::class);
        return $moneyService->format($this->amount, $this->currency);
    }

    /**
     * Update payment status (immutable - cannot go backwards)
     * 
     * @param string $newStatus New status
     * @param array $data Additional data (transaction_id, gateway_response, etc.)
     * @return bool
     */
    public function updateStatus(string $newStatus, array $data = []): bool
    {
        // Status transitions are immutable - cannot go backwards
        $allowedTransitions = [
            self::STATUS_PENDING => [self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_CANCELLED],
            self::STATUS_PAID => [self::STATUS_REFUNDED],
            self::STATUS_FAILED => [],
            self::STATUS_REFUNDED => [],
            self::STATUS_CANCELLED => [],
        ];

        if (!isset($allowedTransitions[$this->status]) || 
            !in_array($newStatus, $allowedTransitions[$this->status])) {
            return false;
        }

        $updateData = array_merge(['status' => $newStatus], $data);

        // Set timestamp based on status
        if ($newStatus === self::STATUS_PAID) {
            $updateData['paid_at'] = now();
        } elseif ($newStatus === self::STATUS_FAILED) {
            $updateData['failed_at'] = now();
        } elseif ($newStatus === self::STATUS_REFUNDED) {
            $updateData['refunded_at'] = now();
        }

        return $this->update($updateData);
    }
}
