<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\SEOSettings;

class SEOSettingsService
{
    public function __construct(
        protected SEOSettings $settings
    ) {}

    public function getSettings(): SEOSettings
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
        event(new SettingsUpdated('seo', $data));
    }
}
