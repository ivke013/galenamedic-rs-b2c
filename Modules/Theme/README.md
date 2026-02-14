# Theme Module

Theme Manager – instalacija, aktivacija i prilagođavanje storefront i admin tema.

## Funkcije

- **Theme Manager** – lista instaliranih tema (thumbnail, naziv, verzija, autor)
- **Activate** – aktivacija teme po prodavnici (storefront) ili globalno (admin)
- **Customize** – prilagođavanje (logo, favicon, boje, fontovi, header/footer)
- **Delete** – brisanje neaktivne teme
- **Upload Theme** – otpremanje ZIP fajla

## Multi-store

- **Storefront tema**: po store-u (svaka prodavnica može imati drugu temu)
- **Admin tema**: globalno (jedan admin panel)

## Struktura ZIP teme

ZIP mora sadržati `theme.json` ili `theme.yaml` u root folderu ili u podfolderu:

```json
{
  "name": "my-theme",
  "title": "My Theme",
  "version": "1.0.0",
  "author": "Author Name",
  "description": "Theme description"
}
```

Opciono: `screenshot.png`, `thumbnail.png` za prikaz u listi.

## Customizer (JSON u bazi)

- `store_theme_settings` – po store-u i po temi (logo, favicon, colors, fonts, header/footer)
- `admin_theme_settings` – u settings tabeli (globalno)
