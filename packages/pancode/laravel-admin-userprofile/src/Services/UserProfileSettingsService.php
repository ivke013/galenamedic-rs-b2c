<?php

namespace PanCode\UserProfile\Services;

use PanCode\UserProfile\Support\UserProfileActivity;

class UserProfileSettingsService
{
    /**
     * @param object $user User model (notify_on_*, update())
     */
    public function updateNotifications(object $user, array $newValues): void
    {
        $old = [
            'notify_on_login' => $user->notify_on_login ?? false,
            'notify_on_failed_login' => $user->notify_on_failed_login ?? false,
            'notify_on_password_change' => $user->notify_on_password_change ?? false,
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
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['changes' => $changes])
                ->log('updated notification settings');
        }
    }

    /**
     * @param object $user User model (visibility_name, hide_email, analytics_cookies_consent, update())
     * @param array{visibility_name?: string|null, hide_email?: bool, analytics_cookies_consent?: bool} $newValues
     */
    public function updatePrivacy(object $user, array $newValues): void
    {
        $old = [
            'visibility_name' => $user->visibility_name ?? null,
            'hide_email' => $user->hide_email ?? false,
            'analytics_cookies_consent' => $user->analytics_cookies_consent ?? false,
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
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['changes' => $changes])
                ->log('updated privacy settings');
        }
    }

    /**
     * @param object $user User model (for activity causer)
     */
    public function recordThemeChange(object $user, string $theme): void
    {
        activity()
            ->causedBy($user)
            ->useLog('userprofile')
            ->withProperties(['theme' => $theme])
            ->log('changed theme to ' . $theme);
    }

    /**
     * @param object $user User model (backup_email, save())
     */
    public function updateBackupEmail(object $user, ?string $email, string $ip): void
    {
        $user->backup_email = $email ? trim($email) : null;
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip])
            ->log('updated backup email');
    }
}
