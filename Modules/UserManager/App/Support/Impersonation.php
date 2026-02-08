<?php

namespace Modules\UserManager\App\Support;

use Illuminate\Http\Request;
use Modules\UserManager\App\Models\User;

class Impersonation
{
    /**
     * When impersonating, returns the original admin for permission/authorization checks.
     * Otherwise returns the current authenticated user.
     */
    public static function getEffectiveActor(?User $currentUser, Request $request): ?User
    {
        if (! $request->session()->has('impersonate:original_user_id')) {
            return $currentUser;
        }

        $originalId = $request->session()->get('impersonate:original_user_id');
        $original = User::find($originalId);

        return $original instanceof User ? $original : $currentUser;
    }
}
