# Hijerarhija uloga (Role Hierarchy)

Sistem hijerarhije uloga omogućava kontrolu pristupa: **ne možeš menjati korisnika koji ima ISTU ili VIŠU ulogu od tebe**.

## Preporučena hijerarhija

| Uloga       | Nivo | Opis |
|-------------|------|------|
| Super Admin | 400  | Punu kontrolu, ne može ga niko obrisati ili degradirati; obično 1–2 naloga |
| Admin       | 300  | Upravlja korisnicima; NE može da dira Super Admina; ograničen u kritičnim akcijama |
| Manager     | 200  | Vidi korisnike, može editovati obične korisnike; nema pristup rolama i adminima |
| User        | 100  | Nema pristup admin panelu |

## Pravila

### Pravilo hijerarhije

- **Admin** ❌ ne može da menja Admina
- **Admin** ❌ ne može da menja Super Admina
- **Super Admin** ✅ može sve

### Šta Admin SME

- Videti listu korisnika
- Editovati obične korisnike
- Dodeliti uloge ispod sebe
- Deaktivirati korisnika
- Resetovati lozinku (send reset link)
- Resend email verification
- Videti activity log korisnika

### Šta Admin NE SME

- Obrisati ili editovati Super Admina
- **Kreirati drugog Admina** – Admina može da kreira samo Super Admin
- Sebi dodeliti Super Admin rolu
- Obrisati drugog Admina istog nivoa
- Menjati sistemske dozvole

### Ko koga sme da kreira i menja

| Actor        | Može da kreira        | Može da menja              |
|-------------|------------------------|----------------------------|
| Super Admin | Admin, Manager, User   | sve (Admin, Manager, User) |
| Admin       | samo Manager, User    | samo Manager, User         |
| Manager     | samo User             | samo User                  |
| User        | –                      | –                          |

- **Admin ne može da kreira Admina** – u formi za kreiranje korisnika Admin vidi samo uloge Manager i User; validacija ne dozvoljava ulogu Admin.
- **Admin ne može da menja Admina ni Super Admina** – `canActOn(Admin, Admin)` i `canActOn(Admin, Super Admin)` su `false`; u listi korisnika akcije (Edit, Toggle, Delete, itd.) su sakrivene za te korisnike.

### Super Admin – zaštićen

- Super Admin **nikada ne može biti obrisan iz UI-ja** (čak ni od drugog Super Admina)
- Hard delete samo na nivou baze (samo downgrade ili DB-level)

### Soft delete

- Brisanje korisnika radi **soft delete** (`deleted_at`)
- Hard delete samo Super Admin (i to obično se ne radi iz UI-ja)
- Soft-deleted korisnici se ne prikazuju u listi

### Audit log (obavezno)

Za svaku admin akciju nad korisnikom loguje se:

- **Ko** je uradio (causer)
- **Nad kim** (target user)
- **Šta** je promenjeno
- **Kad** (timestamp)

Log name: `usermanager`.

## Konfiguracija

**Fajl:** `Modules/UserManager/config/role_hierarchy.php`

```php
'levels' => [
    'Super Admin' => 400,
    'Admin'       => 300,
    'Manager'     => 200,
    'User'        => 100,
    // Legacy / alias
    'super_admin' => 400,
    'admin'       => 300,
    'manager'     => 200,
    'user'        => 100,
    'customer'    => 100,
],

'role_order' => ['Super Admin', 'Admin', 'Manager', 'User'],

'super_admin_role_names' => ['Super Admin', 'super_admin'],
```

## RoleHierarchyService

**Fajl:** `Modules/UserManager/App/Services/RoleHierarchyService.php`

| Metoda | Opis |
|--------|------|
| `getLevel(User $user)` | Nivo uloge (veći = viši u hijerarhiji); vraća max nivo ako korisnik ima više uloga |
| `isSuperAdmin(User $user)` | Da li je korisnik Super Admin |
| `canActOn(User $actor, User $target)` | Da li actor sme da izvrši akciju nad target (actor nivo > target nivo) |
| `canDeleteUser(User $actor, User $target)` | Kao canActOn, ali uvek `false` za Super Admin target |
| `assignableRoleNames(User $actor)` | Lista uloga koje actor sme da dodeljuje |
| `filterAssignableRoles(User $actor, array $allRoleNames)` | Filtrira uloge iz baze na one koje actor sme da dodeli |

## Korišćenje u kontroleru

```php
$this->ensureCanActOn($user);   // Pre edit, update, toggle, reset, resend
$this->ensureCanDelete($user);  // Pre destroy
$roles = $this->roleHierarchy->filterAssignableRoles(Auth::user(), $allRoles);
```

## Logovanje admin akcija

```php
$this->logAdminAction('admin: updated user', $user);
$this->logAdminAction('admin: disabled user', $user, ['previous_status' => $previous->value]);
$this->logAdminAction('admin: deleted user (soft)', $user);
```

## Seederi

### RolesAndPermissionsSeeder

Kreira uloge: **Super Admin**, **Admin**, **Manager**, **User**. Legacy uloge (`admin`, `manager`, `customer`) ostaju radi kompatibilnosti.

### DefaultUsersSeeder (pri kreiranju aplikacije)

Pri pokretanju `php artisan db:seed` (ili `DefaultUsersSeeder` posebno) se:

1. **Kreira tačno jedan Super Admin** i **tačno jedan Admin** korisnik (email/lozinka iz env ili config).
2. **Brišu svi ostali korisnici** koji su imali ulogu Super Admin ili Admin (iz starog seeda) – ostaju samo ova dva.
3. **Kreira po jedan demo korisnik** sa ulogama Manager i User.

Konfiguracija (env ili `config/usermanager.php`):

- `DEFAULT_SUPER_ADMIN_EMAIL`, `DEFAULT_SUPER_ADMIN_PASSWORD`
- `DEFAULT_ADMIN_EMAIL`, `DEFAULT_ADMIN_PASSWORD`
- `DEFAULT_MANAGER_EMAIL`, `DEFAULT_USER_EMAIL`, `DEFAULT_DEMO_PASSWORD`

```bash
php artisan db:seed
# ili samo:
php artisan db:seed --class=DefaultUsersSeeder
```

Vidi [docs/SEEDING.md](SEEDING.md) za detalje.
