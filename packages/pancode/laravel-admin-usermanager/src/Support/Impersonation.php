<?php

namespace PanCode\UserManager\Support;

use Illuminate\Http\Request;

class Impersonation
{
    public static function getEffectiveActor($currentUser, Request $request)
    {
        if (! $request->session()->has('impersonate:original_user_id')) {
            return $currentUser;
        }

        $userClass = config('usermanager.models.user');
        $originalId = $request->session()->get('impersonate:original_user_id');
        $original = $userClass::find($originalId);

        return $original ?? $currentUser;
    }
}
