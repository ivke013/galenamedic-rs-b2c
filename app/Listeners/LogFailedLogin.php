<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Request;

/**
 * LogFailedLogin - Loguje neuspešan pokušaj prijave u activity log.
 */
class LogFailedLogin
{
    /**
     * Handle the event.
     */
    public function handle(Failed $event): void
    {
        activity()
            ->useLog('auth')
            ->withProperties([
                'email' => $event->credentials['email'] ?? 'unknown',
                'ip' => Request::ip(),
            ])
            ->log('failed login attempt');
    }
}
