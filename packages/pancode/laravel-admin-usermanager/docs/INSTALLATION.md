# Instalacija i konfiguracija – pancode/laravel-admin-usermanager

## 1. Instalacija

```bash
composer require pancode/laravel-admin-usermanager
```

Paket automatski registruje `UserManagerServiceProvider`.

## 2. Obavezne zavisnosti

Pre instalacije osigurajte da imate:

```bash
composer require spatie/laravel-permission spatie/laravel-activitylog maatwebsite/excel barryvdh/laravel-dompdf
```

## 3. Migracije

Paket uključuje migracije. Pokrenite:

```bash
php artisan migrate
```

Migracije kreiraju (ako ne postoje):
- `users` tabelu sa svim potrebnim kolonama (status, deleted_at, itd.)
- `password_reset_tokens`
- `user_sessions`

Ako vaša aplikacija već ima `users` tabelu, migracije imaju `Schema::hasTable` provere – samo dopunjuju kolone ako treba. Proverite sadržaj migracija u `vendor/pancode/laravel-admin-usermanager/database/migrations/`.

## 4. Konfiguracija

### 4.1 Publish config

```bash
php artisan vendor:publish --tag=usermanager-config
```

### 4.2 Uređivanje config/usermanager.php

```php
return [
    'models' => [
        'user' => \App\Models\User::class,           // vaš User model
        'user_session' => \App\Models\UserSession::class,
    ],
    'users_table' => 'users',
    'route_prefix' => 'admin',
    'activity_log_name' => 'usermanager',
    'user_profile_overview_route' => 'admin.user-profile.overview.user',
    // ... ostalo
];
```

### 4.3 auth.php

U `config/auth.php` postavite:

```php
'providers' => [
    'users' => [
        'driver' => 'eloquent',
        'model' => App\Models\User::class,   // isti kao config usermanager
    ],
],
```

## 5. User model – zahtevi

Vaš `App\Models\User` mora:

### 5.1 Trait-evi

```php
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles, SoftDeletes;
```

### 5.2 Polja (fillable/casts)

- `name`, `first_name`, `last_name`, `email`, `status`
- `address`, `city`, `zip_code`, `country`, `contact_1`, `contact_2`, `website`, `jmbg`
- `avatar`, `two_factor_confirmed_at`, `email_verified_at`

`status` treba da bude enum ili integer (1=Active, 2=Disabled, 3=Banned). Paket koristi `PanCode\UserManager\Enums\UserStatus` – vaš model može da castuje na isti enum ili integer.

### 5.3 Metode

- `hasVerifiedEmail()` – Laravel standard
- `sendEmailVerificationNotification()` – Laravel standard
- `hasTwoFactorEnabled()` – opciono, vraća `$this->two_factor_confirmed_at !== null`

### 5.4 Accessor-i

- `full_name` – `first_name . ' ' . last_name` ili `name`
- `initials` – opciono, za avatar placeholder

### 5.5 Relacije

- `sessions()` – hasMany prema UserSession
- `latestSession()` – hasOne, latestOfMany('last_activity')

### 5.6 Route model binding (opciono)

Za prikaz soft-deleted korisnika u adminu, User može imati:

```php
public function resolveRouteBinding($value, $field = null)
{
    return static::withTrashed()->where($field ?? $this->getRouteKeyName(), $value)->firstOrFail();
}
```

Paket već registruje route model binding za `{user}` parametar sa `withTrashed()`.

## 6. UserSession model

Tabela `user_sessions` treba kolone: `user_id`, `session_id`, `ip_address`, `device_info`, `last_activity`.

Model:

```php
class UserSession extends Model
{
    protected $table = 'user_sessions';
}
```

## 7. Permissions i uloge

Kreirajte uloge i dozvole pomoću Spatie Permission. Potrebne dozvole:

- `users.view`, `users.create`, `users.update`, `users.delete`
- `roles.view`, `roles.create`, `roles.update`, `roles.delete`
- `permissions.view`, `permissions.create`, `permissions.update`, `permissions.delete`
- `admin_management.admin.view`, `admin_management.admin.create`, `admin_management.admin.update`, `admin_management.admin.delete`
- `admin_management.super_admin.view`, itd.

Uloge: **Super Admin**, **Admin**, **Manager**, **User** – definisane u `config/role_hierarchy.php`.

## 8. Layout i views

Paket view-e extenduju `layouts.app` i uključuju `partials.toolbar`. Vaša aplikacija mora imati:

- `resources/views/layouts/app.blade.php`
- `resources/views/partials/toolbar.blade.php` (sa `title` i `breadcrumbs`)

Ako koristite drugu strukturu, publish-ujte view-e i prilagodite:

```bash
php artisan vendor:publish --tag=usermanager-views
```

## 9. JavaScript

Paket koristi JS za listu korisnika (pretraga, filteri, AJAX). Publish-ujte i uključite u layout:

```bash
php artisan vendor:publish --tag=usermanager-js
```

U layout-u dodajte:

```html
<script src="{{ asset('vendor/usermanager/js/users/list.js') }}"></script>
<script src="{{ asset('vendor/usermanager/js/flash-toast.js') }}"></script>
<script src="{{ asset('vendor/usermanager/js/utils/debounce.js') }}"></script>
```

Ili kopirajte u Vaš Vite/Webpack build.

## 10. UserProfile integracija (opciono)

Za pregled profila korisnika (ruta `admin.users.show` redirect-uje na profil), instalirajte:

```bash
composer require pancode/laravel-admin-userprofile
```

Konfigurišite `user_profile_overview_route` u `config/usermanager.php` da pokazuje na UserProfile rutu.

## 11. Seeding

Paket ne uključuje seedere. Možete kreirati `DefaultUsersSeeder` u aplikaciji koji kreira Super Admin, Admin, Manager, User korisnike. Vidi primer u `Modules/UserManager/docs/SEEDING.md` originalnog modula.

## 12. Meni

Dodajte link u admin meni:

```blade
<a href="{{ route('admin.users.index') }}">Korisnici</a>
<a href="{{ route('admin.roles.index') }}">Uloge</a>
<a href="{{ route('admin.permissions.index') }}">Dozvole</a>
```

## 13. Rešavanje problema

### 403 Forbidden

- Proverite da korisnik ima odgovarajuću dozvolu (`users.view`, itd.)
- Proverite hijerarhiju uloga – Admin ne može pristupiti Super Admin korisniku

### Class not found User / UserSession

- Proverite `config/usermanager.models.user` i `config/usermanager.models.user_session`

### View not found layouts.app

- Aplikacija mora imati layout. Publish-ujte paket view-e i prilagodite extend/include.

### Route [admin.user-profile.overview.user] not defined

- Instalirajte `pancode/laravel-admin-userprofile` ili promenite `user_profile_overview_route` u config-u na neku drugu rutu.
