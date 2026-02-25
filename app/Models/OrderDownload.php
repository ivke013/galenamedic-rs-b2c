<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\App\Models\ProductDownloadableLink;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;

/**
 * OrderDownload - Token for downloading a file after purchase
 * Generated when payment is marked paid; used for secure download endpoint.
 */
class OrderDownload extends Model
{
    protected $table = 'order_downloads';

    protected $fillable = [
        'order_id',
        'order_item_id',
        'product_downloadable_link_id',
        'user_id',
        'token',
        'expires_at',
        'download_count',
        'max_downloads',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'order_item_id' => 'integer',
        'product_downloadable_link_id' => 'integer',
        'user_id' => 'integer',
        'expires_at' => 'datetime',
        'download_count' => 'integer',
        'max_downloads' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function productDownloadableLink()
    {
        return $this->belongsTo(ProductDownloadableLink::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isLimitReached(): bool
    {
        if ($this->max_downloads === null) {
            return false;
        }
        return $this->download_count >= $this->max_downloads;
    }

    public function canDownload(): bool
    {
        return !$this->isExpired() && !$this->isLimitReached();
    }
}
