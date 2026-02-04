# Cms Module

## Arhitektonski principi

### Odgovornosti
- Upravljanje CMS stranicama
- Translatable sadržaj (JSON strukture po jeziku)
- SEO podrška po jeziku (slug, meta tags)

### Struktura
- `App/Models/Page.php` - Page model (translatable, ActivityLog ready)
- `App/Http/Controllers/PageController.php` - Page management
- `App/Services/PageService.php` - Business logika

### Eventi
Modul emituje sledeće evente:
- `PageCreated` - kada se stranica kreira
- `PageUpdated` - kada se stranica ažurira
- `PageDeleted` - kada se stranica obriše

### Translatable Content
- Page: `title`, `content`, `slug`, `meta_title`, `meta_description`
- Prevodi se čuvaju kao JSON strukture (po jeziku)
- Admin forme imaju tabove po jeziku
- Storefront koristi locale u URL-u

### SEO Support
- Slug po jeziku
- Meta title / description po jeziku
- hreflang tagovi u storefront temi

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije
- PageService može biti proširen kroz dependency injection
