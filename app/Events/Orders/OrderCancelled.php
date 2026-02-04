<?php

namespace App\Events\Orders;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderCancelled Event
 * 
 * Emituje se kada se porudžbina otkaže
 * 
 * @package App\Events\Orders
 */
class OrderCancelled
{
    use Dispatchable, SerializesModels;

    /**
     * Order ID
     * 
     * @var int
     */
    public int $orderId;

    /**
     * Reason for cancellation
     * 
     * @var string|null
     */
    public ?string $reason;

    /**
     * Create a new event instance.
     * 
     * @param int $orderId Order ID
     * @param string|null $reason Reason for cancellation
     */
    public function __construct(int $orderId, ?string $reason = null)
    {
        $this->orderId = $orderId;
        $this->reason = $reason;
    }
}
