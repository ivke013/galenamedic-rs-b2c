# StoreResolver – Detaljna dokumentacija

## Šta je StoreResolver?

StoreResolver je Laravel middleware koji na osnovu **host-a** HTTP zahteva određuje **koja prodavnica** je aktivna. Pronađenu prodavnicu čuva u container-u kao `currentStore`, postavlja **app locale** i **timezone** iz prodavnice.

---

## Tok izvršavanja

```
HTTP Request → StoreResolver::handle()
    ↓
1. Host iz request-a: request()->getHost()
    (npr. www.shop.example.com, 127.0.0.1, localhost)
    ↓
2. Normalizacija: uklanjanje www., lowercase
    (www.shop.example.com → shop.example.com)
    ↓
3. Traženje prodavnice po domain
    Store::active()->where('domain', $host)->first()
    Cache: store:domain:{host}
    ↓
4. Ako nema match → Fallback: store sa is_default = true
    Store::active()->default()->first()
    Cache: store:resolver:default
    ↓
5. Ako nema default → Fallback: prvi aktivan store
    Store::active()->orderBy('id')->first()
    ↓
6. Ako nema nijedan → abort(503, 'No store configured...')
    ↓
7. Ako ima:
    - app()->instance('currentStore', $store)
    - App::setLocale($store->locale)
    - date_default_timezone_set($store->timezone)
    ↓
next($request)
```

---

## Konfiguracija

### 1. Middleware registracija (Kernel)

StoreResolver je uključen u **web** middleware grupu u `app/Http/Kernel.php`:

```php
'web' => [
    // ...
    \Illuminate\Routing\Middleware\SubstituteBindings::class,
    \Modules\Store\App\Http\Middleware\StoreResolver::class,  // ovde
    \App\Http\Middleware\SetAdminLanguage::class,
    // ...
],
```

Alias: `store.resolve` – možeš ga koristiti na pojedinačnim rutama ako želiš.

### 2. Env i config

| Env | Config | Opis |
|-----|--------|------|
| `STORE_RESOLVER_CACHE_TTL` | `store.resolver_cache_ttl` | TTL keša u sekundama (default: 3600 = 1h) |

Smanjivanje TTL-a: brži refresh pri promeni domena (ali više query-ja). Povećanje: manje query-ja, sporiji refresh.

### 3. Default store domain (seeder)

Pri prvom seed-u default prodavnica dobija domain:
- `STORE_DEFAULT_DOMAIN` (env) – ako je setovan
- inače host iz `APP_URL`
- fallback: `localhost`

**Primeri .env**:

```env
# Dev – localhost
APP_URL=http://127.0.0.1:8000
STORE_DEFAULT_DOMAIN=127.0.0.1

# Dev – custom host
STORE_DEFAULT_DOMAIN=test.local

# Produkcija
APP_URL=https://example.com
STORE_DEFAULT_DOMAIN=example.com
```

Važno: domain mora da odgovara host-u koji korisnik unosi u browser. Ako koristiš `php artisan serve`, host je obično `127.0.0.1`. Za `test.local` dodaj u `/etc/hosts` (Linux/Mac) ili `C:\Windows\System32\drivers\etc\hosts`:

```
127.0.0.1 test.local
```

---

## Cache

### Ključevi

| Ključ | Sadržaj | Kada se koristi |
|-------|---------|------------------|
| `store:domain:{host}` | ID prodavnice | Lookup po host-u (npr. `store:domain:shop1.example.com`) |
| `store:resolver:default` | ID default prodavnice | Fallback kada nema match po host-u |

### TTL

Svaki ključ ima TTL iz `config('store.resolver_cache_ttl', 3600)` (1 sat po defaultu).

### Invalidacija

Cache se **automatski invalidira** kada:
- Kreiraš novu prodavnicu → briše se `store:domain:{domain}`, `store:resolver:default`
- Ažuriraš prodavnicu (npr. domain, is_active, is_default) → brišu se `store:domain:{domain}`, `store:domain:{oldDomain}`, `store:resolver:default`
- Obrišeš prodavnicu → briše se `store:domain:{domain}`, `store:resolver:default`

Ovo radi `StoreService` u metodama `create()`, `update()`, `delete()`.

### Ručno brisanje keša

```php
use Illuminate\Support\Facades\Cache;

Cache::delete('store:domain:' . $host);
Cache::delete('store:resolver:default');
```

---

## Fallback logika (redosled)

1. **Match po domain** – aktivna prodavnica gde `domain` = normalizovan host
2. **Default store** – aktivna prodavnica sa `is_default = true`
3. **Prvi aktivan** – `Store::active()->orderBy('id')->first()`
4. **Abort 503** – ako nema nijednu prodavnicu

Poruka pri abort-u: *"No store configured. Please add at least one active store with a matching domain or set a default store."*

---

## Korišćenje u kodu

### Helper

```php
$store = currentStore();

if ($store) {
    echo $store->name;
    echo $store->currency;
    echo $store->locale;
}
```

### Direktno iz container-a

```php
$store = app('currentStore');
```

### U Blade

```blade
{{ currentStore()?->name }}
{{ currentStore()?->currency }}
```

---

## Testiranje multi-domain

1. U bazi napravi 2 prodavnice:
   - Store A: `domain = shop1.local`, `locale = en`
   - Store B: `domain = shop2.local`, `locale = sr`

2. U hosts fajl:
   ```
   127.0.0.1 shop1.local shop2.local
   ```

3. U browseru:
   - `http://shop1.local:8000` → Store A, locale `en`
   - `http://shop2.local:8000` → Store B, locale `sr`

4. Za `http://127.0.0.1:8000` – ako nema prodavnicu sa `domain = 127.0.0.1`, koristiće se default store ili prvi aktivan.

---

## Konzola i queue

StoreResolver se izvršava samo u **web** zahtevima. U artisan komandama, queue job-ovima i sl. `currentStore()` vraća `null` jer middleware ne radi. Za te kontekste treba eksplicitno proslediti `store_id` ili koristiti default store po potrebi.
