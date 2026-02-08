# UserProfile modul

Modul za prikaz i upravljanje korisničkim profilom u admin panelu.

## Pristup

- **URL:** `GET /admin/user-profile` (za ulogovanog korisnika)
- **Rute:** sve pod prefiksom `admin`, ime `admin.user-profile.*`

## Tabovi

### Pregled
- Avatar (ili inicijali), puno ime, email, role, status online/offline
- Broj aktivnosti u poslednjih 7 dana, procenat popunjenosti profila
- Detalji profila iz baze (adresa, grad, država, kontakt, website, JMBG)
- Dugme „Izmeni profil” otvara modal sa formom (AJAX čuvanje)

### Podešavanja
- **Jezik i tema:** promena admin jezika i teme (light/dark), beleži se u activity log
- **Email notifikacije:** checkbox-ovi – prijava na nalog, neuspešan login, promena lozinke (čuvaju se u `users.notify_on_*`)
- **Privatnost i prikaz:** vidljivost imena (svi / samo ulogovani / niko), sakrivanje emaila, pristanak na analitiku

### Aktivnost
- Timeline aktivnosti grupisane po danu
- Filter: sve / bezbednost / profil / sistem; opciono datumi Od–Do
- Učitavanje preko AJAX-a (`GET /admin/user-profile/activity`)

### Bezbednost
- **Aktivne sesije:** lista sesija (IP maskiran, lokacija), opoziv pojedinačne (DELETE) ili svih (POST revoke-all, zatim logout)
- **Promena lozinke:** trenutna + nova + potvrda; opcija „Odjavi me sa svih ostalih uređaja”; validacija (Laravel Password rules)
- **Email verifikacija:** prikaz statusa, dugme za ponovno slanje verifikacionog emaila
- **2FA (Email OTP):** uključi/isključi (sa trenutnom lozinkom). Kada je uključeno, pri prijavi se šalje 6-cifreni kod na email; korisnik unosi kod na stranici `/two-factor-challenge`
- **Rezervni email:** sekundarni email za oporavak (čuva se u `users.backup_email`). Na „Zaboravljena lozinka” može da se unese glavni ili rezervni email – link za reset stiže na unetu adresu
- **Poslednje bezbednosne aktivnosti:** tabela sa filterom (datum Od/Do, tip događaja) i paginacijom, AJAX učitavanje

## Struktura modula

- **App/Http/Controllers/UserProfileController.php** – sva akcija (overview, activity data, security activity data, update profile/settings/theme/privacy/password, sessions, 2FA, email verification, backup email, password reset link)
- **App/Providers/** – UserProfileServiceProvider, RouteServiceProvider
- **resources/views/** – `overview.blade.php`, partials (`activity-timeline`, `security-activities-table`)
- **resources/js/overview.js** – tab hash, tema, activity filter i učitavanje, security activity filter i paginacija, AJAX forme (podešavanja, bezbednost), modal izmene profila. **Jedini izvor:** posle izmene pokrenuti `php artisan vendor:publish --tag=userprofile-js` da se ažurira `public/modules/userprofile/js/overview.js`.
- **routes/web.php** – sve rute za `/admin/user-profile/*`
- **config/config.php** – konfiguracija modula
- **resources/lang/** – prevodi (en, sr), namespace `userprofile`
- **docs/USER_PROFILE.md** – detaljna dokumentacija modula

## Testiranje

- **Feature testovi:** `Tests/Feature/UserProfileOverviewTest.php` (unutar modula)
- Pokretanje: `php artisan test Modules/UserProfile/Tests/Feature/UserProfileOverviewTest.php` ili `./vendor/bin/phpunit --testsuite=UserProfile`
- Testiraju se: pristup (guest redirect), podešavanja (tema, notifikacije, privatnost), aktivnost (filter, datumi), bezbednost (sesije, lozinka, 2FA, security activities), izmena profila i validacije, rezervni email. Neki testovi koji učitavaju ceo overview GET preskaču se ako u test okruženju stranica vraća 500 (admin theme/layout).

## Zavisnosti

- Spatie Laravel Activity Log
- Spatie Laravel Permission (role na useru)
- Laravel auth (login, password reset)
- UserSession model i UserSessionService (sesije)
- LocaleService (admin jezici)
- Notifications: LoginNotification, FailedLoginNotification, PasswordChangedNotification, TwoFactorCodeNotification
