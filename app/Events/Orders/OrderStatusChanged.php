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
     * Optional note/message for customer (admin-entered)
     *
     * @var string|null
     */
    public ?string $note;

    /**
     * Create a new event instance.
     *
     * @param int $orderId Order ID
     * @param string $oldStatus Old status
     * @param string $newStatus New status
     * @param string|null $note Optional note to include in customer email
     */
    public function __construct(int $orderId, string $oldStatus, string $newStatus, ?string $note = null)
    {
        $this->orderId = $orderId;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
        $this->note = $note;
    }
}
