<?php

namespace App\Events\Cart;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CartItemRemoved Event
 * 
 * Emituje se kada se proizvod ukloni iz korpe
 * 
 * @package App\Events\Cart
 */
class CartItemRemoved
{
    use Dispatchable, SerializesModels;

    /**
     * Product ID
     * 
     * @var int
     */
    public int $productId;

    /**
     * Create a new event instance.
     * 
     * @param int $productId Product ID
     */
    public function __construct(int $productId)
    {
        $this->productId = $productId;
    }
}
