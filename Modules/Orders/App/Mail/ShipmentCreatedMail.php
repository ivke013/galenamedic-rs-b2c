<?php

namespace Modules\Orders\App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Orders\App\Models\Shipment;

class ShipmentCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Shipment $shipment
    ) {
        $this->shipment->load(['order.items', 'order.store']);
    }

    public function envelope(): Envelope
    {
        $subject = __('orders::mail.subject_shipment_created', [
            'number' => $this->shipment->number,
            'order_number' => $this->shipment->order->order_number ?? '',
        ], 'Shipment :number');

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'orders::mail.shipment-created',
        );
    }
}
