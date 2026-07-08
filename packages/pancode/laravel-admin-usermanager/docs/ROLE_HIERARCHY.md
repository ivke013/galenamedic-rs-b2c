# Hijerarhija uloga (Role Hierarchy)

## Pregled

| Uloga       | Nivo | Opis |
|-------------|------|------|
| Super Admin | 400  | Puna kontrola; ne može ga niko obrisati |
| Admin       | 300  | Upravlja korisnicima; NE može da dira Super Admina |
| Manager     | 200  | Vidi korisnike, može editovati obične korisnike |
| User        | 100  | Nema pristup admin panelu |

## Pravila

- **Admin** ne može menjati Admina ni Super Admina
- **Super Admin** može sve
- **Admin** može kreirati samo Manager i User (ne Admina)
- **Super Admin** se nikada ne može obrisati iz UI-ja

## Konfiguracija

Fajl: `config/usermanager.php` (sekcija `role_hierarchy`) ili publish `role_hierarchy.php`:

```php
'role_hierarchy' => [
    'levels' => [
        'Super Admin' => 400,
        'Admin' => 300,
        'Manager' => 200,
        'User' => 100,
    ],
    'role_order' => ['Super Admin', 'Admin', 'Manager', 'User'],
    'super_admin_role_names' => ['Super Admin', 'super_admin'],
    'protected_from_delete_role_names' => ['Super Admin', 'super_admin', 'Admin', 'admin'],
],
```

## RoleHierarchyService

| Metoda | Opis |
|--------|------|
| `getLevel($user)` | Nivo uloge (veći = viši) |
| `isSuperAdmin($user)` | Da li je Super Admin |
| `canViewUser($actor, $target)` | Da li actor sme da vidi target |
| `canActOn($actor, $target)` | Da li actor sme da izvršava akcije nad target |
| `canDeleteUser($actor, $target)` | Da li actor sme da obriše target |
| `filterAssignableRoles($actor, $allRoles)` | Uloge koje actor sme da dodeljuje |
