<?php

namespace Modules\Reviews\App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Modules\Reviews\App\Mail\ReviewInvitationMail;
use Modules\Reviews\App\Models\ReviewInvitation;
use Illuminate\Support\Facades\Mail;

class SendReviewInvitationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ReviewInvitation $invitation
    ) {}

    public function handle(): void
    {
        $invitation = $this->invitation->fresh();
        if (!$invitation) {
            return;
        }
        if ($invitation->sent_at !== null) {
            return;
        }
        if ($invitation->used_at !== null || $invitation->expires_at->isPast()) {
            return;
        }

        $plainToken = Str::random(48);
        $invitation->token_hash = hash('sha256', $plainToken);
        $invitation->expires_at = now()->addDays(config('reviews.invitation_token_ttl_days', 14));
        $invitation->sent_at = now();
        $invitation->save();

        Mail::to($invitation->email)->queue(new ReviewInvitationMail($invitation, $plainToken));
    }
}
