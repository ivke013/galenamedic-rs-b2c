# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- **UserManager – hijerarhija uloga** (v1.1.0):
  - Role hierarchy: Super Admin > Admin > Manager > User; pravilo „ne diraj jačeg od sebe”
  - Super Admin se ne može obrisati iz UI-ja; soft delete za ostale korisnike
  - Audit log za sve admin akcije (create, update, delete, toggle status)
  - Proširen filter (Role, Status, Email verifikacija, Datum kreiranja) i sortiranje
  - View Activity i User Panel linkovi u akcijama
  - `admin/users/{user}` redirect na puni User Profile sa tabovima
- **UserManager – seed i pravila** (v1.2.0):
  - DefaultUsersSeeder: jedan Super Admin, jedan Admin, po jedan Manager/User; briše sve ostale admine iz seeda
  - Admina može da kreira samo Super Admin; Admin može da kreira samo Manager/User i da menja samo njih (ne može da menja Admina ni Super Admina)
  - Dokumentacija: SEEDING.md, ažurirani ROLE_HIERARCHY.md i USERMANAGER_MODULE.md
- **UserProfile – view drugog korisnika (User Panel)**:
  - Admin može da otvori profil bilo kog korisnika – isti sadržaj kao vlastiti profil
  - View-only režim: obaveštenje „samo čitanje”, disabled forme u Podešavanja i Bezbednost
  - Svi tabovi vidljivi (Pregled, Podešavanja, Aktivnost, Bezbednost)
- **UserProfile modul** – admin stranica profila (`/admin/user-profile`) sa tabovima:
  - **Pregled**: avatar, ime, email, role, online/offline status, broj aktivnosti (7 dana), popunjenost profila, detalji iz baze; modal za izmenu profila (ime, prezime, email, adresa, JMBG, avatar, validacije).
  - **Podešavanja**: promena jezika i teme (light/dark), email notifikacije (prijava, neuspešan login, promena lozinke), privatnost i prikaz (vidljivost imena, sakrivanje emaila, analitika).
  - **Aktivnost**: timeline aktivnosti sa filterom (sve / bezbednost / profil / sistem) i datumima (Od–Do), AJAX učitavanje.
  - **Bezbednost**: aktivne sesije (lokacija, IP maskiran), opoziv pojedinačne ili svih sesija; promena lozinke (validacija, opcija „Odjavi me sa svih ostalih uređaja”); email verifikacija (status, ponovno slanje); **2FA (Email OTP)** – uključi/isključi, pri prijavi šalje se 6-cifreni kod na email; rezervni (backup) email za oporavak; poslednje bezbednosne aktivnosti sa filterom i paginacijom (AJAX).
- **Email notifikacije**: LoginNotification, FailedLoginNotification, PasswordChangedNotification – slanje na email u zavisnosti od podešavanja korisnika.
- **Forgot password po rezervnom emailu**: na stranici „Zaboravljena lozinka” prihvaća glavni ili rezervni email; link za reset šalje se na unetu adresu.
- **Feature testovi**: `tests/Feature/UserProfileOverviewTest.php` – pristup, podešavanja, aktivnost, bezbednost (sesije, lozinka, 2FA, security activities), izmena profila i validacije, rezervni email.

## [1.0.0] - 2024-02-XX

### Added

#### Admin Panel Base Implementation
- **Navigation Menu**: Extracted navigation menu into separate Blade partial (`themes/admin-default/views/partials/menu.blade.php`)
- **Asset Management**: Fixed CSS/JS asset paths by moving assets to `public/admin-default/assets/` directory
- **Header Toolbar**: 
  - Removed page title, breadcrumb, sort by, and impact level controls
  - Added user menu with sign out functionality
  - Integrated theme mode toggle (light/dark) in header toolbar
  - Added Activity Logs button that opens side drawer
  - Added language dropdown in header toolbar and user menu
- **Logo Customization**: Replaced default logo with custom `logo.png` with proper sizing
- **Footer Cleanup**: Removed footer menu and aside footer "Docs & Components" button

#### Localization System
- **Admin UI Language Switching**: 
  - Implemented language switching for admin panel UI (English/Serbian)
  - Added `LanguageController` for handling language switching
  - Created `SetAdminLanguage` middleware for setting admin UI language
  - Language preference stored in session and cookies
- **Language Files**: 
  - Added `lang/en/admin.php` for English translations
  - Added `lang/sr/admin.php` for Serbian translations
- **Localization Settings**: 
  - Extended `LocalizationSettings` with `admin_default_language` and `admin_enabled_languages` properties
  - Created `LocalizationSettingsSeeder` for initializing admin UI language settings
  - Updated `LocaleService` with methods for admin UI languages

#### Activity Logs
- **Activity Logs Drawer**: 
  - Implemented Activity Logs drawer that displays real-time data from `activity_log` table
  - Added `ActivityLogController` for fetching activity logs
  - Dynamic timeline display with icons based on activity type (created, updated, deleted, login)
  - Shows user information, timestamps, log names, and subject details
  - Empty state when no activities are found
  - Error handling for database queries

#### Controllers
- `app/Http/Controllers/ActivityLogController.php` - Controller for activity logs
- `app/Http/Controllers/LanguageController.php` - Controller for language switching

#### Middleware
- `app/Http/Middleware/SetAdminLanguage.php` - Middleware for setting admin UI language

#### Seeders
- `database/seeders/LocalizationSettingsSeeder.php` - Seeder for initializing localization settings

#### Routes
- Added route for language switching: `/admin/language/{language}`
- Added route for activity logs: `/admin/activity-logs`

### Changed
- Updated `app/Http/Kernel.php` to register `SetAdminLanguage` middleware
- Updated `app/Providers/AppServiceProvider.php` for localization support
- Updated `database/seeders/DatabaseSeeder.php` to include `LocalizationSettingsSeeder`
- Updated `routes/web.php` with new routes for language switching and activity logs
- Refactored `themes/admin-default/views/partials/header.blade.php` for new UI elements
- Refactored `themes/admin-default/views/layouts/app.blade.php` for Activity Logs drawer
- Updated asset paths in all Blade templates to use `asset('admin-default/assets/...')`

### Technical Details
- All assets moved from `themes/admin-default/assets/` to `public/admin-default/assets/` for proper serving
- Activity logs display last 20 activities sorted by date (newest first)
- Language switching uses session and cookies for persistence
- Activity log icons change based on activity description (created=green, updated=blue, deleted=red, login=green)

[Unreleased]: https://github.com/ivke013/B2C/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/ivke013/B2C/releases/tag/v1.0.0
