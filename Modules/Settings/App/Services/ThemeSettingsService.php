<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\ThemeSettings;

class ThemeSettingsService
{
    public function __construct(
        protected ThemeSettings $settings
    ) {}

    public function getSettings(): ThemeSettings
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
        event(new SettingsUpdated('theme', $data));
    }
}
