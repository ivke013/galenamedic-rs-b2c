<?php

namespace App\Events\Orders;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ShipmentCreated Event
 *
 * Emitted when a shipment is created for an order.
 */
class ShipmentCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $shipmentId
    ) {}
}
