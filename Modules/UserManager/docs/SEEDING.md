# Seeding – podrazumevani korisnici

Pri kreiranju aplikacije seed podešava **jednog Super Admina**, **jednog Admina**, sve uloge (po jedan korisnik sa rolom Manager i User) i **briše sve ostale admine** koji su bili u seedu.

## DefaultUsersSeeder

Poziva se iz `DatabaseSeeder` (nakon `RolesAndPermissionsSeeder`).

### Šta radi

1. **Kreira ili ažurira jednog Super Admin korisnika**
   - Email i lozinka iz config/env (podrazumevano `super@example.com` / `password`).
   - Uloga: samo **Super Admin**.

2. **Kreira ili ažurira jednog Admin korisnika**
   - Email i lozinka iz config/env (podrazumevano `admin@example.com` / `password`).
   - Uloga: samo **Admin**.

3. **Uklanja sve ostale korisnike sa admin ulogom**
   - Pronađe sve korisnike koji imaju ulogu **Super Admin**, **Admin** ili **admin** (legacy).
   - Izuzev ova dva (Super Admin i Admin iz koraka 1 i 2) – **briše** (soft delete) i skida im uloge.
   - Time se uklanjaju korisnici iz starog `AdminUserSeeder` ili drugih seedova.

4. **Kreira demo korisnike za ostale uloge**
   - Jedan korisnik sa ulogom **Manager** (podrazumevano `manager@example.com`).
   - Jedan korisnik sa ulogom **User** (podrazumevano `user@example.com`).

### Konfiguracija

U `.env` ili u `config/usermanager.php` (ako publish-ujete config):

```env
DEFAULT_SUPER_ADMIN_EMAIL=super@example.com
DEFAULT_SUPER_ADMIN_PASSWORD=password
DEFAULT_ADMIN_EMAIL=admin@example.com
DEFAULT_ADMIN_PASSWORD=password
DEFAULT_MANAGER_EMAIL=manager@example.com
DEFAULT_USER_EMAIL=user@example.com
DEFAULT_DEMO_PASSWORD=password
```

Config ključevi u `Modules/UserManager/config/config.php`:

- `default_super_admin_email`, `default_super_admin_password`
- `default_admin_email`, `default_admin_password`
- `default_manager_email`, `default_user_email`, `default_demo_password`

### Pokretanje

```bash
# Ceo seed (uključujući RolesAndPermissionsSeeder pa DefaultUsersSeeder)
php artisan db:seed

# Samo podrazumevani korisnici (uloge moraju već postojati)
php artisan db:seed --class=DefaultUsersSeeder
```

## Pravila kreiranja i izmene (podsetnik)

- **Admina može da kreira samo Super Admin** – u formi za novog korisnika Admin vidi samo uloge Manager i User.
- **Admin ne može da menja Admina ni Super Admina** – hijerarhija: ne možeš menjati korisnika sa istom ili višom ulogom.

Detalji u [ROLE_HIERARCHY.md](ROLE_HIERARCHY.md).
