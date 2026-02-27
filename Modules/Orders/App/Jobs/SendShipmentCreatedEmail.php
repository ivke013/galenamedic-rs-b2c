<?php

namespace Modules\Orders\App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\Orders\App\Mail\ShipmentCreatedMail;
use Modules\Orders\App\Models\Shipment;

class SendShipmentCreatedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Shipment $shipment
    ) {}

    public function handle(): void
    {
        $shipment = $this->shipment->fresh(['order']);
        if (!$shipment || !$shipment->order) {
            return;
        }
        $email = $shipment->order->getCustomerEmail();
        if (!$email) {
            return;
        }
        Mail::to($email)->queue(new ShipmentCreatedMail($shipment));
    }
}
