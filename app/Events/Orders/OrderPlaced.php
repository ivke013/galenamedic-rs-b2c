<?php

namespace App\Events\Orders;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderPlaced Event
 * 
 * Emituje se kada se porudžbina kreira
 * 
 * @package App\Events\Orders
 */
class OrderPlaced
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
