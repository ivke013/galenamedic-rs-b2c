<?php

namespace Modules\Orders\App\Listeners;

use App\Events\Orders\ShipmentTrackingUpdated;
use Modules\Orders\App\Jobs\SendShipmentTrackingUpdatedEmail;
use Modules\Orders\App\Models\Shipment;

class SendShipmentTrackingEmailListener
{
    public function handle(ShipmentTrackingUpdated $event): void
    {
        if (!config('orders.emails.shipment_tracking_updated', false)) {
            return;
        }
        $shipment = Shipment::find($event->shipmentId);
        if (!$shipment) {
            return;
        }
        SendShipmentTrackingUpdatedEmail::dispatch($shipment);
    }
}
