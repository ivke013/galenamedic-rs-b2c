<?php

namespace App\Listeners;

use App\Notifications\CustomerWelcomeNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Log;

class SendRegistrationWelcomeEmail
{
    public function handle(Registered $event): void
    {
        try {
            $event->user->notify(new CustomerWelcomeNotification);
        } catch (\Throwable $e) {
            Log::warning('Registration welcome email could not be sent.', [
                'user_id' => $event->user->id,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
