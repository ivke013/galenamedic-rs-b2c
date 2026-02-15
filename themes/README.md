# B2C Themes

Ovaj direktorij sadrži teme za B2C aplikaciju. Teme su organizovane u poddirektorijume:

- **admin/** – admin teme (npr. admin-default, admin-skeleton)
- **storefront/** – storefront teme (npr. storefront-clasic, storefront-skeleton)

## Teme

### admin-default
Admin tema za administratorski panel. Aktivira se automatski za rute koje počinju sa `/admin` ili `/dashboard`.

**Lokacija:** `themes/admin/admin-default/`

### storefront-clasic
Klasična storefront tema za frontend aplikaciju. Aktivira se automatski za sve ostale rute.

**Lokacija:** `themes/storefront/storefront-clasic/`

### storefront-skeleton
Prazan predložak za kreiranje novih storefront tema. Ne aktivira se – koristi se kao osnova u admin panelu (Izgled → Dodaj temu → Nova tema iz predloška).

**Lokacija:** `themes/storefront/storefront-skeleton/`

### admin-skeleton
Predložak za kreiranje novih admin tema. Ne aktivira se – koristi se kao osnova u admin panelu (Izgled → Dodaj temu → Nova admin tema iz predloška).

**Lokacija:** `themes/admin/admin-skeleton/`

## Korištenje

### U kontrolerima
```php
// Postavi temu ručno
Theme::set('admin-default');
Theme::set('storefront-clasic');
```

### U view fajlovima
```blade
@extends('theme::layouts.app')

@section('content')
    <!-- Tvoj sadržaj -->
@endsection
```

### CSS i JS fajlovi
```blade
@css('app.css')  <!-- Učitava themes/{admin|storefront}/{theme}/assets/css/app.css -->
@js('app.js')     <!-- Učitava themes/{admin|storefront}/{theme}/assets/js/app.js -->
```

## Konfiguracija

Teme su konfigurisane u `config/themes.php` fajlu.

## Symlink za assets

Za teme koje koriste path `admin/` ili `storefront/`, assets se serviraju iz `public/`. Kreiraj symlink ako treba:

```bash
# Windows (Administrator)
mklink /D "public\admin" "themes\admin"
mklink /D "public\storefront" "themes\storefront"

# Linux/macOS
ln -s ../themes/admin public/admin
ln -s ../themes/storefront public/storefront
```

Napomena: `admin-default` i `storefront-clasic` koriste postojeće `public/admin-default` i `public/storefront-clasic` (build iz gulp). Ostale teme koriste `public/admin/` i `public/storefront/`.
