<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * ThemeSettings - Aktivna tema, logo, favicon, brand colors
 * 
 * @package App\Settings
 */
class ThemeSettings extends Settings
{
    public string $active_theme;
    public string $storefront_theme;
    public string $admin_theme;
    public string $logo;
    public string $favicon;
    public string $primary_color;
    public string $secondary_color;

    public static function group(): string
    {
        return 'theme';
    }
}
