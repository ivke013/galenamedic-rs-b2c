# UserManager Module

Modul za upravljanje korisnicima u admin panelu.

## Funkcionalnosti

- **Lista korisnika** – prikaz svih korisnika (ime, email, uloge, datum kreiranja)
- **Uloge (Roles)** – Spatie Laravel Permission
- **Dozvole (Permissions)** – Spatie Laravel Permission
- **Pretraga** – po imenu, emailu

## Struktura

```
Modules/UserManager/
├── App/
│   ├── Http/
│   │   ├── Controllers/UserController.php
│   │   └── Requests/StoreUserRequest.php, UpdateUserRequest.php
│   ├── Models/
│   │   ├── User.php
│   │   └── UserSession.php
│   ├── Providers/
│   │   ├── UserManagerServiceProvider.php
│   │   └── RouteServiceProvider.php
│   └── Services/UserManagerService.php
├── Database/migrations/
├── resources/
│   ├── lang/ (en, sr)
│   └── views/users/index.blade.php
├── routes/web.php
├── config/config.php
├── docs/USERMANAGER_MODULE.md
├── CHANGELOG.md
└── README.md
```

## Rute

- `GET /admin/users` – lista korisnika (admin.users.index)

## Konfiguracija

- `config/auth.php` – model korisnika pokazuje na `Modules\UserManager\App\Models\User`
- `config/userprofile.php` – models.user i models.user_session
- `config/global-search.php` – pretraga korisnika

## Migracije

Modul sadrži migracije za:
- `users` tabelu
- `password_reset_tokens`
- `user_sessions`

