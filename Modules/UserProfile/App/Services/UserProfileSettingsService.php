<?php

namespace Modules\UserProfile\App\Services;

use Illuminate\Support\Facades\Auth;
use Modules\UserManager\App\Models\User;
use Modules\UserProfile\App\Support\UserProfileActivity;

/**
 * Servis za podešavanja profila: email notifikacije, privatnost (vidljivost imena, sakrivanje emaila, analitika),
 * promena teme (activity log), rezervni email. Sve promene se beleže u activity log sa causer = onaj ko menja.
 */
class UserProfileSettingsService
{
    /** Ažurira notify_on_login, notify_on_failed_login, notify_on_password_change i loguje promene. */
    public function updateNotifications(User $user, array $newValues): void
    {
        $old = [
            'notify_on_login' => $user->notify_on_login,
            'notify_on_failed_login' => $user->notify_on_failed_login,
            'notify_on_password_change' => $user->notify_on_password_change,
        ];
        $labels = UserProfileActivity::notificationLabels();
        $changes = [];
        foreach (['notify_on_login', 'notify_on_failed_login', 'notify_on_password_change'] as $key) {
            if (($old[$key] ?? null) !== ($newValues[$key] ?? null)) {
                $changes[$key] = [
                    'label' => $labels[$key],
                    'from' => $old[$key] ?? false,
                    'to' => $newValues[$key] ?? false,
                ];
            }
        }
        $user->update($newValues);
        if ($changes !== []) {
            $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
            activity()
                ->causedBy($actor)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['changes' => $changes])
                ->log('updated notification settings');
        }
    }

    /** Ažurira visibility_name, hide_email, analytics_cookies_consent i loguje promene. */
    public function updatePrivacy(User $user, array $newValues): void
    {
        $old = [
            'visibility_name' => $user->visibility_name,
            'hide_email' => $user->hide_email,
            'analytics_cookies_consent' => $user->analytics_cookies_consent,
        ];
        $visibilityLabels = UserProfileActivity::visibilityLabels();
        $privacyLabels = UserProfileActivity::privacyChangeLabels();
        $changes = [];
        $newVisibility = $newValues['visibility_name'] ?? null;
        if (($old['visibility_name'] ?? null) !== $newVisibility) {
            $changes['visibility_name'] = [
                'label' => $privacyLabels['visibility_name'] ?? 'Ko vidi moje ime',
                'from' => $visibilityLabels[$old['visibility_name'] ?? ''] ?? '—',
                'to' => $visibilityLabels[$newVisibility ?? ''] ?? '—',
            ];
        }
        $newHideEmail = $newValues['hide_email'] ?? false;
        if (($old['hide_email'] ?? false) !== $newHideEmail) {
            $changes['hide_email'] = [
                'label' => $privacyLabels['hide_email'] ?? 'Sakrij email',
                'from' => $old['hide_email'] ? 'da' : 'ne',
                'to' => $newHideEmail ? 'da' : 'ne',
            ];
        }
        $newAnalytics = $newValues['analytics_cookies_consent'] ?? false;
        if (($old['analytics_cookies_consent'] ?? false) !== $newAnalytics) {
            $changes['analytics_cookies_consent'] = [
                'label' => $privacyLabels['analytics_cookies_consent'] ?? 'Analitika',
                'from' => $old['analytics_cookies_consent'] ? 'da' : 'ne',
                'to' => $newAnalytics ? 'da' : 'ne',
            ];
        }
        $user->update($newValues);
        if ($changes !== []) {
            $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
            activity()
                ->causedBy($actor)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['changes' => $changes])
                ->log('updated privacy settings');
        }
    }

    public function recordThemeChange(User $user, string $theme): void
    {
        activity()
            ->causedBy($user)
            ->useLog('userprofile')
            ->withProperties(['theme' => $theme])
            ->log('changed theme to ' . $theme);
    }

    /**
     * Ažurira rezervni (sekundarni) email za oporavak naloga i beleži u activity log.
     */
    public function updateBackupEmail(User $user, ?string $email, string $ip): void
    {
        $user->backup_email = $email ? trim($email) : null;
        $user->save();

        $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip])
            ->log('updated backup email');
    }
}
