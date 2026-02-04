<?php

namespace App\Events\Checkout;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CheckoutFailed Event
 * 
 * Emituje se kada checkout proces ne uspe
 * 
 * @package App\Events\Checkout
 */
class CheckoutFailed
{
    use Dispatchable, SerializesModels;

    /**
     * Error message
     * 
     * @var string
     */
    public string $error;

    /**
     * Cart data
     * 
     * @var array
     */
    public array $cart;

    /**
     * Create a new event instance.
     * 
     * @param string $error Error message
     * @param array $cart Cart data
     */
    public function __construct(string $error, array $cart = [])
    {
        $this->error = $error;
        $this->cart = $cart;
    }
}
