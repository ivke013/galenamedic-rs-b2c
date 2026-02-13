# Changelog

All notable changes to the Settings module will be documented in this file.

## [1.1.0] - 2026-02-05

### Removed

- **Prodavnica (Store) podešavanja** – uklonjena su iz Settings modula: StoreSettingsController, StoreSettingsService, UpdateStoreSettingsRequest, App\Settings\StoreSettings, rute, view, dozvole settings.store.*, prevodi (store, store_name, store_email, store_address, store_phone, currency, currency_symbol, tax_rate). Podešavanja prodavnice (ime, email, adresa, telefon, valuta, porez) se sada upravljaju kroz Store modul (multi-store entiteti).

## [1.0.0] - 2025-02-05

### Added

- Admin menu stavka "Settings" sa pod-stavkama: Overview, Localization, Theme, Notifications, Payments, SEO, Shipping
- Rute pod `/admin/settings` sa auth i permission middleware
- Servisi po tabu: LocalizationSettingsService, ThemeSettingsService, NotificationSettingsService, PaymentSettingsService, SEOSettingsService, ShippingSettingsService
- Form Request klase za validaciju: UpdateLocalizationSettingsRequest, UpdateThemeSettingsRequest, UpdateNotificationSettingsRequest, UpdatePaymentSettingsRequest, UpdateSEOSettingsRequest, UpdateShippingSettingsRequest
- Kontroleri refaktorisani na servise i request klase
- View-ovi za index (pregled) i za svaki tab (forme), nasleđuju admin layout
- Prevodi u modulu: `lang/en.php`, `lang/sr.php` (namespace `settings`)
- Feature test: SettingsIndexTest
- Dokumentacija: docs/SETTINGS_MODULE.md

### Changed

- Web rute modula prebačene na prefiks `admin` i middleware `auth` + `can:settings.{tab}.*`
