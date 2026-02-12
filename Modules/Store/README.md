# Store Module (Multi-Store)

Modul za upravljanje više prodavnica. Rezolvira prodavnicu po domenu zahteva i postavlja locale/timezone.

## Funkcionalnosti

- **CRUD prodavnica** – admin lista, kreiranje, izmena, brisanje
- **StoreResolver** – rezolucija prodavnice po hostu, fallback na default, cache
- **currentStore()** – helper za pristup trenutnoj prodavnici
- **Permisije** – `stores.view`, `stores.create`, `stores.update`, `stores.delete`

## Instalacija

Modul je uključen u `modules_statuses.json`. Migracije i seeder:

```bash
php artisan migrate
php artisan db:seed --class="Modules\Store\Database\Seeders\StoreDatabaseSeeder"
# ili ceo seed:
php artisan db:seed
```

## Konfiguracija

| Env / Config | Opis |
|--------------|------|
| `STORE_DEFAULT_DOMAIN` | Domain default prodavnice (dev: `localhost`, prod: `example.com`) |
| `STORE_RESOLVER_CACHE_TTL` | Cache TTL u sekundama (default: 3600) |
| `store.default_store_id` | ID default prodavnice (legacy) |
| `store.resolver_cache_ttl` | TTL za resolver cache |

## Dokumentacija

- **[docs/STORE_MODULE.md](docs/STORE_MODULE.md)** – kompletna dokumentacija modula
- **[docs/RESOLVER.md](docs/RESOLVER.md)** – detaljno o StoreResolver-u
