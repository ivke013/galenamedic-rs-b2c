# Blog Module

## Arhitektonski principi

### Odgovornosti
- Blog posts management
- Categories i Tags management
- Translatable content (JSON strukture po jeziku)
- SEO optimizacija (slug, meta tags po jeziku)
- ActivityLog integracija

### Struktura
- `App/Models/Post.php` - Post model (translatable, SEO ready, ActivityLog ready)
- `App/Models/PostCategory.php` - PostCategory model (translatable, SEO ready, ActivityLog ready)
- `App/Models/PostTag.php` - PostTag model (translatable, SEO ready, ActivityLog ready)
- `App/Http/Controllers/PostController.php` - Post management (CRUD, publish)
- `App/Services/PostService.php` - Business logika za posts
- `App/Providers/BlogServiceProvider.php` - Service provider

### Arhitektonski principi
- **Translatable Content**: Svi tekstualni podaci (title, content, slug, meta tags) su JSON strukture po jeziku
- **SEO Optimizacija**: Slug, meta title i meta description po jeziku
- **Categories i Tags**: Many-to-many relationships sa posts
- **Post Statuses**: draft, published, archived

### Post Statuses
- `draft` - Post je u izradi
- `published` - Post je objavljen
- `archived` - Post je arhiviran

### Eventi
Modul emituje sledeće evente:
- `PostCreated` - kada se post kreira
- `PostUpdated` - kada se post ažurira
- `PostDeleted` - kada se post obriše
- `PostPublished` - kada se post objavi

### Integracije
- **CMS Module**: Blog je deo CMS sistema
- **ActivityLog**: Sve izmene se loguju automatski
- **Localization**: Translatable content support

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije (npr. social media sharing)
- PostService može biti proširen kroz dependency injection
- Categories i Tags mogu biti prošireni za dodatne funkcionalnosti
