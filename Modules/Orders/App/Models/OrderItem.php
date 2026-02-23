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
        'product_id', // Reference to product (parent for configurable)
        'product_variant_id', // Reference to product variant (when configurable)
        'product_name', // Snapshot: product name at time of purchase
        'product_sku', // Snapshot: product SKU at time of purchase
        'quantity',
        'price', // Integer in smallest unit (snapshot)
        'vat_rate', // VAT rate in percentage (snapshot)
        'vat_amount', // Integer in smallest unit (snapshot)
        'total', // Integer in smallest unit (snapshot)
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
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
}
