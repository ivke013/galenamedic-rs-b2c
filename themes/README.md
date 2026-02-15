# B2C Themes

Ovaj direktorij sadrži teme za B2C aplikaciju.

## Teme

### admin-default
Admin tema za administratorski panel. Aktivira se automatski za rute koje počinju sa `/admin` ili `/dashboard`.

**Lokacija:**
- Views: `themes/admin-default/views/`
- Assets: `themes/admin-default/assets/`

### storefront-clasic
Klasična storefront tema za frontend aplikaciju. Aktivira se automatski za sve ostale rute.

**Lokacija:**
- Views: `themes/storefront-clasic/views/`
- Assets: `themes/storefront-clasic/assets/`

### storefront-skeleton
Prazan predložak za kreiranje novih tema. Ne aktivira se – koristi se kao osnova u admin panelu (Izgled → Nova tema iz predloška).

**Lokacija:** `themes/storefront-skeleton/`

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
@css('app.css')  <!-- Učitava themes/{theme-name}/assets/css/app.css -->
@js('app.js')     <!-- Učitava themes/{theme-name}/assets/js/app.js -->
```

## Konfiguracija

Teme su konfigurisane u `config/themes.php` fajlu.
