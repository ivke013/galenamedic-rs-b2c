# Theme Module

Theme Manager – instalacija, aktivacija i prilagođavanje storefront tema.

## Funkcije

- **Teme** – lista instaliranih tema (thumbnail, naziv, verzija, autor)
- **Activate** – aktivacija teme po prodavnici
- **Customize** – prilagođavanje custom CSS-a
- **Delete** – brisanje neaktivne teme (default se ne briše)
- **Dodaj temu** – otpremanje ZIP fajla
- **Nova tema iz predloška** – kreiranje teme iz skeleton predloška

## Skeleton predložak

Blanko skeleton tema (`themes/storefront-skeleton/`) služi kao osnova za nove teme.

### Kreiranje teme iz predloška

1. Admin → Izgled → Nova tema iz predloška
2. Unesi **slug** (npr. `my-store`) – samo slova, brojevi i crtice
3. Unesi **naslov** (npr. `My Store Theme`)
4. Nova tema se kreira u `themes/my-store/`

### Struktura skeleton teme (obavezne datoteke)

```
storefront-skeleton/
├── theme.json              # Meta: name, title, version, author
├── screenshot.png          # Thumbnail za listu (preporučeno 1200×900 px)
├── views/
│   ├── layouts/app.blade.php
│   ├── partials/header.blade.php, footer.blade.php
│   └── home.blade.php
├── assets/
│   ├── css/app.css         # Glavni CSS
│   └── js/functions.js     # Glavni JavaScript (inicijalizacija, event handleri)
└── README.md
```

### Obavezni fajlovi (pri uploadu ZIP-a)

| Fajl | Opis |
|------|------|
| theme.json (ili theme.yaml) | Meta podaci teme |
| assets/css/app.css | Glavni stylesheet |
| assets/js/functions.js | JavaScript – logika, handleri |
| screenshot.png | Thumbnail (1200×900 px preporučeno) |

### Prilagođavanje nove teme

Uredi Blade fajlove u `themes/{slug}/views/`, CSS u `themes/{slug}/assets/css/app.css`, JS u `themes/{slug}/assets/js/functions.js`.

## Dodavanje teme putem ZIP-a

ZIP mora sadržati sve obavezne fajlove. Root folder može biti `theme-slug/` sa sadržajem unutra.

## Multi-store

- **Storefront tema**: po store-u (svaka prodavnica može imati drugu temu)
- **Admin tema**: globalno i fiksna (ne menja se)

## Customizer

- Custom CSS se čuva u `store_theme_settings` (JSON po store-u i temi)
- CSS se ubacuje u `<head>` storefront layout-a
