<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\ShippingSettings;

class ShippingSettingsService
{
    public function __construct(
        protected ShippingSettings $settings
    ) {}

    public function getSettings(): ShippingSettings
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
        event(new SettingsUpdated('shipping', $data));
    }
}
