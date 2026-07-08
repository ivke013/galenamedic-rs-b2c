<?php

namespace Modules\Orders\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Order Model - Order sa statusima, customer snapshot, address snapshot
 *
 * ARHITEKTONSKI PRINCIPI:
 * - Order predstavlja porudžbinu sa statusima (pending, processing, shipped, delivered, cancelled)
 * - Order čuva snapshot customer i address podataka
 * - Order ne zavisi od kasnijih promena user profila
 * - Integracija sa MoneyService za totals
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

    const STATUS_RETURNED = 'returned';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'store_id',
        'customer_id',
        'order_number',
        'status',
        'customer',
        'billing_address',
        'shipping_address',
        'subtotal',
        'total_vat',
        'total',
        'shipping_cost',
        'currency',
        'payment_method',
        'payment_status',
        'shipment_status',
        'placed_at',
        'paid_at',
        'delivered_at',
        'shipping_method',
        'source',
        'on_hold',
        'archived_at',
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
        'placed_at' => 'datetime',
        'paid_at' => 'datetime',
        'delivered_at' => 'datetime',
        'archived_at' => 'datetime',
        'on_hold' => 'boolean',
    ];

    /**
     * Configure activity log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'payment_status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get the store that owns the order.
     */
    public function store()
    {
        return $this->belongsTo(\Modules\Store\App\Models\Store::class);
    }

    /**
     * Get the customer entity linked to the order (via customer_id FK).
     * Note: 'customer' attribute is the JSON snapshot; this relation is the linked Customer.
     */
    public function linkedCustomer()
    {
        return $this->belongsTo(\Modules\Customer\App\Models\Customer::class, 'customer_id');
    }

    /**
     * Get customer email for notifications (linked customer or snapshot).
     */
    public function getCustomerEmail(): ?string
    {
        $email = $this->relationLoaded('linkedCustomer') && $this->linkedCustomer
            ? $this->linkedCustomer->email
            : null;
        if (! $email && is_array($this->customer)) {
            $email = $this->customer['email'] ?? null;
        }

        return $email ? (string) $email : null;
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
     * Get order addresses (billing/shipping snapshot).
     */
    public function orderAddresses()
    {
        return $this->hasMany(OrderAddress::class);
    }

    /**
     * Get order status history (audit log).
     */
    public function orderStatusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at');
    }

    /**
     * Get invoices for the order.
     */
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get credit memos for the order.
     */
    public function creditMemos()
    {
        return $this->hasMany(CreditMemo::class);
    }

    /**
     * Get RMA returns for the order (Reklamacije).
     */
    public function rmaReturns()
    {
        return $this->hasMany(\Modules\Rma\App\Models\RmaReturn::class);
    }

    /**
     * Get shipments for the order.
     */
    public function shipments()
    {
        return $this->hasMany(Shipment::class);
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
     * Scope: exclude archived orders.
     */
    public function scopeNotArchived($query)
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Scope: only archived orders.
     */
    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Check if order can be cancelled
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING]);
    }

    /**
     * Get total shipping amount already refunded via issued credit memos.
     */
    public function getShippingRefundedAttribute(): int
    {
        return (int) $this->creditMemos()
            ->where('status', CreditMemo::STATUS_ISSUED)
            ->sum('shipping_refund');
    }

    /**
     * Get total amount refunded (credit memos + refunded payments).
     * Returns integer in smallest unit (minor).
     */
    public function getTotalRefundedAttribute(): int
    {
        $creditMemoTotal = $this->creditMemos()
            ->where('status', CreditMemo::STATUS_ISSUED)
            ->sum('total');

        $paymentRefunded = $this->payments()
            ->where('status', \Modules\Payments\App\Models\Payment::STATUS_REFUNDED)
            ->sum('amount');

        return (int) $creditMemoTotal + (int) $paymentRefunded;
    }

    /**
     * Get net amount after refunds (original total minus total refunded).
     * Returns integer in smallest unit (minor).
     */
    public function getNetAmountAttribute(): int
    {
        return max(0, (int) ($this->total ?? 0) - $this->total_refunded);
    }

    /**
     * Check if order has any refunds.
     */
    public function isRefunded(): bool
    {
        return $this->total_refunded > 0;
    }

    /**
     * Check if order is fully refunded (all payments refunded).
     */
    public function isFullyRefunded(): bool
    {
        return ($this->payment_status ?? '') === 'refunded';
    }
}
