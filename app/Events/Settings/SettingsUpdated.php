<?php

namespace App\Events\Settings;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * SettingsUpdated Event
 * 
 * Emituje se kada se settings ažuriraju
 * 
 * @package App\Events\Settings
 */
class SettingsUpdated
{
    use Dispatchable, SerializesModels;

    /**
     * Settings group (store, payments, shipping, theme, seo, notifications, localization)
     * 
     * @var string
     */
    public string $group;

    /**
     * Updated settings data
     * 
     * @var array
     */
    public array $settings;

    /**
     * Create a new event instance.
     * 
     * @param string $group Settings group
     * @param array $settings Updated settings data
     */
    public function __construct(string $group, array $settings)
    {
        $this->group = $group;
        $this->settings = $settings;
    }
}
