<?php

namespace PanCode\UserProfile\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserProfileSecurityService
{
    /**
     * @param object $user User model (update(), notify(), notify_on_password_change, id)
     */
    public function changePassword(object $user, string $newPassword, bool $logoutOtherSessions, string $currentPassword, string $ip): void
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

        $notificationClass = config('userprofile.password_changed_notification');
        if ($notificationClass && ($user->notify_on_password_change ?? false)) {
            try {
                $user->notify(new $notificationClass());
            } catch (\Throwable $e) {
                Log::warning('Password change notification could not be sent.', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * @param object $user User model (two_factor_confirmed_at, save())
     */
    public function enableTwoFactor(object $user, string $ip): void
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
     * @param object $user User model (two_factor_confirmed_at, save())
     */
    public function disableTwoFactor(object $user, string $ip): void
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
