<?php

namespace App\Events\Orders;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ShipmentShipped Event
 *
 * Emitted when a shipment status is changed to shipped.
 * Used by Inventory module to consume reservations and decrement stock.
 */
class ShipmentShipped
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $shipmentId
    ) {}
}
