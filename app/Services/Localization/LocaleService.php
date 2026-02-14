<?php

namespace App\Services\Localization;

use App\Settings\LocalizationSettings;
use Spatie\LaravelSettings\Exceptions\MissingSettings;

/**
 * LocaleService - Admin UI language management.
 * Storefront localization (default_language, enabled_languages, fallback) belongs to Store module.
 */
class LocaleService
{
    protected function getLocalizationSettings(): ?LocalizationSettings
    {
        try {
            return app(LocalizationSettings::class);
        } catch (MissingSettings $e) {
            return null;
        }
    }

    /**
     * Get default locale (for storefront) – fallback to config. Store module owns storefront locale.
     */
    public function getDefaultLocale(): string
    {
        return config('app.locale', 'en');
    }

    /**
     * Get enabled locales (for storefront) – fallback to config. Store module owns storefront locale.
     */
    public function getEnabledLocales(): array
    {
        return config('localization.available_admin_languages', [config('app.locale', 'en')]);
    }

    /**
     * Get fallback locale – from config. Store module owns storefront locale.
     */
    public function getFallbackLocale(): string
    {
        return config('app.fallback_locale', 'en');
    }

    /**
     * Check if locale is enabled (for storefront).
     */
    public function isLocaleEnabled(string $locale): bool
    {
        return in_array($locale, $this->getEnabledLocales());
    }

    public function getAdminDefaultLanguage(): string
    {
        $settings = $this->getLocalizationSettings();
        return $settings?->admin_default_language ?? config('app.locale', 'en');
    }

    /**
     * Get enabled admin UI languages – from config (options for language switcher).
     */
    public function getAdminEnabledLanguages(): array
    {
        return config('localization.available_admin_languages', [config('app.locale', 'en')]);
    }

    public function isAdminLanguageEnabled(string $language): bool
    {
        return in_array($language, $this->getAdminEnabledLanguages());
    }
}
