# UserProfile modul

Modul za prikaz i upravljanje korisničkim profilom u admin panelu.

## Struktura

- **App/Providers/** – UserProfileServiceProvider, RouteServiceProvider
- **resources/views/** – Blade predlošci (overview, itd.)
- **routes/** – web i api rute

## Dizajn

UI je prilagođen iz admin teme: `themes/admin-default/static_html/demo8/dist/account/overview.html`.

## Rute

- `GET /admin/user-profile` – pregled profila (auth)
