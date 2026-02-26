<?php

namespace Modules\Reviews\App\Console;

use Illuminate\Console\Command;
use Modules\Reviews\App\Jobs\SendReviewInvitationEmail;
use Modules\Reviews\App\Models\ReviewInvitation;

class SendDueReviewInvitationsCommand extends Command
{
    protected $signature = 'reviews:send-due-invitations';

    protected $description = 'Send review invitation emails for invitations due (deliverable_at + delay days reached).';

    public function handle(): int
    {
        $delayDays = config('reviews.invitation_email_delay_days', 7);
        $dueDate = now()->subDays($delayDays)->endOfDay();

        $invitations = ReviewInvitation::query()
            ->pendingSend()
            ->notUsed()
            ->notExpired()
            ->where('deliverable_at', '<=', $dueDate)
            ->with(['product', 'store'])
            ->get();

        $count = 0;
        foreach ($invitations as $invitation) {
            SendReviewInvitationEmail::dispatch($invitation);
            $count++;
        }

        $this->info("Dispatched {$count} review invitation email(s).");

        return self::SUCCESS;
    }
}
