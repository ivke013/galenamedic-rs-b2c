<?php

namespace Modules\UserProfile\App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Modules\UserManager\App\Models\User;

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
            $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
            activity()
                ->causedBy($actor)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['ip' => $ip, 'error' => $e->getMessage()])
                ->log('requested password reset link');

            return [
                'success' => false,
                'message' => __('userprofile::userprofile.recovery.send_failed'),
            ];
        }

        $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
        activity()
            ->causedBy($actor)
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
