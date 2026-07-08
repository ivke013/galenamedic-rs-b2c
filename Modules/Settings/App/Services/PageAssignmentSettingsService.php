<?php

namespace Modules\Settings\App\Services;

use App\Events\Settings\SettingsUpdated;
use App\Settings\PageAssignmentSettings;

class PageAssignmentSettingsService
{
    public function __construct(
        protected PageAssignmentSettings $settings
    ) {}

    public function getSettings(): PageAssignmentSettings
    {
        return $this->settings;
    }

    public function update(array $data): void
    {
        $keys = ['homepage_page_id', 'contact_page_id', 'about_page_id', 'blog_page_id'];
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                $val = $data[$key];
                $this->settings->$key = ($val !== '' && $val !== null) ? (int) $val : null;
            }
        }
        $this->settings->save();
        event(new SettingsUpdated('page_assignment', $data));
    }
}
