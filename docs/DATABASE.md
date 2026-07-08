# Baze podataka

## Pregled

| Baza        | Namena              | Connection |
|------------|---------------------|------------|
| `b2c`      | Razvoj / produkcija | `mysql` (default) |
| `b2c_testing` | Testovi (PHPUnit) | `testing`  |

## ⚠️ Kritično: Razdvajanje baza

**NIKAD** ne pokrećite `migrate:fresh` ili `migrate:fresh --seed` bez `--database=testing` kada želite da resetujete bazu **za testove**. To bi obrisalo `b2c` (glavnu) bazu.

- **Za testove** → koristite `composer test:migrate` (koristi `b2c_testing`)
- **Za dev bazu** → koristite `composer db:fresh` ili `php artisan migrate:fresh --seed` (koristi `b2c`)

## Komande

### Oporavak / inicijalizacija dev baze (`b2c`)

```bash
# Samo seed (tabele već postoje)
composer db:seed
# ili
php artisan db:seed --force

# Pun reset: drop + migracije + seed (ProductDemoSeeder može trajati nekoliko minuta)
composer db:fresh
# ili
php artisan migrate:fresh --seed --force
```

### Test baza (`b2c_testing`)

```bash
# Migracije za testove (bez seed-a)
composer test:migrate
# ili
php artisan migrate:fresh --database=testing --force

# Pokretanje testova (automatski koristi b2c_testing preko phpunit.xml)
php artisan test
```

## phpunit.xml

Testovi koriste `DB_CONNECTION=testing` i `DB_TESTING_DATABASE=b2c_testing` iz `phpunit.xml`. Pri pokretanju `php artisan test` ili `vendor/bin/phpunit`, Laravel koristi test bazu, ne `b2c`.
