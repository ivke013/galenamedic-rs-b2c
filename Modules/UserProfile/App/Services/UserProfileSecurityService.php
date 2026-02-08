<?php

namespace Modules\UserProfile\App\Services;

use Modules\UserManager\App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Servis za bezbednosne akcije: promena lozinke (activity log, notifikacija), uključivanje/isključivanje 2FA.
 */
class UserProfileSecurityService
{
    /**
     * Menja lozinku: opciono odjavi ostale sesije, beleži u activity log, šalje notifikaciju ako je uključeno.
     * Kada admin menja drugog korisnika (currentPassword null), logoutOtherSessions se obrađuje u kontroleru.
     */
    public function changePassword(User $user, string $newPassword, bool $logoutOtherSessions, ?string $currentPassword, string $ip): void
    {
        if ($logoutOtherSessions && $currentPassword !== null && $user->id === auth()->id()) {
            auth()->logoutOtherDevices($currentPassword);
        }

        $user->update(['password' => $newPassword]);

        $actor = Auth::user();
        activity()
            ->causedBy($actor instanceof User ? $actor : $user)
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

        $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
        activity()
            ->causedBy($actor)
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

        $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip])
            ->log('disabled two factor authentication');
    }
}
