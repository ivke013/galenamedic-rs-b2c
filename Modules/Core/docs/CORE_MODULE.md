# Core Module – Dokumentacija

## Pregled

Core modul je **shared modul** koji sadrži zajedničke entitete (Currency, Country) korišćene u drugim modulima. Učitava se prvi (priority 0) kako bi bio dostupan pre zavisnosti.

---

## Struktura modula

```
Modules/Core/
├── App/
│   ├── Entities/
│   │   ├── Currency.php           # ISO 4217 valute
│   │   └── Country.php            # ISO 3166-1 države
│   └── Providers/
│       └── CoreServiceProvider.php
├── Database/
│   ├── migrations/
│   │   ├── 2026_02_12_100000_create_currencies_table.php
│   │   ├── 2026_02_12_100001_create_countries_table.php
│   │   └── 2026_02_12_110000_add_sort_order_to_currencies_and_countries.php
│   └── Seeders/
│       ├── CoreDatabaseSeeder.php
│       ├── CurrenciesSeeder.php   # Valute (RSD prva)
│       └── CountriesSeeder.php    # Države (Srbija prva)
├── docs/
│   └── CORE_MODULE.md
├── Tests/
│   └── Unit/
│       ├── CurrencyEntityTest.php
│       ├── CountryEntityTest.php
│       ├── CurrenciesSeederTest.php
│       └── CountriesSeederTest.php
├── composer.json
└── module.json
```

---

## Entity: Currency

### Tabela `currencies`

| Kolona          | Tip     | Opis                                      |
|-----------------|---------|-------------------------------------------|
| id              | bigint  | PK                                        |
| code            | string(3) | ISO 4217 kod (RSD, EUR, USD)            |
| name            | string  | Naziv valute                              |
| symbol          | string (nullable) | Simbol (din, €, $)              |
| decimal_places  | tinyint | Broj decimala (default: 2)                |
| is_active       | boolean | Da li je valuta aktivna                   |
| sort_order      | int     | Redosled prikaza (manji = prioritet)      |
| created_at, updated_at | timestamps | |

### Scopes

- `Currency::active()` – samo aktivne valute
- `Currency::sorted()` – sortira po `sort_order`, pa po `name`

### Primeri korišćenja

```php
use Modules\Core\App\Entities\Currency;

// Aktivne valute sortirane (RSD prva)
$currencies = Currency::active()->sorted()->get();

// Po kodu
$rsd = Currency::where('code', 'RSD')->first();
```

---

## Entity: Country

### Tabela `countries`

| Kolona          | Tip     | Opis                                      |
|-----------------|---------|-------------------------------------------|
| id              | bigint  | PK                                        |
| code            | string(2) | ISO 3166-1 alpha-2 (RS, US, DE)         |
| iso3            | string(3, nullable) | ISO 3166-1 alpha-3 (SRB, USA) |
| name            | string  | Naziv države                              |
| phone_code      | string (nullable) | Pozivni broj (+381, +1)         |
| is_active       | boolean | Da li je država aktivna                   |
| sort_order      | int     | Redosled prikaza (manji = prioritet)      |
| created_at, updated_at | timestamps | |

### Scopes

- `Country::active()` – samo aktivne države
- `Country::sorted()` – sortira po `sort_order`, pa po `name`

### Primeri korišćenja

```php
use Modules\Core\App\Entities\Country;

// Aktivne države sortirane (Srbija prva)
$countries = Country::active()->sorted()->get();

// Po kodu
$serbia = Country::where('code', 'RS')->first();
```

---

## Seeders

### CoreDatabaseSeeder

Poziva `CurrenciesSeeder` i `CountriesSeeder`. Uključen je u glavni `DatabaseSeeder`.

### CurrenciesSeeder

- **RSD** – uvek prva (sort_order: 1)
- Glavne svetske valute: EUR, USD, GBP, CHF, JPY, CAD, CNY, AUD
- Regionalne: BAM, MKD, RON, BGN, HUF, PLN, CZK, SEK, NOK, DKK, TRY, RUB, UAH
- Azija: INR, KRW, THB, SGD, HKD, IDR, MYR, PHP, VND
- Bliski istok: AED, SAR, ILS, EGP
- Amerike: MXN, BRL, ARS, CLP, COP
- Afrika: ZAR, NGN
- NZD (Novi Zeland)
- HRK – neaktivna (zastarela)

**Pokretanje:**

```bash
php artisan db:seed --class="Modules\Core\Database\Seeders\CurrenciesSeeder"
```

### CountriesSeeder

- **Srbija** – uvek prva (sort_order: 1)
- Balkan: HR, BA, ME, MK, SI, RO, BG, HU, PL, CZ, SK, UA
- Evropa: AT, DE, CH, IT, GR, NL, BE, ES, PT, SE, NO, DK, FI, IE, GB, FR, TR, IL
- Bliski istok: AE, SA, EG
- Amerike: US, CA, MX, BR, AR, CL, CO
- Azija: RU, CN, JP, KR, IN, ID, TH, VN, PH, MY, SG, HK
- Okeanija: AU, NZ
- Afrika: ZA, NG

**Pokretanje:**

```bash
php artisan db:seed --class="Modules\Core\Database\Seeders\CountriesSeeder"
```

### Idempotentnost

Seedovi koriste `updateOrCreate` – mogu se pokretati više puta bez duplikata.

---

## Konfiguracija

Modul ima `priority: 0` u `module.json`, pa se učitava pre ostalih modula. Nema dodatne konfiguracije.

---

## Testovi

```bash
php vendor/bin/phpunit --testsuite=Core
```

### Test fajlovi

| Fajl                    | Opis                                                  |
|-------------------------|--------------------------------------------------------|
| CurrencyEntityTest      | Scopes, fillable, casts, table                        |
| CountryEntityTest       | Scopes, fillable, casts, table                        |
| CurrenciesSeederTest    | Broj valuta, RSD prva, glavne valute, idempotentnost |
| CountriesSeederTest     | Broj država, Srbija prva, glavne države, idempotentnost |

---

## Korišćenje u drugim modulima

Core entitete mogu koristiti Store, UserProfile, Shipping, Checkout i drugi moduli:

```php
// U Store modulu – dropdown za valutu
$currencies = \Modules\Core\App\Entities\Currency::active()->sorted()->get();

// U UserProfile – dropdown za državu
$countries = \Modules\Core\App\Entities\Country::active()->sorted()->get();
```
