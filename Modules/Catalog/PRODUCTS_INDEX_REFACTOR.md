# Products index grid refactor – health indicators & performance

Refaktorisanje admin grida proizvoda (B2C katalog): novi redosled kolona, “health” indikatori (SEO status, Issues), availability, type ikonice, optimizacije.

---

## 1. Redosled kolona

1. Checkbox  
2. Thumbnail  
3. Name (klik → edit, 2 reda clamp + tooltip)  
4. Type (ikonica + tooltip)  
5. SKU  
6. Brand  
7. Categories (max 2 taga + “+N”)  
8. **Availability** (Available / On request / Out of stock)  
9. Price (format RSD)  
10. **SEO Status** (OK / Missing title / Missing description / Duplicate slug / Missing slug; klik → edit#seo)  
11. **Issues** (ikone: no image, price zero, no category)  
12. Visibility  
13. Enabled  
14. Source  
15. Websites (max 2 + “+N”)  
16. Action  

---

## 2. Type kolona – ikonice

| Type         | Ikona | Tooltip            |
|-------------|-------|--------------------|
| simple      | 📦    | Simple product     |
| configurable| ⚙️    | Configurable product |
| grouped     | 🧩    | Grouped product    |
| bundle      | 🧰    | Bundle product    |
| virtual     | 💼    | Virtual product    |
| downloadable| 🔽    | Downloadable product |

---

## 3. SEO Status (computed)

Prioritet: missing → length → duplicate → slug → ok.

- **OK** (zeleno): meta_title i meta_description u granicama, slug jedinstven, bez duplikata.  
- **Missing title** (crveno): nema `meta_title`.  
- **Missing description** (žuto): nema `meta_description`.  
- **Title too short** (žuto): meta_title &lt; 25 karaktera.  
- **Title too long** (žuto): meta_title &gt; 60 karaktera.  
- **Description too short** (žuto): meta_description &lt; 70 karaktera.  
- **Description too long** (žuto): meta_description &gt; 160 karaktera.  
- **Duplicate title** (crveno): isti meta_title kao kod drugog proizvoda (na strani).  
- **Duplicate description** (crveno): ista meta_description kao kod drugog proizvoda (na strani).  
- **Duplicate slug** (crveno): isti `store_id` + `request_path` za više proizvoda.  
- **Missing slug** (sivo): nema url_rewrite za proizvod.  

Granice: `SEO_TITLE_MIN=25`, `SEO_TITLE_MAX=60`, `SEO_DESCRIPTION_MIN=70`, `SEO_DESCRIPTION_MAX=160` (ProductController).  
Klik na badge vodi na edit formu sa `?open=seo#seo`. Filter podržava: OK, Missing title/description, Title too short/long, Description too short/long.

---

## 4. Issues (computed)

- ⚠️ no_image  
- ⚠️ price_zero  
- ⚠️ no_category  
- ⚠️ no_brand  
- ⚠️ no_description  
- ⚠️ no_short_description  
- ⚠️ no_store  

Samo ikonice sa tooltip-om.

---

## 5. Availability

- Novo polje u tabeli `products`: `availability` (string, default `available`).  
- Vrednosti: `available`, `on_request`, `unavailable`.  
- U gridu: badge (Available / On request / Out of stock).  
- U filteru: dropdown Availability.

---

## 6. Performance

- Eager load: `with(['brand', 'categories', 'stores', 'supplier'])`.  
- SEO status i Issues računaju se u kontroleru u jednoj batch operaciji (jedan upit za url_rewrite za trenutnu stranu).  
- Categories/Websites u ćeliji ograničeni na 2 + “+N”.

---

## Izmenjeni fajlovi

| Fajl | Opis |
|------|------|
| **Migration** | |
| `Modules/Catalog/Database/migrations/2026_02_25_200000_add_availability_to_products_table.php` | Dodaje kolonu `availability` (default `available`). |
| **Model** | |
| `Modules/Catalog/App/Models/Product.php` | Konstante `AVAILABILITY_*`, `availability` u `$fillable`. |
| **Controller / query** | |
| `Modules/Catalog/App/Http/Controllers/ProductController.php` | `buildProductsQuery`: filter po `availability` i `seo_status` (missing_title, missing_description, ok). Nova metoda `appendSeoStatusAndIssues($products)` – batch računanje SEO statusa i issues. U `index()`: poziv `appendSeoStatusAndIssues`, novi redosled i stavke u `$availableColumns` (availability, seo_status, issues), u `$filters` dodati `availability` i `seo_status`. Import `UrlRewrite`. |
| **View / Blade** | |
| `Modules/Catalog/resources/views/products/index.blade.php` | Redosled thead: thumbnail, name, type, sku, brand, categories, availability, price, seo_status, issues, visibility, status, source, websites, action. U tbody: type kao ikonica+tooltip, name clamp+tooltip, categories 2+“+N”, availability badge, price RSD, seo_status badge (link na edit#seo), issues ikonice, visibility label, websites 2+“+N”. U filter panelu: Availability i SEO Status. Active filters: availability, seo_status. |
| `Modules/Catalog/resources/views/products/partials/product-grid-content.blade.php` | Isti prikaz redova kao u index (za AJAX refresh grida). |
| `Modules/Catalog/resources/views/products/partials/sections/_general-fields.blade.php` | Dodato polje **Availability** (Available / On request / Out of stock) u edit formi. |
| **CSS** | |
| `Modules/Catalog/resources/assets/css/products-index.css` | Klase za badge (bg-success, bg-warning, bg-danger, bg-info, bg-secondary), `.product-name-clamp`. |
| **Testovi** | |
| `Modules/Catalog/Tests/Feature/ProductControllerIndexTest.php` | U `createProduct` dodat `availability`. Novi testovi: `test_index_filter_by_availability`, `test_index_grid_shows_availability_and_seo_status_columns`. Provera da `filters` sadrži `availability` i `seo_status`. |

---

## Ručna provera (test cases)

1. **Migracija**  
   - `php artisan migrate` – kolona `availability` postoji, postojeći proizvodi imaju `available`.

2. **Index stranica**  
   - Ulogovan admin → Catalog → Products.  
   - Proveriti redosled kolona: Thumbnail, Name, Type (ikonice), SKU, Brand, Categories (2 + “+N”), Availability, Price (RSD), SEO Status, Issues, Visibility, Enabled, Source, Websites, Action.  
   - Name: dve linije, hover tooltip sa punim nazivom.  
   - Type: ikonica, hover tooltip (npr. “Simple product”).  
   - Klik na Name ili Edit vodi na edit proizvoda.

3. **Availability**  
   - U edit formi proizvoda dodati polje Availability (ako već postoji u formi) ili ažurirati u bazi: `available` / `on_request` / `unavailable`.  
   - Na indexu proveriti badge (Available / On request / Out of stock).  
   - Filters → Availability → izabrati “On request” → Apply. Proveriti da se prikazuju samo proizvodi sa “On request”.

4. **SEO Status**  
   - Proizvod bez meta_title: badge “Missing title” (crveno).  
   - Proizvod bez meta_description: “Missing description” (žuto).  
   - Proizvod sa oba i sa slug-om: “OK” (zeleno).  
   - Klik na SEO badge vodi na edit sa `?open=seo#seo`.  
   - Filters → SEO Status → Missing title / Missing description / OK – proveriti da filter radi.

5. **Issues**  
   - Proizvod bez slike: ⚠️ (tooltip “No image”).  
   - Proizvod sa cenom 0: ⚠️ (tooltip “Price is zero”).  
   - Proizvod bez kategorije: ⚠️ (tooltip “No category”).

6. **Reset / Filters / Columns**  
   - Reset briše sve filtere.  
   - Filters panel: svi postojeći filteri + Availability, SEO Status.  
   - Columns: u listi kolona postoje Availability, SEO Status, Issues; uključivanje/isključivanje radi.

7. **Paginacija i sort**  
   - Promena per page i stranice.  
   - Sort po Name, Type, SKU, Price, Availability, Visibility, Enabled, Source – proveriti da se redosled menja.

8. **AJAX (ako postoji)**  
   - Pretraga / promena store scope koji osvežava grid preko AJAX-a – grid treba da prikaže iste kolone i vrednosti (availability, seo_status, issues).

---

## Napomene

- **SEO filter “OK”** u bazi filtrira samo po popunjenim `meta_title` i `meta_description`; “Duplicate slug” / “Missing slug” nisu u filteru (zahtevalo bi subquery/join).  
- **Duplicate slug** se računa preko `url_rewrite`: isti `(store_id, request_path)` za više `entity_id` (različiti proizvodi).  
- Cena se prikazuje u RSD sa formatom `1.234,56 RSD` (decimalna tačka za hiljade, zarez za decimale).
