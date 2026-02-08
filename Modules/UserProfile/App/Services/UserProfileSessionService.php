<?php

namespace Modules\UserProfile\App\Services;

use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Models\UserSession;
use App\Services\UserSessionService as AppSessionService;
use Illuminate\Support\Facades\Auth;

/**
 * Servis za upravljanje sesijama korisnika na stranici profila: opoziv jedne sesije ili svih, activity log.
 */
class UserProfileSessionService
{
    public function __construct(
        protected AppSessionService $sessionService
    ) {}

    /**
     * Poništi jednu sesiju: invalidira u driveru, beleži u activity log, briše zapis.
     */
    public function revokeSession(User $user, int $sessionId, string $ip): void
    {
        $userSession = UserSession::where('id', $sessionId)->where('user_id', $user->id)->firstOrFail();

        $this->sessionService->invalidateSessionById($userSession->session_id);

        $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties([
                'session_id' => $userSession->session_id,
                'device_info' => $userSession->device_info,
                'ip_address' => $userSession->ip_address,
            ])
            ->log('revoked session');

        $userSession->delete();
    }

    /**
     * Poništi sve sesije korisnika: invalidira u driveru, briše zapise, beleži u activity log.
     * Ne odjavljuje trenutnog korisnika – to radi kontroler (logout, invalidate, regenerateToken).
     *
     * @return int broj poništenih sesija
     */
    public function revokeAllSessions(User $user): int
    {
        $userSessions = UserSession::where('user_id', $user->id)->get();
        $count = $userSessions->count();

        foreach ($userSessions as $us) {
            $this->sessionService->invalidateSessionById($us->session_id);
        }
        UserSession::where('user_id', $user->id)->delete();

        $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['count' => $count])
            ->log('revoked all sessions');

        return $count;
    }
}
