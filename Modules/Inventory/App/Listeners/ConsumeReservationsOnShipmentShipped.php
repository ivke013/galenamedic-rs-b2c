<?php

namespace Modules\Inventory\App\Listeners;

use App\Events\Orders\ShipmentShipped;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Orders\App\Models\Shipment;

class ConsumeReservationsOnShipmentShipped
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function handle(ShipmentShipped $event): void
    {
        $shipment = Shipment::find($event->shipmentId);
        if (!$shipment) {
            return;
        }
        $this->inventoryService->consumeReservations($shipment);
    }
}
