<?php

namespace Modules\Orders\App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Orders\App\Models\Order;

class OrderCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public ?string $reason = null
    ) {
        $this->order->load(['items', 'store']);
    }

    public function envelope(): Envelope
    {
        $subject = __('orders::mail.subject_cancelled', ['number' => $this->order->order_number], 'Order cancelled');

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'orders::mail.order-cancelled',
        );
    }
}
