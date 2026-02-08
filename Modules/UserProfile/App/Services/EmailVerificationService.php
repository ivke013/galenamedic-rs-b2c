<?php

namespace Modules\UserProfile\App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\UserManager\App\Models\User;

class EmailVerificationService
{
    /**
     * Šalje verifikacioni email ponovo. Beleži u activity log (i pri uspehu i pri grešci).
     *
     * @return array{success: bool, message: string, already_verified?: bool}
     */
    public function resend(User $user, string $ip): array
    {
        if ($user->hasVerifiedEmail()) {
            return [
                'success' => true,
                'message' => __('userprofile::userprofile.email_verification.already_verified'),
                'already_verified' => true,
            ];
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::warning('Verification email could not be sent.', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
            $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
            activity()
                ->causedBy($actor)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['ip' => $ip, 'error' => $e->getMessage()])
                ->log('requested email verification resend');

            return [
                'success' => false,
                'message' => __('userprofile::userprofile.email_verification.send_failed'),
            ];
        }

        $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip])
            ->log('requested email verification resend');

        return [
            'success' => true,
            'message' => __('userprofile::userprofile.email_verification.sent'),
        ];
    }
}
