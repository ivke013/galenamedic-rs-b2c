<?php

namespace App\Listeners;

use Modules\UserManager\App\Models\User;
use App\Notifications\FailedLoginNotification;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

/**
 * LogFailedLogin - Loguje neuspešan pokušaj prijave u activity log i šalje email ako je podešeno.
 */
class LogFailedLogin
{
    /**
     * Handle the event.
     */
    public function handle(Failed $event): void
    {
        $email = $event->credentials['email'] ?? 'unknown';
        $ip = Request::ip();

        activity()
            ->useLog('auth')
            ->withProperties([
                'email' => $email,
                'ip' => $ip,
            ])
            ->log('failed login attempt');

        $user = User::query()->where('email', $email)->first();
        if ($user && ($user->notify_on_failed_login ?? false)) {
            try {
                $user->notify(new FailedLoginNotification($ip, now()->format('d.m.Y H:i')));
            } catch (\Throwable $e) {
                Log::warning('Failed login notification could not be sent.', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }
}
