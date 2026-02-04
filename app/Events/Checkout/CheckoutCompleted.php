<?php

namespace App\Events\Checkout;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CheckoutCompleted Event
 * 
 * Emituje se kada se checkout proces uspešno završi (order created)
 * 
 * @package App\Events\Checkout
 */
class CheckoutCompleted
{
    use Dispatchable, SerializesModels;

    /**
     * Order ID
     * 
     * @var int
     */
    public int $orderId;

    /**
     * Create a new event instance.
     * 
     * @param int $orderId Order ID
     */
    public function __construct(int $orderId)
    {
        $this->orderId = $orderId;
    }
}
