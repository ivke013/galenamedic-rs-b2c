<?php

namespace App\Events\Cart;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CartItemAdded Event
 * 
 * Emituje se kada se proizvod doda u korpu
 * 
 * @package App\Events\Cart
 */
class CartItemAdded
{
    use Dispatchable, SerializesModels;

    /**
     * Product ID
     * 
     * @var int
     */
    public int $productId;

    /**
     * Quantity
     * 
     * @var int
     */
    public int $quantity;

    /**
     * Create a new event instance.
     * 
     * @param int $productId Product ID
     * @param int $quantity Quantity
     */
    public function __construct(int $productId, int $quantity)
    {
        $this->productId = $productId;
        $this->quantity = $quantity;
    }
}
