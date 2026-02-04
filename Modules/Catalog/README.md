# Catalog Module

## Arhitektonski principi

### Odgovornosti
- Upravljanje proizvodima, kategorijama, brandovima, atributima i varijantama
- Translatable sadržaj (JSON strukture po jeziku)
- SEO optimizacija (meta tags po jeziku, override-able)
- Integracija sa MoneyService za cene
- MediaLibrary integracija za proizvode
- ActivityLog integracija
- Integracija sa Reviews modulom

### Struktura
- `App/Models/Product.php` - Product model (translatable, MediaLibrary ready, ActivityLog ready, SEO ready)
- `App/Models/Category.php` - Category model (translatable, ActivityLog ready, SEO ready, hierarchical)
- `App/Models/Brand.php` - Brand model (translatable, ActivityLog ready, SEO ready)
- `App/Models/Attribute.php` - Attribute model (translatable, ActivityLog ready)
- `App/Models/AttributeValue.php` - AttributeValue model (predefined values for select-type attributes, translatable, ActivityLog ready)
- `App/Models/ProductVariant.php` - ProductVariant model (SKU varijante, MoneyService ready, ActivityLog ready)
- `App/Http/Controllers/ProductController.php` - CRUD operations za proizvode
- `App/Http/Controllers/CategoryController.php` - CRUD operations za kategorije
- `App/Http/Requests/` - Form request validacije
- `App/Services/ProductService.php` - Business logika za proizvode
- `App/Services/CategoryService.php` - Business logika za kategorije

### Eventi
Modul emituje sledeće evente:
- `ProductCreated` - kada se proizvod kreira
- `ProductUpdated` - kada se proizvod ažurira
- `ProductDeleted` - kada se proizvod obriše
- `CategoryCreated` - kada se kategorija kreira
- `CategoryUpdated` - kada se kategorija ažurira
- `CategoryDeleted` - kada se kategorija obriše

### Integracije
- **MoneyService**: Svi proizvodi i varijante koriste MoneyService za cene (integer u najmanjoj jedinici)
- **MediaLibrary**: Proizvodi mogu imati priložene slike i fajlove
- **ActivityLog**: Sve izmene se loguju automatski
- **Reviews Module**: Product model ima `reviews()` i `approvedReviews()` relationships

### Translatable Content
- Product: `name`, `description`, `slug`, `meta_title`, `meta_description`, `seo_data`
- Category: `name`, `description`, `slug`, `meta_title`, `meta_description`, `seo_data`
- Brand: `name`, `description`, `slug`, `meta_title`, `meta_description`, `seo_data`
- Attribute: `name`
- Prevodi se čuvaju kao JSON strukture (po jeziku)
- Admin forme imaju tabove po jeziku
- Storefront koristi locale u URL-u

### SEO Data (per language, override-able)
- **Product, Category, Brand**: Imaju `meta_title`, `meta_description`, i `seo_data` polja
- **SEO override-able**: Meta title i description mogu biti različiti od naziva (nije uvek isto što i naziv)
- **Helper methods**: 
  - `getMetaTitle($locale)` - vraća meta_title ili fallback na name
  - `getMetaDescription($locale)` - vraća meta_description ili fallback na description
  - `getSeoData($locale)` - vraća kompletan SEO objekat sa svim podacima
- **Fallback mehanizam**: Ako SEO podaci nisu postavljeni za jezik, koristi se fallback locale ili naziv/opis

### Brand
- Brand model predstavlja proizvođača/markicu
- Translatable content (name, description, slug)
- SEO optimizacija (meta_title, meta_description, seo_data)
- Relationship sa Product modelom (hasMany)

### Attributes
- Attribute model predstavlja atribute proizvoda (npr. boja, veličina, materijal, zapremina)
- Translatable name
- Many-to-many relationship sa Product modelom (sa pivot `value` poljem)
- Filterable flag za filtriranje proizvoda
- AttributeValue model predstavlja predefined values za select-type attributes (npr. za Attribute "boja" -> AttributeValue "crvena", "plava", "zelena")
- Relationship: Attribute hasMany AttributeValue

### Variants (SKU varijante)
- ProductVariant model predstavlja varijante proizvoda
- Svaka varijanta ima svoj SKU, cenu (MoneyService), i količinu na stanju
- Attribute values se čuvaju kao JSON struktura
- Relationship sa Product modelom (hasMany)
- Varijante mogu imati različite cene od osnovnog proizvoda
- Variant pricing/stock hooks u ProductService (extension points za plugins)

### Product Listing & Filtering
- ProductService::getFilteredProducts() - Product listing sa filtriranjem
- Filteri: brand, category, attributes, price range, status
- Skeleton implementation - filtering logic to be implemented
- Extension point za dodatne filtere kroz pluginove

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije
- Product, Category, Brand, Attribute, i ProductVariant modeli mogu biti prošireni kroz trait-ove
- Service layer može biti proširen kroz dependency injection
