<?php

namespace Modules\Catalog\App\Support;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Shared storefront inline-edit access (Admin + Super Admin only).
 */
final class StorefrontEditorAccess
{
    private const ROLES = ['Admin', 'Super Admin'];

    public static function userCanEdit(?Authenticatable $user): bool
    {
        if ($user === null) {
            return false;
        }

        return method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(self::ROLES);
    }
}
