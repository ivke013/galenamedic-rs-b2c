# Catalog Module Tests

## Running Tests

Catalog feature tests require **MySQL** because migrations use MySQL-specific SQL (`ALTER TABLE ... CHANGE COLUMN`, `SHOW COLUMNS`, `MODIFY COLUMN`).

### Setup (uses `testing` connection → `b2c_testing`)

1. Create test database: `mysql -e "CREATE DATABASE b2c_testing"`
2. Migrate test database (safe, never touches main DB):
   ```bash
   composer test:migrate
   ```
   Or: `php artisan migrate:fresh --database=testing --force`
3. Run tests: `vendor/bin/phpunit Modules/Catalog/Tests`

The `testing` connection in `config/database.php` always uses `b2c_testing`. PHPUnit is configured to use it via `DB_CONNECTION=testing` in `phpunit.xml`.

### With SQLite

Catalog feature tests will fail on SQLite due to MySQL-specific migrations. Unit tests (e.g. `BrandServiceTest`, `CategoryServiceTest`) may run if they don't trigger those migrations.
