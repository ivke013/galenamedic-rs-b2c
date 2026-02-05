# UserManager Module - JavaScript

Organizacija JS fajlova modula.

## Struktura

```
resources/js/
├── utils/
│   └── debounce.js      # Pomocna funkcija za debounce
├── users/
│   └── list.js          # Users list – instant search
└── README.md
```

## Korišćenje

1. Publikovati assete: `php artisan vendor:publish --tag=usermanager-js`
2. Fajlovi se kopiraju u `public/modules/usermanager/js/`
3. View učitava skripte preko `@push('scripts')`

## Fajlovi

- **utils/debounce.js** – `UserManager.utils.debounce(fn, delay)` – reusable
- **users/list.js** – instant search za users list; očekuje `[data-usermanager-users-list]` i `data-search-url`
