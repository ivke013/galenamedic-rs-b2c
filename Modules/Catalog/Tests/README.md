# Catalog Module Tests

## Running Tests

Catalog feature tests require **MySQL** because migrations use MySQL-specific SQL (`ALTER TABLE ... CHANGE COLUMN`, `SHOW COLUMNS`, `MODIFY COLUMN`).

### With MySQL

1. Create test database: `mysql -e "CREATE DATABASE b2c_test"`
2. Set environment for tests:
   ```bash
   DB_CONNECTION=mysql DB_DATABASE=b2c_test php artisan test Modules/Catalog/Tests
   ```
3. Or add to `phpunit.xml` under `<php>` for Catalog suite:
   ```xml
   <env name="DB_CONNECTION" value="mysql"/>
   <env name="DB_DATABASE" value="b2c_test"/>
   ```

### With SQLite (default)

Catalog feature tests will fail on SQLite due to MySQL-specific migrations. Unit tests (e.g. `BrandServiceTest`, `CategoryServiceTest`) may run if they don't trigger those migrations.
