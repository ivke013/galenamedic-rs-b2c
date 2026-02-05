<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\NotificationSettings;

class NotificationSettingsService
{
    public function __construct(
        protected NotificationSettings $settings
    ) {}

    public function getSettings(): NotificationSettings
    {
        return $this->settings;
    }

    public function update(array $data): void
    {
        foreach ($data as $key => $value) {
            if (property_exists($this->settings, $key)) {
                $this->settings->$key = $value;
            }
        }
        $this->settings->save();
        event(new SettingsUpdated('notifications', $data));
    }
}
