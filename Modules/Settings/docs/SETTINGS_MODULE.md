# Settings Module

Modul za centralizovano upravljanje podešavanjima aplikacije u admin panelu.

## Struktura

- **Kontroleri** – tanki, delegiraju na servise i Form Request validaciju
- **Servisi** – `StoreSettingsService`, `LocalizationSettingsService`, `ThemeSettingsService`, itd. – čitaju/čuvaju Spatie Laravel Settings
- **Request klase** – `UpdateStoreSettingsRequest`, `UpdateLocalizationSettingsRequest`, itd. – validacija i autorizacija po tabu
- **Rute** – sve pod prefiksom `/admin/settings`, middleware `web`, `auth`, i `can:settings.{tab}.*`

## Tabovi (menu stavke)

| Tab            | Permission           | Opis                          |
|----------------|----------------------|-------------------------------|
| Overview       | bilo koji settings.* | Pregled sa linkovima na tabove |
| Store          | settings.store.*     | Naziv, email, adresa, valuta, porez |
| Localization   | settings.localization.* | Jezici, locale, admin UI jezik |
| Theme          | settings.theme.*     | Teme, logo, boje              |
| Notifications  | settings.notifications.* | Email/SMS obaveštenja      |
| Payments       | settings.payments.*  | Stripe, PayPal, pouzeće       |
| SEO            | settings.seo.*       | Meta tagovi, sitemap, analytics |
| Shipping       | settings.shipping.*  | Dostava, kurirska API       |

## Jezici

Prevodi u `Modules/Settings/lang/en.php` i `lang/sr.php`. Namespace: `settings`, npr. `__('settings::store')`.

## Testovi

- `Modules/Settings/Tests/Unit/StoreSettingsServiceTest.php` – unit za StoreSettingsService
- `Modules/Settings/Tests/Feature/SettingsIndexTest.php` – feature za index i auth

Pokretanje: `php artisan test --testsuite=Settings`

## Changelog

Vidi [CHANGELOG.md](../CHANGELOG.md) u korenu modula.
