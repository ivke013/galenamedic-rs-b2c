<?php

namespace Modules\UserProfile\App\Support;

/**
 * Konstante i pomoćne metode za UserProfile aktivnosti i labele.
 */
final class UserProfileActivity
{
    /** Opisi aktivnosti koji se tretiraju kao "security" u filteru i u security activity tabu. */
    public const SECURITY_DESCRIPTIONS = [
        'changed password',
        'failed password change',
        'changed email',
        'enabled two factor authentication',
        'disabled two factor authentication',
        'requested email verification resend',
        'email verified',
        'requested password reset link',
        'revoked session',
        'revoked all sessions',
    ];

    public static function securityDescriptions(): array
    {
        return self::SECURITY_DESCRIPTIONS;
    }

    /** Labele za visibility_name (za activity log). */
    public static function visibilityLabels(): array
    {
        return [
            'public' => __('userprofile::userprofile.settings.visibility_public'),
            'logged_in' => __('userprofile::userprofile.settings.visibility_logged_in'),
            'nobody' => __('userprofile::userprofile.settings.visibility_nobody'),
        ];
    }

    /** Labele za notifikacije (za activity log). */
    public static function notificationLabels(): array
    {
        return [
            'notify_on_login' => __('userprofile::userprofile.settings.notify_login'),
            'notify_on_failed_login' => __('userprofile::userprofile.settings.notify_failed_login'),
            'notify_on_password_change' => __('userprofile::userprofile.settings.notify_password_change'),
        ];
    }

    public static function privacyChangeLabels(): array
    {
        return [
            'visibility_name' => __('userprofile::userprofile.settings.visibility_name_label'),
            'hide_email' => __('userprofile::userprofile.settings.hide_email'),
            'analytics_cookies_consent' => __('userprofile::userprofile.settings.analytics_consent'),
        ];
    }
}
