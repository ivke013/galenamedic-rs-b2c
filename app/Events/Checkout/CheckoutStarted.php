<?php

namespace App\Events\Checkout;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CheckoutStarted Event
 * 
 * Emituje se kada korisnik započne checkout proces
 * 
 * @package App\Events\Checkout
 */
class CheckoutStarted
{
    use Dispatchable, SerializesModels;

    /**
     * Cart data
     * 
     * @var array
     */
    public array $cart;

    /**
     * User ID (null for guest)
     * 
     * @var int|null
     */
    public ?int $userId;

    /**
     * Create a new event instance.
     * 
     * @param array $cart Cart data
     * @param int|null $userId User ID
     */
    public function __construct(array $cart, ?int $userId = null)
    {
        $this->cart = $cart;
        $this->userId = $userId;
    }
}
