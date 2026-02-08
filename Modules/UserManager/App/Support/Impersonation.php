<?php

namespace Modules\UserManager\App\Support;

use Illuminate\Http\Request;
use Modules\UserManager\App\Models\User;

/**
 * Pomoć za impersonaciju: pri prijavi admina "kao" drugog korisnika u sesiji se čuva originalni admin.
 * getEffectiveActor vraća tog originalnog admina (za provere dozvola i hijerarhije), inače trenutnog korisnika.
 */
class Impersonation
{
    /**
     * Pri impersonaciji vraća originalnog admina (za proveru dozvola i hijerarhije); inače ulogovanog korisnika.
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
