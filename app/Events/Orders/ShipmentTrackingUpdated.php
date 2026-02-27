<?php

namespace App\Events\Orders;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ShipmentTrackingUpdated Event
 *
 * Emitted when shipment tracking number is updated.
 */
class ShipmentTrackingUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $shipmentId
    ) {}
}
