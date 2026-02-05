<?php

namespace App\Listeners;

use Modules\UserManager\App\Models\UserSession;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Request;

class RemoveUserSessionOnLogout
{
    public function handle(Logout $event): void
    {
        if ($event->guard !== 'web') {
            return;
        }

        $sessionId = Request::session()->getId();
        if (! empty($sessionId)) {
            UserSession::where('user_id', $event->user->id)
                ->where('session_id', $sessionId)
                ->delete();
        }
    }
}
