<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * LocalizationSettings - Default language, enabled languages, fallback
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Admin UI localization (Laravel lang files) - zasebno od content translations
 * - Content translations (JSON structures) - za translatable content
 * - Storefront locale support
 * 
 * @package App\Settings
 */
class LocalizationSettings extends Settings
{
    // Storefront localization
    public string $default_language;
    public array $enabled_languages;
    public string $fallback_language;
    public bool $auto_detect_locale;

    // Admin UI localization (Laravel lang files)
    public string $admin_default_language; // Default UI language for admin panel
    public array $admin_enabled_languages; // Enabled UI languages for admin panel

    public static function group(): string
    {
        return 'localization';
    }
}
