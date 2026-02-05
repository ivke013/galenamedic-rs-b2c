<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\PaymentSettings;

class PaymentSettingsService
{
    public function __construct(
        protected PaymentSettings $settings
    ) {}

    public function getSettings(): PaymentSettings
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
        event(new SettingsUpdated('payments', $data));
    }
}
