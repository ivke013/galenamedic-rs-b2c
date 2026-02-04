<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * NotificationSettings - Email/SMS notifikacije konfiguracije
 * 
 * @package App\Settings
 */
class NotificationSettings extends Settings
{
    public bool $email_notifications_enabled;
    public string $email_from_address;
    public string $email_from_name;
    public bool $sms_notifications_enabled;
    public string $sms_provider;
    public string $sms_api_key;

    public static function group(): string
    {
        return 'notifications';
    }
}
