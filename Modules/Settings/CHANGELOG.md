# Changelog

All notable changes to the Settings module will be documented in this file.

## [1.0.0] - 2025-02-05

### Added

- Admin menu stavka "Settings" sa pod-stavkama: Overview, Store, Localization, Theme, Notifications, Payments, SEO, Shipping
- Rute pod `/admin/settings` sa auth i permission middleware
- Servisi po tabu: StoreSettingsService, LocalizationSettingsService, ThemeSettingsService, NotificationSettingsService, PaymentSettingsService, SEOSettingsService, ShippingSettingsService
- Form Request klase za validaciju: UpdateStoreSettingsRequest, UpdateLocalizationSettingsRequest, UpdateThemeSettingsRequest, UpdateNotificationSettingsRequest, UpdatePaymentSettingsRequest, UpdateSEOSettingsRequest, UpdateShippingSettingsRequest
- Kontroleri refaktorisani na servise i request klase
- View-ovi za index (pregled) i za svaki tab (forme), nasleđuju admin layout
- Prevodi u modulu: `lang/en.php`, `lang/sr.php` (namespace `settings`)
- Unit test: StoreSettingsServiceTest
- Feature test: SettingsIndexTest
- Dokumentacija: docs/SETTINGS_MODULE.md

### Changed

- Web rute modula prebačene na prefiks `admin` i middleware `auth` + `can:settings.{tab}.*`
