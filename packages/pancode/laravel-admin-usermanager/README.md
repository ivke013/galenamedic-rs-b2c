# PanCode Laravel Admin UserManager

Paket za upravljanje korisnicima u admin panelu: lista korisnika, uloge, dozvole, soft delete, impersonacija, 2FA, export (Excel/CSV/PDF).

## Zahtevi

- PHP 8.1+
- Laravel 10 ili 11
- `spatie/laravel-permission`
- `spatie/laravel-activitylog`
- `maatwebsite/excel`
- `barryvdh/laravel-dompdf`

## Instalacija

```bash
composer require pancode/laravel-admin-usermanager
```

Za lokalni razvoj, u `composer.json` aplikacije:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "./packages/pancode/laravel-admin-usermanager"
    }
  ],
  "require": {
    "pancode/laravel-admin-usermanager": "@dev"
  }
}
```

## Konfiguracija

Objavite config (opciono):

```bash
php artisan vendor:publish --tag=usermanager-config
```

Uredite `config/usermanager.php`:

| Ključ | Opis |
|-------|------|
| `models.user` | Vaš User model (npr. `App\Models\User`) |
| `models.user_session` | UserSession model (za sessions tab) |
| `users_table` | Tabela users za unique validaciju |
| `route_prefix` | URL prefiks (npr. `admin`) |
| `activity_log_name` | Log name za Spatie Activity (`usermanager`) |
| `user_profile_overview_route` | Ruta za User Profile overview stranicu |

## Šta mora aplikacija da obezbedi

### 1. User model

Mora imati:
- `Spatie\Permission\Traits\HasRoles`
- `Illuminate\Database\Eloquent\SoftDeletes`
- Polja: `name`, `first_name`, `last_name`, `email`, `status`, `address`, `city`, `zip_code`, `country`, `contact_1`, `contact_2`, `website`, `jmbg`, `avatar`, `two_factor_confirmed_at`, `email_verified_at`, `deleted_at`
- Accessor `full_name` (opciono `initials`)
- Metode: `hasVerifiedEmail()`, `sendEmailVerificationNotification()`, `hasTwoFactorEnabled()` (opciono)
- Relacija `latestSession()` prema UserSession modelu

### 2. Layout i partial views

Paket view-e koriste:
- `@extends('layouts.app')` – glavni layout
- `@include('partials.toolbar', [...])` – toolbar sa breadcrumbs

Aplikacija mora imati te view-e u svojoj temi/layout-u.

### 3. Permissions (Spatie)

Paket očekuje dozvole: `users.view`, `users.create`, `users.update`, `users.delete`, `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `permissions.view`, `permissions.create`, `permissions.update`, `permissions.delete`, `admin_management.admin.view`, `admin_management.admin.create`, `admin_management.admin.update`, `admin_management.admin.delete`, `admin_management.super_admin.view`, itd.

### 4. UserProfile (opciono)

Za pregled profila korisnika (show → redirect), poželjno je koristiti `pancode/laravel-admin-userprofile`. Konfigurišite `user_profile_overview_route` u config-u.

## Rute

Paket registruje rute pod `web` + `auth` middleware:

| Ruta | Metoda | Opis |
|------|--------|------|
| `/admin/users` | GET | Lista korisnika |
| `/admin/users/create` | GET | Forma za kreiranje |
| `/admin/users` | POST | Čuvanje korisnika |
| `/admin/users/{user}` | GET | Redirect na profil |
| `/admin/users/{user}` | DELETE | Soft delete |
| `/admin/users/{user}/restore` | PATCH | Restore |
| `/admin/users/{user}/toggle-status` | POST | Toggle status |
| `/admin/users/{user}/reset-password` | POST | Reset link |
| `/admin/users/{user}/resend-verification` | POST | Resend verifikacija |
| `/admin/users/{user}/impersonate` | GET/POST | Impersonacija |
| `/admin/users/leave-impersonation` | POST | Izlazak iz impersonacije |
| `/admin/users/{user}/two-factor/enable` | POST | Uključi 2FA |
| `/admin/users/{user}/two-factor/disable` | POST | Isključi 2FA |
| `/admin/users/export` | GET | Export (format=excel|csv|pdf) |
| `/admin/roles` | GET | Lista uloga |
| `/admin/permissions` | GET | Lista dozvola |

## Migracije

Paket uključuje migracije za `users`, `password_reset_tokens`, `user_sessions` (ako ne postoje). Pokrenite:

```bash
php artisan migrate
```

## Publish assets

```bash
php artisan vendor:publish --tag=usermanager-js
php artisan vendor:publish --tag=usermanager-views
```

## Hijerarhija uloga

Podrazumevana hijerarhija: **Super Admin** (400) > **Admin** (300) > **Manager** (200) > **User** (100).

- Admin ne može menjati Admina ni Super Admina.
- Super Admin se ne može obrisati.
- Admin može kreirati samo Manager i User uloge.

Više u `docs/ROLE_HIERARCHY.md` i `docs/INSTALLATION.md`.

## Licenca

MIT
