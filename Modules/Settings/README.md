# Settings Module

Modul za centralizovano upravljanje podešavanjima u admin panelu.

## Arhitektura

- **Kontroleri** – tanki, delegiraju na servise i Form Request validaciju
- **Servisi** – po jedan po tabu (StoreSettingsService, LocalizationSettingsService, itd.) – čitaju/čuvaju Spatie Laravel Settings i emituju `SettingsUpdated`
- **Request klase** – validacija i `authorize` (can: settings.{tab}.*) po tabu
- **Rute** – `/admin/settings`, middleware `web`, `auth`, i `can:settings.{tab}.*`

## Struktura

- `App/Http/Controllers/` – SettingsController (index), StoreSettingsController, LocalizationSettingsController, ThemeSettingsController, NotificationSettingsController, PaymentSettingsController, SEOSettingsController, ShippingSettingsController
- `App/Http/Requests/` – UpdateStoreSettingsRequest, UpdateLocalizationSettingsRequest, itd.
- `App/Services/` – StoreSettingsService, LocalizationSettingsService, ThemeSettingsService, NotificationSettingsService, PaymentSettingsService, SEOSettingsService, ShippingSettingsService
- `App/Http/Middleware/CheckSettingsPermission.php` – opciono za granularnu proveru po tabu
- `resources/views/` – index, store/index, localization/index, theme/index, notifications/index, payments/index, seo/index, shipping/index (svi nasleđuju `layouts.app` admin teme)
- `lang/en.php`, `lang/sr.php` – prevodi (namespace `settings`)
- `Tests/Unit/`, `Tests/Feature/` – unit i feature testovi
- `docs/SETTINGS_MODULE.md` – dokumentacija modula
- `CHANGELOG.md` – istorija izmena

## Permission scopes

- `settings.store.*` – Store settings
- `settings.localization.*` – Localization settings
- `settings.theme.*` – Theme settings
- `settings.notifications.*` – Notification settings
- `settings.payments.*` – Payment settings
- `settings.seo.*` – SEO settings
- `settings.shipping.*` – Shipping settings

## Eventi

- `App\Events\Settings\SettingsUpdated` – kada se settings ažuriraju (argumenti: group, settings array)

## Integracije

- **spatie/laravel-settings** – storage (Settings klase u `app/Settings/`)
- **Admin tema** – meni stavka Settings sa pod-stavkama u `themes/admin-default/views/partials/menu.blade.php`

## Testovi

```bash
php artisan test --testsuite=Settings
```

## Changelog

Vidi [CHANGELOG.md](CHANGELOG.md).
