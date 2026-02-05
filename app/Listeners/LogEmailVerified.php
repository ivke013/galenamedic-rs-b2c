<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Request;

class LogEmailVerified
{
    public function handle(Verified $event): void
    {
        $user = $event->user;
        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => Request::ip()])
            ->log('email verified');
    }
}
