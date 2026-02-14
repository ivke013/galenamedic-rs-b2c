<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * LocalizationSettings - Admin default UI language.
 * Storefront localization (default_language, enabled_languages, fallback, etc.) belongs to Store module.
 */
class LocalizationSettings extends Settings
{
    public string $admin_default_language;

    public static function group(): string
    {
        return 'localization';
    }
}
