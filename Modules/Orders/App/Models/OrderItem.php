<?php

namespace Modules\Orders\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * OrderItem Model - Snapshot proizvoda u trenutku kupovine
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - OrderItem predstavlja snapshot proizvoda u trenutku kupovine
 * - OrderItem čuva: naziv proizvoda, cenu, PDV, količinu, ukupnu vrednost (snapshot)
 * - OrderItem je immutable snapshot - ne menja se ako se proizvod promeni kasnije
 * 
 * @package Modules\Orders\App\Models
 */
class OrderItem extends Model
{
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_name',
        'product_sku',
        'quantity',
        'qty_ordered',
        'qty_invoiced',
        'qty_shipped',
        'qty_refunded',
        'qty_credited',
        'price',
        'vat_rate',
        'vat_amount',
        'total',
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
        'qty_ordered' => 'integer',
        'qty_invoiced' => 'integer',
        'qty_shipped' => 'integer',
        'qty_refunded' => 'integer',
        'qty_credited' => 'integer',
        'price' => 'integer',
        'vat_rate' => 'integer',
        'vat_amount' => 'integer',
        'total' => 'integer',
    ];

    /**
     * Configure activity log
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['quantity'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get order relationship
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get product (for image display on show page).
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo|null
     */
    public function product()
    {
        return $this->belongsTo(\Modules\Catalog\App\Models\Product::class);
    }

    /**
     * Get effective qty_ordered (uses quantity if qty_ordered not set).
     */
    public function getQtyOrderedEffectiveAttribute(): int
    {
        return $this->qty_ordered > 0 ? $this->qty_ordered : $this->quantity;
    }

    /**
     * Get invoice items for this order item.
     */
    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Get shipment items for this order item.
     */
    public function shipmentItems()
    {
        return $this->hasMany(ShipmentItem::class);
    }
}
