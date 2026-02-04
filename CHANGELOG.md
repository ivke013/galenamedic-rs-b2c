# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- **UserProfile modul** – kostur modula za pregled korisničkog profila u admin panelu (Blade, rute, kontroleri).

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
