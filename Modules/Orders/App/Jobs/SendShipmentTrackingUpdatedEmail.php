<?php

namespace Modules\Orders\App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Orders\App\Mail\ShipmentTrackingUpdatedMail;
use Modules\Orders\App\Models\Shipment;

class SendShipmentTrackingUpdatedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Shipment $shipment
    ) {}

    public function handle(): void
    {
        if (!config('orders.emails.shipment_tracking_updated', false)) {
            return;
        }
        $shipment = $this->shipment->fresh(['order']);
        if (!$shipment || !$shipment->order) {
            return;
        }
        $email = $shipment->order->getCustomerEmail();
        if (!$email) {
            return;
        }
        try {
            Mail::to($email)->send(new ShipmentTrackingUpdatedMail($shipment));
        } catch (\Throwable $e) {
            Log::warning('Shipment tracking updated email could not be sent.', [
                'shipment_id' => $shipment->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
