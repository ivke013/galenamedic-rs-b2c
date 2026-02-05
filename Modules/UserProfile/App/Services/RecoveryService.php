<?php

namespace Modules\UserProfile\App\Services;

use Modules\UserManager\App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class RecoveryService
{
    /**
     * Šalje link za reset lozinke na email korisnika. Beleži u activity log (i pri uspehu i pri grešci).
     *
     * @return array{success: bool, message: string}
     */
    public function sendPasswordResetLink(User $user, string $ip): array
    {
        try {
            $status = Password::sendResetLink(['email' => $user->getEmailForPasswordReset()]);
        } catch (\Throwable $e) {
            Log::warning('Password reset link could not be sent.', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['ip' => $ip, 'error' => $e->getMessage()])
                ->log('requested password reset link');

            return [
                'success' => false,
                'message' => __('userprofile::userprofile.recovery.send_failed'),
            ];
        }

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip, 'status' => $status])
            ->log('requested password reset link');

        if ($status === Password::RESET_LINK_SENT) {
            return [
                'success' => true,
                'message' => __('userprofile::userprofile.recovery.reset_link_sent'),
            ];
        }

        return [
            'success' => false,
            'message' => __($status),
        ];
    }
}
