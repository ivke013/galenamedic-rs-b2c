# Store Module – Kompletna dokumentacija

## Pregled

Store modul omogućava upravljanje više prodavnica (multi-store). Na osnovu host-a HTTP zahteva određuje koja prodavnica je aktivna, postavlja locale i timezone, i daje pristup preko helper funkcije `currentStore()`.

---

## Struktura modula

```
Modules/Store/
├── App/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── StoreController.php      # Admin CRUD
│   │   └── Middleware/
│   │       └── StoreResolver.php        # Rezolucija prodavnice po domenu
│   ├── Models/
│   │   └── Store.php
│   ├── Providers/
│   │   ├── RouteServiceProvider.php
│   │   └── StoreServiceProvider.php
│   └── Services/
│       └── StoreService.php
├── config/
│   └── config.php
├── Database/
│   ├── migrations/
│   │   └── 2026_02_12_000000_create_stores_table.php
│   └── Seeders/
│       ├── StoreDatabaseSeeder.php      # Default prodavnica + permisije
│       └── StorePermissionsSeeder.php   # stores.* permisije
├── docs/
│   ├── STORE_MODULE.md                  # Ova dokumentacija
│   └── RESOLVER.md                      # Detaljno o StoreResolver-u
├── helpers.php                          # currentStore() helper
├── module.json
├── resources/
│   ├── lang/
│   │   ├── en/store.php
│   │   └── sr/store.php
│   └── views/
│       ├── index.blade.php
│       ├── create.blade.php
│       ├── edit.blade.php
│       └── partials/form.blade.php
└── routes/
    └── web.php
```

---

## Model Store

### Kolone tabele `stores`

| Kolona | Tip | Opis |
|--------|-----|------|
| id | bigint | PK |
| name | string | Naziv prodavnice |
| domain | string | Unikatni domen (npr. `shop1.example.com`, `localhost`) |
| code | string | Šifra (npr. `DEFAULT`, `STORE1`) |
| email | string (nullable) | Email |
| phone | string (nullable) | Telefon |
| address | string (nullable) | Adresa |
| city | string (nullable) | Grad |
| zip_code | string (nullable) | Poštanski broj |
| country | string (nullable) | Država |
| currency | string | Valuta (default: `RSD`) |
| currency_symbol | string | Simbol (default: `din`) |
| timezone | string | Vremenska zona (default: `Europe/Belgrade`) |
| locale | string | Jezici (default: `sr`) |
| is_active | boolean | Da li je prodavnica aktivna |
| is_default | boolean | Fallback prodavnica kada nema match po domenu |
| created_at, updated_at | timestamps | |

### Scopes

- `Store::active()` – samo aktivne prodavnice
- `Store::default()` – prodavnica sa `is_default = true`

---

## Admin CRUD

### Rute

| Ruta | Metoda | Opis | Permisija |
|------|--------|------|-----------|
| `/admin/stores` | GET | Lista prodavnica | `stores.view` |
| `/admin/stores/create` | GET | Forma za kreiranje | `stores.create` |
| `/admin/stores` | POST | Čuvanje nove | `stores.create` |
| `/admin/stores/{id}` | GET | Forma za izmenu | `stores.update` |
| `/admin/stores/{id}` | PUT/PATCH | Ažuriranje | `stores.update` |
| `/admin/stores/{id}` | DELETE | Brisanje | `stores.delete` |

### Polja u formi

- **Obavezna**: name, domain
- **Opciona**: code, email, phone, address, city, zip_code, country, currency, currency_symbol, timezone, locale
- **Checkbox**: is_active, is_default

Samo jedna prodavnica može biti označena kao default.

---

## Seeders

### StorePermissionsSeeder

Kreira permisije: `stores.view`, `stores.create`, `stores.update`, `stores.delete`.

Pokreće se automatski iz `RolesAndPermissionsSeeder` (centralni seeder) kada Store modul postoji.

### StoreDatabaseSeeder

1. Poziva `StorePermissionsSeeder`
2. Ako nema prodavnica, kreira default prodavnicu

**Domain default prodavnice**:
- `STORE_DEFAULT_DOMAIN` (env) – ako je setovan
- inače host iz `APP_URL` (npr. `127.0.0.1`, `localhost`)
- fallback: `localhost`

**Primer za .env**:
```
STORE_DEFAULT_DOMAIN=localhost
# ili u produkciji:
STORE_DEFAULT_DOMAIN=example.com
```

```bash
php artisan db:seed --class="Modules\Store\Database\Seeders\StoreDatabaseSeeder"
```

---

## Konfiguracija

Fajl: `config/store.php` (ili `Modules/Store/config/config.php`)

| Ključ | Tip | Default | Opis |
|-------|-----|---------|------|
| `default_store_id` | int | 1 | Legacy – ID default prodavnice |
| `context_key` | string | `active_store_id` | Ključ za store context (buduća upotreba) |
| `resolver_cache_ttl` | int | 3600 | Cache TTL za StoreResolver (sekunde) |

Env:
- `STORE_DEFAULT_ID` – override za default_store_id
- `STORE_RESOLVER_CACHE_TTL` – override za resolver cache TTL

---

## Helper funkcija

```php
$store = currentStore();  // Store|null
```

Vraća trenutnu prodavnicu rezolvovanu od strane StoreResolver middleware-a. U web zahtevima će uvek postojati (resolver abortuje ako nema prodavnice). U konzoli/queue pozivima vraća `null`.

---

## Permisije

Store permisije su definisane u `StorePermissionsSeeder` (modul) i dodeljuju se Admin i Super Admin rolama preko `RolesAndPermissionsSeeder`.

Prevodi u UserManager: `permission_groups.stores`, `permission_labels.stores`.

---

## Planirano

- Store context (prebacivanje prodavnice u sesiji za admin)
- Povezivanje proizvoda, kategorija, narudžbina sa `store_id`
- Store-scoped settings
- API za store context
