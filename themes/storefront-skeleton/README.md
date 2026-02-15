# Storefront Skeleton

Predložak za kreiranje novih storefront tema. Ne koristi se direktno – koristi se kao osnova kada kreiraš novu temu iz admin panela (Izgled → Nova tema iz predloška).

## Struktura (obavezni fajlovi)

```
storefront-skeleton/
├── theme.json              # Meta: name, title, version, author
├── screenshot.png          # Thumbnail (1200×900 px preporučeno)
├── views/
│   ├── layouts/app.blade.php
│   ├── partials/header.blade.php, footer.blade.php
│   └── home.blade.php
├── assets/
│   ├── css/app.css         # Glavni CSS
│   └── js/functions.js     # Glavni JavaScript
└── README.md
```

## Kreiranje teme

1. Admin → Izgled → Nova tema iz predloška
2. Unesi slug (npr. `my-store`) i naslov (npr. `My Store Theme`)
3. Nova tema će biti kreirana u `themes/my-store/`
4. Uredi Blade fajlove po potrebi
