<?php

namespace App\Events\Orders;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderStatusChanged Event
 * 
 * Emituje se kada se status porudžbine promeni
 * 
 * @package App\Events\Orders
 */
class OrderStatusChanged
{
    use Dispatchable, SerializesModels;

    /**
     * Order ID
     * 
     * @var int
     */
    public int $orderId;

    /**
     * Old status
     * 
     * @var string
     */
    public string $oldStatus;

    /**
     * New status
     * 
     * @var string
     */
    public string $newStatus;

    /**
     * Create a new event instance.
     * 
     * @param int $orderId Order ID
     * @param string $oldStatus Old status
     * @param string $newStatus New status
     */
    public function __construct(int $orderId, string $oldStatus, string $newStatus)
    {
        $this->orderId = $orderId;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
    }
}
