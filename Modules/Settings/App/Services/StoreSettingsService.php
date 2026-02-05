<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\StoreSettings;

class StoreSettingsService
{
    public function __construct(
        protected StoreSettings $settings
    ) {}

    public function getSettings(): StoreSettings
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
        event(new SettingsUpdated('store', $data));
    }
}
