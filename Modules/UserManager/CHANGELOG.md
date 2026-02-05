# Changelog

All notable changes to this module will be documented in this file.

## [1.0.0] - 2026-02-10

### Added
- UserManager modul – skeleton
- User model prebačen iz `App\Models` u `Modules\UserManager\App\Models`
- UserSession model prebačen u modul
- Lista korisnika (users index) sa pretragom
- UserManagerService, UserController, StoreUserRequest, UpdateUserRequest
- Prevodi (en, sr) – usermanager.php
- Migracije – users, password_reset_tokens, user_sessions
- Dokumentacija – USERMANAGER_MODULE.md

### Changed
- `config/auth.php` – model korisnika pokazuje na UserManager\User
- `config/global-search.php` – User model
- `config/userprofile.php` – models override
- Svi reference na App\Models\User i App\Models\UserSession ažurirani
- UserFactory – model pokazuje na UserManager\User
