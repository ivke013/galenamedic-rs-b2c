# Storefront Skeleton

Predložak za kreiranje novih storefront tema. Sadrži gotovu strukturu sa primerima (home, products, cart, about), navigacijom, product card-ovima i CSS varijablama. Ne koristi se direktno – kopira se kao osnova kada kreiraš novu temu (Admin → Izgled → Nova tema iz predloška).

## Struktura

```
storefront-skeleton/
├── theme.json
├── screenshot.png
├── views/
│   ├── layouts/app.blade.php
│   ├── partials/header.blade.php, footer.blade.php, breadcrumb.blade.php, product-card.blade.php
│   ├── home.blade.php
│   ├── products.blade.php
│   ├── product.blade.php
│   ├── cart.blade.php
│   └── about.blade.php
├── assets/
│   ├── css/app.css         # CSS varijable, grid, responsive
│   └── js/functions.js     # Mobile menu toggle
└── README.md
```

## Kreiranje teme

1. Admin → Izgled → Nova tema iz predloška
2. Unesi slug (npr. `my-store`) i naslov
3. Nova tema će biti kreirana u `themes/my-store/`
4. Poveži rute za /products, /cart, /about sa tvojim kontrolerima
