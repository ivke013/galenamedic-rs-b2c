# Changelog

All notable changes to this module will be documented in this file.

## [Unreleased]

### Deprecated

- **AdminUpdateUserRequest** – izmena korisnika se radi isključivo preko UserProfile overview (Edit Profile modal); klasa ostaje za eventualnu API upotrebu.

## [1.6.0] - 2026-02-11

### Added

- **AuthorizeUserManagerPermission** middleware – centralizovana provera permissions sa Super Admin bypass
- **AdminStoreUserRequest** / **AdminUpdateUserRequest** – form requests za admin store/update korisnika
- **UserExportService** – export logika izvučena iz UserController (toCsv, toExcel, toPdf)
- **PermissionService** – `forgetCache`, `groupByPrefix`, `getGroupedForRoles`, `paginateWithFilters`, `getRoleNamesForFilter`
- **usermanager.permission** middleware alias – registrovano u UserManagerServiceProvider

### Changed

- **UserController** – koristi usermanager.permission middleware, AdminStoreUserRequest, AdminUpdateUserRequest, UserExportService
- **RoleController** – koristi usermanager.permission middleware, PermissionService umesto inline groupPermissionsByPrefix
- **PermissionController** – koristi usermanager.permission middleware, PermissionService za filtriranje i grupisano
- **UserManagerTestSetup** – konsolidovan: `seedRolesAndPermissions(array $extraPermissions = [])` zamenjuje seedAllPermissionsAndRoles
- **Permission cache** – sve `forgetCachedPermissions` pozive zamenjuje `PermissionService::forgetCache`
- **Prevodi** – uklonjeni bulk prevodi (bulk_disable, bulk_enable, itd.)

### Removed

- **Bulk operacije** – bulk-destroy, bulk-toggle-status, bulk-assign-role, bulk-resend-verification rute i metode
- **Bulk UI** – checkboxes, bulk toolbar iz users index
- **Bulk testovi** – AdminUsersTest bulk testovi
- **Bulk prevodi** – bulk_*, confirm_bulk_* iz lang fajlova

---

## [1.5.0] - 2026-02-10

### Added

- **Permissions CRUD** – puna administracija dozvola
  - Rute: `admin/permissions` (index, create, store, edit, update, destroy)
  - `PermissionController` sa index, create, store, edit, update, destroy
  - `StorePermissionRequest`, `UpdatePermissionRequest` – validacija
  - Index: tabela sa pretragom (q), paginacija (per_page=15), kolone: Permission name, Guard, Actions
  - Create/Edit stranice sa poljima: name, guard_name
  - Dozvole: `permissions.view`, `permissions.create`, `permissions.update`, `permissions.delete`
- **Meni** – stavka „Permissions“ / „Dozvole“ u User Management sekciji (vidljiva samo sa `permissions.view`)
- **AdminPermissionsCrudTest** – 18 feature testova za permissions CRUD

### Changed

- **RolesAndPermissionsSeeder** – dodate permissions.* dozvole; Admin dobija permissions.* po defaultu
- **UserManagerTestSetup** – dodate permissions.* u seedRolesAndPermissions i seedAllPermissionsAndRoles
- **permission_groups** – dodata grupa „permissions“
- **permission_labels** – dodate permissions (view, create, update, delete)

---

## [1.4.0] - 2026-02-10

### Added

- **Impersonation** – admin se može prijaviti kao drugi korisnik („Login as user” u akcijama)
  - Rute: `POST users/{user}/impersonate`, `POST users/leave-impersonation`
  - Bypass 2FA pri impersonaciji; original admin se čuva u sesiji
  - Banner „Leave impersonation” prikazuje se dok je impersonacija aktivna
- **2FA upravljanje iz admina** – uključivanje/isključivanje 2FA za korisnika
  - Rute: `POST users/{user}/two-factor/enable`, `POST users/{user}/two-factor/disable`
  - Linkovi u akcijama za svakog korisnika
- **Roles – tabela i paginacija** – uloge se prikazuju u tabeli umesto kartica
  - Paginacija na `admin/roles` (per_page=15)
  - Create/edit stranice (linkovi postoje, modal ostaje dostupan)
  - Kolone: Role name, Permissions count, Users count, Actions
- **UserManagerTestSetup** trait – `seedRolesAndPermissions`, `seedAllPermissionsAndRoles`, `createTestUsers` izvučeni u trait
- **StoreRoleRequest** i **UpdateRoleRequest** – form requests umesto `Validator::make()` u RoleController
- Unit testovi: impersonation, 2FA admin, roles paginacija, StoreRoleRequest, UpdateRoleRequest

### Changed

- **RoleController** – koristi StoreRoleRequest, UpdateRoleRequest; paginacija na index
- **AdminUsersTest, AdminRolesTest, AdminPermissionsTest** – koriste UserManagerTestSetup trait
- **roles/index.blade.php** – tabela umesto kartica, paginacija

---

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
