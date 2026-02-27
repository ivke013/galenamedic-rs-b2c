<?php

namespace Modules\Orders\App\Listeners;

use App\Events\Orders\ShipmentCreated;
use Modules\Orders\App\Jobs\SendShipmentCreatedEmail;
use Modules\Orders\App\Models\Shipment;

class SendShipmentCreatedEmailListener
{
    public function handle(ShipmentCreated $event): void
    {
        if (!config('orders.emails.shipment_created', true)) {
            return;
        }
        $shipment = Shipment::find($event->shipmentId);
        if (!$shipment) {
            return;
        }
        SendShipmentCreatedEmail::dispatch($shipment);
    }
}
