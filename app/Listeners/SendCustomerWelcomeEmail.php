<?php

namespace App\Listeners;

use App\Notifications\CustomerWelcomeNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Log;

class SendCustomerWelcomeEmail
{
    public function handle(Verified $event): void
    {
        try {
            $event->user->notify(new CustomerWelcomeNotification());
        } catch (\Throwable $e) {
            Log::warning('Customer welcome email could not be sent.', [
                'user_id' => $event->user->id,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
