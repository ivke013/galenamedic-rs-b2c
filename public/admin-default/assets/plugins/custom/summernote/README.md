# Summernote Lite - Admin Theme Plugin

Rich text WYSIWYG editor (lite variant, v0.8.20).

## Svrha

Koristi se za HTML editore u:
- **Categories** – description above/below polja
- **Brands** – description polje u create/edit formi

## Lokalna instalacija

Prebačeno sa CDN (jsdelivr) na lokalni fajl da bi se izbegli spoljašnji zahtevi i ubrzao saobraćaj.

## Fajlovi

- `summernote-lite.min.css` – stilovi editora, toolbar, modal
- `summernote-lite.min.js` – jQuery plugin za Summernote
- `font/` – ikone (eot, woff2, woff, ttf)

## Korišćenje

```blade
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet">
@endpush

@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush
```

Zahteva: jQuery (već uključen u admin layout).
