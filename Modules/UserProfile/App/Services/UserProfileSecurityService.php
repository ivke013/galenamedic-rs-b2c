<?php

namespace Modules\UserProfile\App\Services;

use Modules\UserManager\App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserProfileSecurityService
{
    /**
     * Menja lozinku: opciono odjavi ostale sesije, beleži u activity log, šalje notifikaciju ako je uključeno.
     */
    public function changePassword(User $user, string $newPassword, bool $logoutOtherSessions, string $currentPassword, string $ip): void
    {
        if ($logoutOtherSessions) {
            auth()->logoutOtherDevices($currentPassword);
        }

        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties([
                'logout_other_sessions' => $logoutOtherSessions,
                'ip' => $ip,
            ])
            ->log('changed password');

        if ($user->notify_on_password_change) {
            try {
                $user->notify(new PasswordChangedNotification());
            } catch (\Throwable $e) {
                Log::warning('Password change notification could not be sent.', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Uključi 2FA (Email OTP): postavlja two_factor_confirmed_at i beleži u activity log.
     */
    public function enableTwoFactor(User $user, string $ip): void
    {
        $user->two_factor_confirmed_at = now();
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip])
            ->log('enabled two factor authentication');
    }

    /**
     * Isključi 2FA i beleži u activity log.
     */
    public function disableTwoFactor(User $user, string $ip): void
    {
        $user->two_factor_confirmed_at = null;
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip])
            ->log('disabled two factor authentication');
    }
}
