# Changelog

All notable changes to this module will be documented in this file.

## [1.3.0] - 2026-02-10

### Added

- **UserFactory** in `Modules\UserManager\Database\Factories\UserFactory` – modul koristi sopstvenu factory
- **RoleFactory** u `Modules\UserManager\Database\Factories\RoleFactory` – za testiranje uloga
- **Bulk operacije** – delete selected, bulk disable, bulk enable, bulk assign role, bulk resend verification
  - Checkbox kolona u tabeli korisnika
  - Bulk toolbar sa dugmadima kada su redovi izabrani
  - Rute: `bulk-destroy`, `bulk-toggle-status`, `bulk-assign-role`, `bulk-resend-verification`
  - Provera hijerarhije (Super Admin se ne briše, Admin ne može dodeliti Admin/Super Admin)

### Changed

- **User model** – `newFactory()` sada koristi `Modules\UserManager\Database\Factories\UserFactory`
- Lang fajlovi – bulk prevodi (`bulk_disable`, `bulk_enable`, itd.) ostaju u upotrebi

---

## [1.2.0] - 2026-02-10

### Added

- **DefaultUsersSeeder** – pri kreiranju aplikacije:
  - Kreira tačno **jednog Super Admin** i **jednog Admin** korisnika (email/lozinka iz env ili config)
  - Kreira po jednog demo korisnika sa ulogama **Manager** i **User**
  - **Briše sve ostale korisnike** koji su imali ulogu Super Admin ili Admin (uklanja admine iz starog seeda)
- Config `usermanager.default_super_admin_email`, `default_admin_email`, itd. (env: `DEFAULT_SUPER_ADMIN_EMAIL`, …)
- **docs/SEEDING.md** – dokumentacija seeda i konfiguracije

### Changed

- **DatabaseSeeder** – poziva `DefaultUsersSeeder` umesto `AdminUserSeeder`
- Eksplicitno dokumentovano: **Admina može da kreira samo Super Admin**; Admin može da kreira samo niže uloge (Manager, User) i da menja samo njih; ne može da menja Admina ni Super Admina

### Removed

- **AdminUserSeeder** – zamenjen sa DefaultUsersSeeder (jedan Super Admin, jedan Admin, brisanje ostalih admina)

---

## [1.1.0] - 2026-02-10

### Added

- **Role Hierarchy System** – hijerarhija uloga (Super Admin > Admin > Manager > User):
  - `RoleHierarchyService` – nivo uloge, `canActOn`, `canDeleteUser`, `assignableRoleNames`, `filterAssignableRoles`
  - Config `role_hierarchy.php` – nivoi, kanonska imena uloga, zaštita Super Admina
  - Pravilo: ne možeš menjati korisnika koji ima ISTU ili VIŠU ulogu od tebe
  - Super Admin se nikada ne može obrisati iz UI-ja
- **Soft Delete** – `User` model koristi `SoftDeletes`; migracija `deleted_at` na `users` tabelu
- **Audit Log** – sve admin akcije nad korisnicima loguju se u Spatie Activity (log `usermanager`):
  - Kreiranje, izmena, brisanje korisnika
  - Omogućavanje / onemogućavanje korisnika
- **Proširen filter** – Role, Status, Email verifikacija (All / Verified / Not verified), Datum kreiranja (od–do); validacija datuma; badge indikator aktivnih filtera
- **Sortiranje** – po name, email, role, status, email_verified_at, last_login, created_at
- **View Activity** – link u akcijama koji vodi na audit log za tog korisnika
- **User Panel** – link u akcijama koji otvara User Profile overview za tog korisnika (isti sadržaj kao vlastiti profil)
- **admin/users/{user}** – redirect na puni User Profile sa tabovima (Pregled, Podešavanja, Aktivnost, Bezbednost)
- **RolesAndPermissionsSeeder** – nove uloge: Super Admin, Admin, Manager, User; legacy (admin, manager, customer) zadržane

### Changed

- **UserController** – provera hijerarhije pre edit, update, destroy, toggleStatus, sendResetLink, resendVerification
- **UserController** – filtrirane uloge u create/edit (samo uloge ispod nivoa trenutnog korisnika)
- **table_rows.blade.php** – sakrivanje Edit, Toggle, Reset, Resend, Delete za korisnike nad kojima nemaš ovlašćenja
- **Uklonjen bulk** – checkboxes, toolbar „X Selected”, bulk akcije (disable, enable, assign role, resend verification, delete)
- `config/config.php` – dodat `role_hierarchy` config

### Security

- Admin ne može editovati/obrisati Super Admina
- Admin ne može editovati drugog Admina (isti nivo)
- Manager ne može dodeliti Admin ili Super Admin ulogu
- Sve kritične akcije loguju se u activity_log

---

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
