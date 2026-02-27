<?php

namespace Modules\Orders\App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Orders\App\Models\Order;

class OrderStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public ?string $noteHtml = null;

    public function __construct(
        public Order $order,
        public string $oldStatus,
        public string $newStatus,
        public ?string $note = null
    ) {
        $this->order->load(['items', 'store']);
        if ($note !== null && $note !== '') {
            $this->noteHtml = $this->linkifyUrls(nl2br(e($note), false));
        }
    }

    /**
     * Convert URLs in text to clickable links.
     */
    private function linkifyUrls(string $text): string
    {
        $pattern = '/(https?:\/\/[^\s<>"\'\)\]\[]+)/i';
        return preg_replace_callback($pattern, function (array $m): string {
            $url = $m[1];
            $safe = e($url);
            return '<a href="' . $safe . '" style="color:#0d9488;text-decoration:underline" target="_blank" rel="noopener noreferrer">' . $safe . '</a>';
        }, $text);
    }

    public function envelope(): Envelope
    {
        $subject = __('orders::mail.subject_status_changed', ['number' => $this->order->order_number], 'Order status update');

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'orders::mail.order-status-changed',
        );
    }
}
