# UserManager Module

Modul za upravljanje korisnicima u admin panelu sa hijerarhijom uloga, filterima, sortiranjem i audit logom.

## Funkcionalnosti

- **Lista korisnika** – prikaz svih korisnika (avatar, ime, email, uloge, status, email verifikacija, last login, datum kreiranja)
- **Hijerarhija uloga** – Super Admin > Admin > Manager > User; ne možeš menjati korisnika koji ima istu ili višu ulogu od tebe
- **Uloge (Roles)** – Spatie Laravel Permission; tabela sa paginacijom; create/edit stranice
- **Dozvole (Permissions)** – CRUD sa grupom, pretragom, filterom po ulozi
- **Impersonation** – admin se može prijaviti kao drugi korisnik
- **2FA upravljanje** – uključivanje/isključivanje 2FA iz admin panela
- **Pretraga** – po imenu, emailu, first_name, last_name
- **Filter** – Role, Status, Email verifikacija (All/Verified/Not verified), Datum kreiranja (od–do)
- **Sortiranje** – po name, email, role, status, email_verified_at, last_login, created_at
- **Soft delete** – brisanje korisnika koristi `deleted_at`; Super Admin se ne može obrisati iz UI-ja
- **Audit log** – sve admin akcije loguju se u Spatie Activity (log name: `usermanager`)

## Akcije nad korisnikom

| Akcija | Opis | Ograničenje hijerarhijom |
|--------|------|---------------------------|
| Pregled korisnika | Redirect na User Profile overview | – |
| Izmena korisnika | Edit forma (ime, email, status, uloga) | Samo ako actor nivo > target nivo |
| Pregled aktivnosti | Audit log za tog korisnika | Samo ako actor nivo > target nivo |
| Profil korisnika (User Panel) | User Profile overview za tog korisnika | Samo ako actor nivo > target nivo |
| Onemogući / Omogući | Toggle status | Samo ako actor nivo > target nivo |
| Reset lozinke | Send reset link | Samo ako actor nivo > target nivo |
| Resend verifikacija | Pošalji verifikacioni email | Samo ako actor nivo > target nivo |
| Obriši | Soft delete | Samo ako actor nivo > target nivo; **nikad za Super Admin** |

## Struktura

```
Modules/UserManager/
├── App/
│   ├── Http/
│   │   ├── Controllers/UserController.php, RoleController.php, PermissionController.php
│   │   ├── Middleware/AuthorizeUserManagerPermission.php
│   │   └── Requests/AdminStoreUserRequest.php, AdminUpdateUserRequest.php,
│   │       StoreRoleRequest.php, UpdateRoleRequest.php, StorePermissionRequest.php, UpdatePermissionRequest.php
│   ├── Models/User.php, UserSession.php
│   ├── Providers/UserManagerServiceProvider.php, RouteServiceProvider.php
│   └── Services/
│       ├── RoleHierarchyService.php
│       ├── UserManagerService.php
│       ├── UserExportService.php
│       └── PermissionService.php
├── config/config.php, role_hierarchy.php
├── Database/migrations/
├── resources/
│   ├── lang/ (en, sr)
│   ├── js/ (list.js, flash-toast.js, debounce.js)
│   └── views/users/, roles/, permissions/
├── routes/web.php
├── docs/USERMANAGER_MODULE.md, ROLE_HIERARCHY.md, SEEDING.md
├── CHANGELOG.md
└── README.md
```

## Rute

| Metoda | Ruta | Akcija |
|--------|------|--------|
| GET | `/admin/users` | Lista korisnika |
| GET | `/admin/users/create` | Kreiranje korisnika |
| POST | `/admin/users` | Store korisnika |
| GET | `/admin/users/{user}` | Redirect na User Profile overview |
| GET | `/admin/users/{user}/edit` | Edit forma |
| PUT/PATCH | `/admin/users/{user}` | Update korisnika |
| DELETE | `/admin/users/{user}` | Soft delete korisnika |
| GET | `/admin/users/{user}/activity` | Audit log za tog korisnika |
| POST | `/admin/users/{user}/toggle-status` | Toggle status |
| POST | `/admin/users/{user}/reset-password` | Send reset link |
| POST | `/admin/users/{user}/resend-verification` | Resend verifikacioni email |
| GET/POST | `/admin/users/{user}/impersonate` | Impersonate / potvrda |
| POST | `/admin/users/leave-impersonation` | Prekini impersonaciju |
| POST | `/admin/users/{user}/two-factor/enable` | Uključi 2FA |
| POST | `/admin/users/{user}/two-factor/disable` | Isključi 2FA |
| GET | `/admin/users/export` | Export (Excel, CSV, PDF) |
| GET | `/admin/roles` | Lista uloga |
| GET | `/admin/permissions` | Lista dozvola |

## Konfiguracija

- `config/auth.php` – model korisnika pokazuje na `Modules\UserManager\App\Models\User`
- `config/userprofile.php` – models.user i models.user_session
- `config/global-search.php` – pretraga korisnika
- `Modules/UserManager/config/role_hierarchy.php` – hijerarhija uloga (v. [ROLE_HIERARCHY.md](ROLE_HIERARCHY.md))

## Migracije

- `users` tabela (uključujući `deleted_at` za soft delete)
- `password_reset_tokens`
- `user_sessions`

## Pravila kreiranja korisnika

- **Admina može da kreira samo Super Admin.** Običan Admin u formi za kreiranje vidi samo uloge Manager i User; ne može da dodeli ulogu Admin.
- **Admin ne može da menja Admina ni Super Admina** – u listi su akcije (Edit, Toggle, Delete, itd.) sakrivene za korisnike sa istom ili višom ulogom.

## Dokumentacija

- **[ROLE_HIERARCHY.md](ROLE_HIERARCHY.md)** – hijerarhija uloga, pravila, RoleHierarchyService, konfiguracija
- **[SEEDING.md](SEEDING.md)** – DefaultUsersSeeder, podrazumevani korisnici, brisanje starih admina

