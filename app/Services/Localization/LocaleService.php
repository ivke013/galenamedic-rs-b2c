<?php

namespace App\Services\Localization;

use App\Settings\LocalizationSettings;
use Spatie\LaravelSettings\Exceptions\MissingSettings;

/**
 * LocaleService - Locale management
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Admin UI localization (Laravel lang files) - zasebno od content translations
 * - Content translations (JSON structures) - za translatable content
 * - Storefront locale support
 * 
 * @package App\Services\Localization
 */
class LocaleService
{
    /**
     * Učitaj LocalizationSettings ili vrati null ako nisu postavljeni (MissingSettings).
     */
    protected function getLocalizationSettings(): ?LocalizationSettings
    {
        try {
            return app(LocalizationSettings::class);
        } catch (MissingSettings $e) {
            return null;
        }
    }

    /**
     * Get default locale (for storefront)
     * 
     * @return string
     */
    public function getDefaultLocale(): string
    {
        $settings = $this->getLocalizationSettings();
        return $settings?->default_language ?? config('app.locale', 'en');
    }

    /**
     * Get enabled locales (for storefront)
     * 
     * @return array
     */
    public function getEnabledLocales(): array
    {
        $settings = $this->getLocalizationSettings();
        return $settings?->enabled_languages ?? [config('app.locale', 'en')];
    }

    /**
     * Get fallback locale
     * 
     * @return string
     */
    public function getFallbackLocale(): string
    {
        $settings = $this->getLocalizationSettings();
        return $settings?->fallback_language ?? config('app.fallback_locale', 'en');
    }

    /**
     * Check if locale is enabled (for storefront)
     * 
     * @param string $locale Locale code
     * @return bool
     */
    public function isLocaleEnabled(string $locale): bool
    {
        return in_array($locale, $this->getEnabledLocales());
    }

    /**
     * Get default admin UI language
     * 
     * ARHITEKTONSKI PRINCIPI:
     * - Admin UI localization koristi Laravel lang files
     * - Zasebno od content translations (JSON structures)
     * 
     * @return string
     */
    public function getAdminDefaultLanguage(): string
    {
        $settings = $this->getLocalizationSettings();
        return $settings?->admin_default_language ?? config('app.locale', 'en');
    }

    /**
     * Get enabled admin UI languages
     * 
     * @return array
     */
    public function getAdminEnabledLanguages(): array
    {
        $settings = $this->getLocalizationSettings();
        return $settings?->admin_enabled_languages ?? [config('app.locale', 'en')];
    }

    /**
     * Check if admin UI language is enabled
     * 
     * @param string $language Language code
     * @return bool
     */
    public function isAdminLanguageEnabled(string $language): bool
    {
        return in_array($language, $this->getAdminEnabledLanguages());
    }
}
