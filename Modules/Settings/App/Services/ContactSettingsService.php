<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\ContactSettings;

class ContactSettingsService
{
    public function __construct(
        protected ContactSettings $settings
    ) {}

    public function getSettings(): ContactSettings
    {
        return $this->settings;
    }

    public function update(array $data): void
    {
        foreach ($data as $key => $value) {
            if (property_exists($this->settings, $key)) {
                $this->settings->$key = $value ?: null;
            }
        }
        $this->settings->save();
        event(new SettingsUpdated('contact', $data));
    }
}
