# Magento-style URL Rewrite sistem

## Šta je implementirano

Jedinstven sistem za rutiranje URL-ova (kategorije, proizvodi, stranice, blog) bez prefiksa – kao Magento.

### 1. Tabela `url_rewrite`

| Kolona | Opis |
|--------|------|
| store_id | Prodavnica |
| request_path | URL putanja (npr. `medicinska-oprema/instrumenti/kardiologija`) |
| entity_type | Tip entiteta: `category`, `product`, `cms_page`, `blog_post`, itd. |
| entity_id | ID entiteta |
| redirect_type | 0=bez redirecta, 301, 302 |

- Unique constraint: `(store_id, request_path)` – svaka putanja je jedinstvena po prodavnici

### 2. Komponente

| Fajl | Opis |
|------|------|
| `Modules/Catalog/App/Models/UrlRewrite.php` | Model |
| `Modules/Catalog/App/Services/UrlRewriteService.php` | findByPath, upsert, deleteForEntity |
| `Modules/Catalog/App/Http/Controllers/UrlRewriteDispatcherController.php` | Centralni ruter – mapira `/{path}` na kontroler |

### 3. Tok rada

1. Zahtev: `GET /medicinska-oprema/instrumenti/kardiologija`
2. Ruta: `/{path}` (catch-all, mora biti poslednja)
3. `UrlRewriteDispatcherController::dispatch()` traži u `url_rewrite` po `request_path` i `store_id`
4. Ako postoji: na osnovu `entity_type` poziva odgovarajući kontroler (za sada samo `category`)
5. Ako ne postoji: 404

### 4. Integracija sa kategorijama

- **attachToStore** – dodaje zapis u `url_rewrite` nakon attach-a
- **CategoryController::update** – ažurira `url_rewrite` kada se menja slug
- **CategoryService::delete** – briše zapise iz `url_rewrite` pre brisanja kategorije

### 5. URL format

- **Kategorije:** `/{path}` npr. `/medicinska-oprema/instrumenti/kardiologija` (bez prefiksa)
- Generisanje linkova: `route('storefront.url', ['path' => $slug])`

### 6. Migracija postojećih podataka

Migracija `2026_02_17_140001_populate_url_rewrite_from_category_store` kopira sve zapise iz `category_store` u `url_rewrite`.

## Dodavanje novih tipova (product, cms_page, blog)

1. U `UrlRewriteDispatcherController::dispatch()` dodati `match` slučaj za novi `entity_type`
2. Pri čuvanju entiteta pozvati `UrlRewriteService::upsert()`
3. Pri brisanju pozvati `UrlRewriteService::deleteForEntity()`

## Redosled ruta

Catch-all `/{path}` mora biti poslednja ruta da ne prekrije `/admin`, `/dashboard`, itd.
