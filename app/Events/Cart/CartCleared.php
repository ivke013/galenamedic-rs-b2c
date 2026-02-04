<?php

namespace App\Events\Cart;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CartCleared Event
 * 
 * Emituje se kada se korpa isprazni
 * 
 * @package App\Events\Cart
 */
class CartCleared
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct()
    {
        //
    }
}
