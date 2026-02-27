<?php

namespace Modules\Orders\App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Orders\App\Models\Order;
use Modules\Payments\App\Models\Payment;

class PaymentReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public Payment $payment
    ) {
        $this->order->load(['items', 'store']);
        $this->payment->load('order');
    }

    public function envelope(): Envelope
    {
        $subject = __('orders::mail.subject_payment_received', ['number' => $this->order->order_number], 'Payment received');

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'orders::mail.payment-received',
        );
    }
}
