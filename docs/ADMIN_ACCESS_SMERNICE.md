# Smernice: Pristup admin panelu i uloge korisnika

## Cilj

- **Kupac** (registrovani korisnik na frontu, npr. uloga „User” ili bez admin dozvola) ima pristup **samo** svom nalogu na storefrontu (`/account/*`). **Ne sme** da ulazi u admin panel (`/dashboard`, `/admin/*`).
- **Admin korisnici** (Super Admin, Manager, ili korisnici sa dozvolom `users.view`) imaju pristup admin panelu.

## Kako je implementirano

### 1. Helper: `user_can_access_admin($user)`

- **Fajl:** `app/Helpers/helpers.php`
- **Svrha:** Jedna zajednička logika koja odlučuje da li korisnik sme da pristupi adminu.
- **Uslov:** `$user->hasRole(['Super Admin', 'Manager']) || $user->can('users.view')`
- **Korišćenje:** Koristi se u middleware-u, u redirectu posle prijave i (po želji) u view-ovima za uslovno prikazivanje linkova.

### 2. Middleware: `EnsureUserCanAccessAdmin`

- **Fajl:** `app\Http\Middleware\EnsureUserCanAccessAdmin.php`
- **Svrha:** Za zahteve ka `/dashboard` ili `/admin/*` proverava da li je ulogovani korisnik dozvoljen za admin. Ako **nije** (npr. kupac), redirect na `route('account.index')` sa porukom greške.
- **Registracija:** U `app\Http\Kernel.php` u `web` middleware grupi, tako da važi za sve rute koje koriste `web` (uključujući module sa prefiksom `admin/*`).
- **Ponašanje:**
  - Za putanje koje **nisu** `admin*` ili `dashboard` – middleware ne reaguje (`$next($request)`).
  - Za `admin*` ili `dashboard`: ako korisnik nije ulogovan, zahtev prolazi dalje (ruta će eventualno zahtevati `auth`). Ako je ulogovan ali `!user_can_access_admin($user)` → redirect na Moj nalog + flash `error` sa prevodom `admin.access_denied_customer`.

### 3. Prevodi

- **Ključ:** `admin.access_denied_customer`
- **Fajlovi:** `resources/lang/en/admin.php`, `resources/lang/sr/admin.php`, i `lang/en/admin.php`, `lang/sr/admin.php`
- Poruka kupcu: nema pristup admin panelu, treba da koristi nalog na prodajnom mestu.

### 4. Redirect posle prijave

- **Storefront prijava** (`AuthenticatedSessionController`): nakon uspešne prijave korisnik se šalje na `user_can_access_admin($user) ? /dashboard : /account`.
- **Guest middleware** (`RedirectIfAuthenticated`): ako je korisnik već ulogovan i ode na stranicu za prijavu, redirect je `user_can_access_admin($user) ? /dashboard : /account`.

## Uloge i dozvole (pregled)

- **Super Admin** – pun pristup; ulazi u admin.
- **Manager** – ima npr. `users.view`; ulazi u admin.
- **Admin** – ima npr. `users.view` i druge dozvole; ulazi u admin.
- **User** – nema admin dozvole (`syncPermissions([])` u seederu); **ne** ulazi u admin, samo `/account`.

Logika „da li ulazi u admin” je **samo** u `user_can_access_admin()` (uloge „Super Admin” / „Manager” **ili** dozvola `users.view`). Ostale dozvole određuju šta korisnik vidi u meniju i šta sme da radi unutar admina.

## Dodavanje novih admin ruta (module)

- Sve rute sa prefiksom `admin/*` ili putanjom `dashboard` koriste `web` grupu, pa na njih automatski važi `EnsureUserCanAccessAdmin`.
- **Ne treba** ručno dodavati middleware na svaku admin rutu; dovoljno je da ruta koristi `web` (i po potrebi `auth` / `permission:...`).

## Provera u kodu (view, kontroler)

Ako negde u kodu treba da proveriš „da li je ovo admin korisnik” (npr. da prikažeš link na dashboard samo adminima), koristi:

```php
if (user_can_access_admin($user)) {
    // prikaži link na /dashboard ili admin meni
}
```

**Ne dupliraj** uslov (uloge/dozvole) na više mesta – uvek koristi `user_can_access_admin()` da logika ostane na jednom mestu.

## Rezime

| Korisnik   | Pristup storefront (`/`, `/account/*`) | Pristup admin (`/dashboard`, `/admin/*`) |
|-----------|----------------------------------------|----------------------------------------|
| Neregistrovan | Da (javne stranice; za /account → redirect na login) | Ne (redirect na admin login ako guest) |
| Kupac (User, bez users.view) | Da, svoj nalog | **Ne** – redirect na `/account` sa porukom |
| Admin (Super Admin / Manager / users.view) | Da | Da |

Smernice je potrebno pridržavati pri dodavanju novih uloga ili dozvola koje treba da daju pristup admin panelu – te korisnike dovesti u uslov `user_can_access_admin()` (npr. dodela uloge „Manager” ili dozvole `users.view`).
