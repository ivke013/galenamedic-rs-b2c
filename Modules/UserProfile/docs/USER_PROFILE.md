# User Profile (admin)

Dokumentacija za modul **UserProfile** – stranica profila ulogovanog korisnika u admin panelu.

## Pregled

Stranica je dostupna na **`/admin/user-profile`** (samo za ulogovane korisnike). Sastoji se od četiri taba: **Pregled**, **Podešavanja**, **Aktivnost**, **Bezbednost**.

### Pregled profila drugog korisnika (User Panel)

Admin može da otvori profil bilo kog korisnika iz UserManager liste (link „Profil korisnika” / „User panel”). Ruta: **`GET /admin/user-profile/view/{user}`**.

- **Isti sadržaj** kao vlastiti profil: online status, broj aktivnosti (7 dana), popunjenost profila, svi tabovi
- **View-only režim** – obaveštenje „Pregled profila korisnika (samo čitanje)”; forme u tabovima Podešavanja i Bezbednost su disabled
- Dugme „Nazad na korisnika” vodi na UserManager show stranicu

## Tab: Pregled

- Prikaz **avatara** (ili inicijala ako nema slike), **puno ime**, **email**, **role**, indikator **online/offline** (na osnovu sesija u poslednjih 5 min).
- **Broj aktivnosti** u poslednjih 7 dana i **procenat popunjenosti profila** (iz popunjenih polja: first_name, last_name, email, address, city, zip_code, country, contact_1, contact_2, website, jmbg).
- Detalji profila učitani iz baze (adresa, grad, poštanski broj, država, kontakti, website).
- **Izmeni profil** – otvara modal u kome se mogu menjati ime, prezime, email, adresa, JMBG (13 cifara), avatar (slika). Kada admin pregleda tuđi profil, u modalu se prikazuje i polje **Uloga**; izmena uloge koristi rutu `admin.user-profile.role.update` (validacija i hijerarhija preko `UpdateRoleRequest`). Forma se šalje putem AJAX-a; primenjuju se Laravel validacije (email jedinstven za target korisnika, JMBG format, avatar mime jpg/png, max 2MB).

## Tab: Podešavanja

- **Jezik i tema:** izbor admin jezika i teme (svetla/tamna). Promene se beleže u activity log.
- **Email notifikacije:** tri checkbox-a – obaveštenje pri uspešnoj prijavi, pri neuspešnom loginu, pri promeni lozinke. Vrednosti se čuvaju u `users.notify_on_login`, `notify_on_failed_login`, `notify_on_password_change`.
- **Privatnost i prikaz:** ko vidi ime (svi / samo ulogovani / niko), sakrivanje emaila u prikazu, pristanak na analitiku. Čuva se jednom formom putem AJAX-a.

## Tab: Aktivnost

- Timeline aktivnosti korisnika (activity log), grupisane po danu.
- **Filter:** tip (sve / bezbednost / profil / sistem) i opciono **datum Od** i **Do**. Učitavanje putem AJAX-a bez osvežavanja stranice.
- Ruta: `GET /admin/user-profile/activity` (query: `activity_filter`, `date_from`, `date_to`).

## Tab: Bezbednost

- **Aktivne sesije:** lista sesija sa maskiranim IP-om, lokacijom, uređajem. Moguće opozvati jednu sesiju (DELETE) ili sve (POST revoke-all, zatim redirect na login).
- **Promena lozinke:** polja trenutna lozinka, nova lozinka, potvrda; checkbox „Odjavi me sa svih ostalih uređaja/sesija”. Validacija (trenutna lozinka, pravila za novu). Uspeh: opciono email notifikacija (ako je uključeno u Podešavanjima).
- **Email verifikacija:** prikaz da li je email verifikovan; dugme za ponovno slanje verifikacionog linka.
- **2FA (Email OTP):** uključi/isključi sa potvrdom trenutne lozinke. Kada je 2FA uključena, pri prijavi korisnik nakon email/lozinke dobija 6-cifreni kod na email i unosi ga na stranici `/two-factor-challenge`. Kod se čuva u cache 10 min.
- **Rezervni email:** polje za sekundarni email (za oporavak). Na stranici „Zaboravljena lozinka” može da se unese glavni ili rezervni email – link za reset lozinke šalje se na tu adresu.
- **Poslednje bezbednosne aktivnosti:** tabela (datum, IP, status, događaj) sa filterom (datum Od/Do, tip događaja) i paginacijom. Učitavanje putem AJAX-a. Ruta: `GET /admin/user-profile/security-activity`.

## Testiranje

Feature testovi u `Tests/Feature/UserProfileOverviewTest.php` unutar modula pokrivaju pristup, sve AJAX/forme (podešavanja, aktivnost, sesije, lozinka, 2FA, security activities, izmena profila, rezervni email) i validacije.

Pokretanje:

```bash
php artisan test Modules/UserProfile/Tests/Feature/UserProfileOverviewTest.php
```

ili samo UserProfile testsuite:

```bash
./vendor/bin/phpunit --testsuite=UserProfile
```

## Jezici

Prevodi modula nalaze se u `resources/lang/` (en, sr). Namespace: `userprofile` (npr. `__('userprofile::userprofile.page_title')`).

## Changelog

Promene modula beleže se u [CHANGELOG.md](../CHANGELOG.md) unutar modula.
