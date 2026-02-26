<?php

namespace Modules\Reviews\App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Reviews\App\Models\ReviewInvitation;

class ReviewInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ReviewInvitation $invitation,
        public string $plainToken
    ) {
        $this->invitation->load(['product', 'store']);
    }

    public function envelope(): Envelope
    {
        $productName = $this->invitation->product?->name ?? __('reviews::reviews.product');
        $subject = __('reviews::invitation.email_subject', ['product' => $productName], 'Leave a review for :product');

        return new Envelope(
            subject: $subject,
            replyTo: null,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'reviews::mail.review-invitation',
        );
    }
}
