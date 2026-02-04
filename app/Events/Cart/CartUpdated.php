<?php

namespace App\Events\Cart;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CartUpdated Event
 * 
 * Emituje se kada se korpa ažurira (dodavanje, uklanjanje, promena količine)
 * Pluginovi mogu slušati ovaj event za dodatne akcije
 * 
 * @package App\Events\Cart
 */
class CartUpdated
{
    use Dispatchable, SerializesModels;

    /**
     * Cart data
     * 
     * @var array
     */
    public array $cart;

    /**
     * Create a new event instance.
     * 
     * @param array $cart Cart data
     */
    public function __construct(array $cart)
    {
        $this->cart = $cart;
    }
}
