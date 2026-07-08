<?php

namespace Modules\Orders\App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Orders\App\Models\CreditMemo;

class CreditMemoRefundMail extends Mailable
{
    use Queueable, SerializesModels;

    public ?string $commentHtml = null;

    public function __construct(
        public CreditMemo $creditMemo,
        public ?string $comment = null
    ) {
        $this->creditMemo->load(['order', 'items.orderItem']);
        if ($comment !== null && $comment !== '') {
            $this->commentHtml = nl2br(e($comment));
        }
    }

    public function envelope(): Envelope
    {
        $subject = __('orders::mail.subject_credit_memo_refund', [
            'number' => $this->creditMemo->number,
            'order_number' => $this->creditMemo->order->order_number ?? '',
        ], 'Credit Memo :number – Refund notification');

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'orders::mail.credit-memo-refund',
        );
    }
}
