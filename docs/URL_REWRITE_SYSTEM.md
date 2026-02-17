# Magento-style URL Rewrite sistem

## Šta je implementirano

Jedinstven sistem za rutiranje URL-ova (kategorije, proizvodi, stranice, blog) bez prefiksa – kao Magento.

### 1. Tabela `url_rewrite`

| Kolona | Opis |
|--------|------|
| store_id | Prodavnica |
| request_path | URL putanja (npr. `medicinska-oprema/instrumenti/kardiologija`) |
| entity_type | Tip entiteta: `category`, `product`, `cms_page`, `blog_post`, `redirect` |
| entity_id | ID entiteta |
| redirect_type | 0=bez redirecta, 301, 302, 307, 308 (redirect), 404, 410 (status) |

- Unique constraint: `(store_id, request_path)` – svaka putanja je jedinstvena po prodavnici

### 2. Komponente

| Fajl | Opis |
|------|------|
| `UrlRewrite.php` | Model |
| `UrlRewriteService.php` | findByPath (keširano), upsert, deleteForEntity, createRedirect |
| `UrlRewriteDispatcherController.php` | Centralni ruter – mapira `/{path}` na kontroler |

### 3. Tok rada

1. Zahtev: `GET /medicinska-oprema/instrumenti/kardiologija`
2. **Trailing slash:** Ako putanja završava sa `/` → 301 redirect na verziju bez trailing slash
3. **Rezervisane putanje:** Ako prvi segment je `admin`, `dashboard`, `login`, itd. → 404
4. Traži u `url_rewrite` (keš 5 min)
5. Ako `redirect_type` = 301/302 → redirect na `target_path`
6. Ako `entity_type` = category → prikazuje kategoriju
7. Ako ne postoji → 404

### 4. Rezervisane putanje

Prvi segment URL-a ne sme biti: `admin`, `dashboard`, `login`, `register`, `api`, `user-profile`, `profile`, `auth`. Zahtevi za te putanje vraćaju 404.

### 5. Redirect tipovi

| Tip | Opis |
|-----|------|
| 301 | Permanent redirect |
| 302 | Temporary redirect |
| 307 | Temporary, čuva HTTP metodu |
| 308 | Permanent, čuva HTTP metodu |
| 404 | Vraća 404 Not Found (bez redirecta) |
| 410 | Vraća 410 Gone (trajno uklonjeno) |

Kada se slug kategorije promeni, automatski se kreira 301 redirect:
- Stari URL `/stara-putanja` → 301 redirect na `/nova-putanja`
- Korisno za SEO (link juice) i stare bookmark-ove

**Detaljna dokumentacija redirekcija:** [REDIRECT_SYSTEM.md](./REDIRECT_SYSTEM.md) – SEO konsolidacija, slug revert, konfirmacija u adminu, API reference, unit testovi

### 6. Keširanje

`findByPath()` kešira rezultat 5 minuta. Keš se invalidira pri upsert, delete, createRedirect.

### 7. Integracija sa kategorijama

- **attachToStore** – dodaje u `url_rewrite`
- **CategoryController::update** – ažurira `url_rewrite`, kreira 301 redirect ako se slug menja
- **CategoryService::move** – regeneriše slug (nova putanja roditelja), ažurira `url_rewrite`
- **CategoryService::delete** – briše iz `url_rewrite`
- **Jedinstvenost** – `isSlugAvailableForStore` i `ensureUniqueSlugForStore` proveravaju `url_rewrite` (svi entity tipovi)

### 8. URL format

- **Kategorije:** `/{path}` npr. `/medicinska-oprema/instrumenti/kardiologija`
- Generisanje: `route('storefront.url', ['path' => $slug])`

### 9. Artisan komanda

```bash
php artisan catalog:url-rewrite-sync
```

Resinhronizuje `url_rewrite` iz `category_store` (briše postojeće category zapise i ponovo puni).

### 10. Migracija

`2026_02_17_140001_populate_url_rewrite_from_category_store` – koristi `updateOrInsert` i filtrira duplikate po `(store_id, slug)`.

## Dodavanje novih tipova (product, cms_page, blog)

### Flow dijagram

```
┌─────────────────────────────────────────────────────────────────────────┐
│                    DODAVANJE NOVOG entity_type                           │
└─────────────────────────────────────────────────────────────────────────┘

  1. DISPATCHER
     UrlRewriteDispatcherController::dispatch()
     └─► match ($entityType)
          'category'  → StorefrontCategoryController::show()
          'product'   → StorefrontProductController::show()   ← DODATI
          'cms_page'  → CmsPageController::show()            ← DODATI
          'blog_post' → BlogController::show()               ← DODATI

  2. PRI ČUVANJU ENTITETA
     └─► UrlRewriteService::upsert($storeId, $path, $entityType, $entityId)
         └─► Keš se invalidira, jedinstvenost proverena

  3. PRI PROMENI SLUG-a
     └─► UrlRewriteService::upsert(..., oldPath: $oldPath)
         └─► createRedirect($oldPath → $newPath) – 301

  4. PRI BRISANJU
     └─► UrlRewriteService::deleteForEntity($entityType, $entityId, $storeId)

  5. PROVERA JEDINSTVENOSTI (opcionalno)
     └─► UrlRewriteService::isPathAvailable($storeId, $path)
```

### Koraci

1. U `UrlRewriteDispatcherController::dispatch()` dodati `match` slučaj za novi `entity_type`
2. Pri čuvanju entiteta: `UrlRewriteService::upsert()`
3. Pri brisanju: `UrlRewriteService::deleteForEntity()`
4. Provera jedinstvenosti: `UrlRewriteService::isPathAvailable()`
