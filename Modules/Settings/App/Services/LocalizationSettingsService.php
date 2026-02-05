<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\LocalizationSettings;

class LocalizationSettingsService
{
    public function __construct(
        protected LocalizationSettings $settings
    ) {}

    public function getSettings(): LocalizationSettings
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
        event(new SettingsUpdated('localization', $data));
    }
}
