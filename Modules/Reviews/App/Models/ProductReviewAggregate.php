<?php

namespace Modules\Reviews\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;

class ProductReviewAggregate extends Model
{
    protected $table = 'product_review_aggregates';

    protected $fillable = [
        'store_id',
        'product_id',
        'reviews_count',
        'avg_rating',
        'rating_1_count',
        'rating_2_count',
        'rating_3_count',
        'rating_4_count',
        'rating_5_count',
        'last_calculated_at',
    ];

    protected $casts = [
        'reviews_count' => 'integer',
        'avg_rating' => 'decimal:2',
        'rating_1_count' => 'integer',
        'rating_2_count' => 'integer',
        'rating_3_count' => 'integer',
        'rating_4_count' => 'integer',
        'rating_5_count' => 'integer',
        'last_calculated_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
