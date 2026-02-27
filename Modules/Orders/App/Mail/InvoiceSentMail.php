<?php

namespace Modules\Orders\App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Modules\Orders\App\Models\Invoice;

class InvoiceSentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invoice $invoice
    ) {
        $this->invoice->load(['order.items', 'items.orderItem']);
    }

    public function envelope(): Envelope
    {
        $subject = __('orders::mail.subject_invoice_sent', [
            'number' => $this->invoice->number,
            'order_number' => $this->invoice->order->order_number ?? '',
        ], 'Invoice :number');

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'orders::mail.invoice-sent',
        );
    }

    /**
     * Attach invoice PDF if available.
     */
    public function attachments(): array
    {
        $attachments = [];
        if ($this->invoice->pdf_path && Storage::disk('local')->exists($this->invoice->pdf_path)) {
            $fullPath = Storage::disk('local')->path($this->invoice->pdf_path);
            $attachments[] = Attachment::fromPath($fullPath)
                ->as('invoice-' . $this->invoice->number . '.pdf')
                ->withMime('application/pdf');
        }
        return $attachments;
    }
}
