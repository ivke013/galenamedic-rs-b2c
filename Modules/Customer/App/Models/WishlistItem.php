<?php

namespace Modules\Customer\App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\App\Models\Product;

class WishlistItem extends Model
{
    protected $table = 'customer_wishlist';

    protected $fillable = ['customer_id', 'product_id'];

    protected $casts = [
        'customer_id' => 'integer',
        'product_id' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
