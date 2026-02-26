# Greška 2054: "Connecting to 3.22, 3.23 & 4.0 is not supported"

## Šta je provereno

- **PHP (CLI):** 8.2.12, putanja `C:\xampp\php\php.exe`, uključeni `pdo_mysql` i `mysqlnd`.
- **Baza na 3306:** MariaDB **10.4.32** (XAMPP), ne MySQL 3.23 – server je moderan.
- **Ista greška** se javlja i kod običnog PDO testa iz CLI (bez Laravela).

Poruka **ne dolazi iz Laravela** ni iz vašeg koda, već iz **PHP-ovog mysqlnd** drajvera. U nekim Windows/XAMPP kombinacijama mysqlnd **pogrešno parsira** verziju servera koju MariaDB šalje u handshake-u i prijavi je kao "3.23.47-nt", pa klijent odbije konekciju (error 2054).

Zašto u browseru „radi“: Apache u XAMPP-u može koristiti **drugačiji PHP** (npr. kao mod_php) ili se prva prava konekcija iz CLI desi tek pri `migrate`, pa se greška vidi samo u terminalu.

## Rešenje 1: MariaDB – native password (najčešće pomaže)

1. Otvori **MariaDB konfiguraciju** (npr. `C:\xampp\mysql\bin\my.ini`).
2. U sekciji `[mysqld]` dodaj (ako već nema):
   ```ini
   default_authentication_plugin=mysql_native_password
   ```
3. Restartuj MySQL/MariaDB iz XAMPP Control Panela.
4. U MySQL konzoli (npr. `C:\xampp\mysql\bin\mysql.exe -u root -p`) pokreni:
   ```sql
   ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD('qwe123');
   FLUSH PRIVILEGES;
   ```
   (Zameni lozinku ako je drugačija od one u `.env`.)

Zatim ponovo pokreni:

```bash
php artisan migrate
```

## Rešenje 2: Ažuriranje PHP-a (XAMPP)

Ako koristiš stariji XAMPP paket, preuzmi noviji koji ima **PHP 8.2.x** sa ažuriranim mysqlnd (ili noviji patch) i zameni samo `C:\xampp\php` direktorijum, pa ponovo testiraj konekciju i migracije.

## Rešenje 3: Provera da li Apache koristi drugi PHP

U browseru otvori stranicu sa `<?php phpinfo(); ?>` i proveri:

- **PHP Version**
- **Loaded Configuration File**
- Da li piše **mysqlnd** u PDO sekciji.

Ako je verzija ili putanja drugačija od `php -v` u terminalu, to objašnjava zašto u browseru „radi“, a u CLI ne – u CLI i dalje treba primeniti Rešenje 1 (ili 2).
