# UserManager Module

Modul za upravljanje korisnicima u admin panelu sa hijerarhijom uloga, filterima, sortiranjem i audit logom.

## Instalacija

Modul je uključen u `modules_statuses.json`. Pokrenite:

```bash
php artisan migrate
php artisan db:seed
```

Seed kreira jednog Super Admina, jednog Admina, po jednog Manager/User i briše sve ostale admine iz prethodnih seedova. Vidi [docs/SEEDING.md](docs/SEEDING.md).

## Funkcionalnosti

- **Lista korisnika** – avatar, ime, email, uloge, status, email verifikacija, last login, datum kreiranja
- **Hijerarhija uloga** – Super Admin > Admin > Manager > User; ne možeš menjati korisnika sa istom ili višom ulogom
- **Filter** – Role, Status, Email verifikacija, Datum kreiranja
- **Sortiranje** – po name, email, role, status, email_verified_at, last_login, created_at
- **Soft delete** – Super Admin se ne može obrisati iz UI-ja
- **Audit log** – sve admin akcije loguju se u Spatie Activity

## Dokumentacija

- [docs/USERMANAGER_MODULE.md](docs/USERMANAGER_MODULE.md) – pregled modula, rute, akcije
- [docs/ROLE_HIERARCHY.md](docs/ROLE_HIERARCHY.md) – hijerarhija uloga, pravila, konfiguracija
