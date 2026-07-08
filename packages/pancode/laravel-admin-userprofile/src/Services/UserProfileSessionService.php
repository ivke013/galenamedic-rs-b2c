<?php

namespace PanCode\UserProfile\Services;

use PanCode\UserProfile\Contracts\SessionServiceContract;

class UserProfileSessionService
{
    public function __construct(
        protected SessionServiceContract $sessionService
    ) {}

    /**
     * Revoke one session: invalidate in driver, log activity, delete record.
     *
     * @param object $user User model (id)
     */
    public function revokeSession(object $user, int $sessionId, string $ip): void
    {
        $userSessionModel = app(config('userprofile.models.user_session'));
        $userSession = $userSessionModel::where('id', $sessionId)->where('user_id', $user->id)->firstOrFail();

        $this->sessionService->invalidateSessionById($userSession->session_id);

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties([
                'session_id' => $userSession->session_id,
                'device_info' => $userSession->device_info ?? null,
                'ip_address' => $userSession->ip_address ?? null,
            ])
            ->log('revoked session');

        $userSession->delete();
    }

    /**
     * Revoke all sessions for user. Caller must logout current user after.
     *
     * @param object $user User model (id)
     * @return int Number of revoked sessions
     */
    public function revokeAllSessions(object $user): int
    {
        $userSessionModel = app(config('userprofile.models.user_session'));
        $userSessions = $userSessionModel::where('user_id', $user->id)->get();
        $count = $userSessions->count();

        foreach ($userSessions as $us) {
            $this->sessionService->invalidateSessionById($us->session_id);
        }
        $userSessionModel::where('user_id', $user->id)->delete();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['count' => $count])
            ->log('revoked all sessions');

        return $count;
    }
}
