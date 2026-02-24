# Scraper API – kreiranje proizvoda sa varijacijama

API za scraper aplikaciju koja kreira konfigurabilne proizvode sa uslovnim atributima (npr. Pakovanje → Boje).

---

## Kako se koristi (podsetnik)

| Šta | Vrednost |
|-----|----------|
| **URL** | `POST {BASE_URL}/api/scraper/products` (npr. `https://tvoj-domen.rs` ili `http://localhost`) |
| **Header** | `Content-Type: application/json` |
| **Header** | `X-API-Key: {CATALOG_SCRAPER_API_KEY}` (vrednost iz `.env`) |

**Minimalan zahtev:**
```json
{
  "name": "Naziv proizvoda",
  "sku": "SKU-001",
  "price": 99.99,
  "variations": [
    { "Pakovanje": "Tuba", "Boje": "A1" },
    { "Pakovanje": "Kapsula", "Boje": "B1" }
  ]
}
```

**U drugom Cursoru / scraperu:** podesi BASE_URL i u svaki zahtev dodaj header `X-API-Key` sa ključem iz ovog projekta (`.env` → `CATALOG_SCRAPER_API_KEY`).

---

## Konfiguracija

1. U `.env` dodaj:
```env
CATALOG_SCRAPER_API_KEY=tvoj-tajni-kljuc
```

2. U scraper aplikaciji šalji ovaj ključ u headeru:
   - `X-API-Key: tvoj-tajni-kljuc`
   - ili `Authorization: Bearer tvoj-tajni-kljuc`

## Endpoint

```
POST /api/scraper/products
Content-Type: application/json
X-API-Key: tvoj-tajni-kljuc
```

## Telo zahteva (JSON)

| Polje         | Obavezno | Opis |
|---------------|----------|------|
| name          | da       | Naziv proizvoda |
| sku           | da       | Jedinstveni SKU |
| price         | da       | Osnovna cena (broj) |
| brand_id      | ne       | ID brenda |
| category_ids  | ne       | Niz ID-jeva kategorija |
| variations    | da       | Niz varijacija – svaka je objekat sa parovima atribut: vrednost |

**Redosled atributa u variations:** Prvi ključ = parent atribut (npr. Pakovanje), drugi = child (npr. Boje). Child zavisi od parent vrednosti.

## Primer – Pakovanje (Tuba, Kapsula) i Boje (uslovno)

```json
{
  "name": "Stomatološki materijal",
  "sku": "DENT-001",
  "price": 100,
  "brand_id": 1,
  "category_ids": [1],
  "variations": [
    { "Pakovanje": "Tuba", "Boje": "A1" },
    { "Pakovanje": "Tuba", "Boje": "A2" },
    { "Pakovanje": "Tuba", "Boje": "A3" },
    { "Pakovanje": "Kapsula", "Boje": "B1" }
  ]
}
```

Rezultat:
- Atribut **Pakovanje** sa vrednostima Tuba, Kapsula
- Atribut **Boje** sa vrednostima A1, A2, A3, B1
- Uslovne veze: Tuba → A1,A2,A3; Kapsula → B1 (upis u `attribute_value_dependencies`)

## Odgovor

**Uspeh (200):**
```json
{
  "success": true,
  "product_id": 123,
  "variants_count": 4
}
```

**Greška (4xx/5xx):**
```json
{
  "success": false,
  "message": "Opis greške"
}
```

## Test

**Artisan (preporučeno):**
```bash
# Prvo u .env dodaj CATALOG_SCRAPER_API_KEY=test-key
php artisan catalog:scraper-api-test
```

**cURL:**

Ili ručno curl:
```bash
curl -X POST http://localhost/api/scraper/products \
  -H "Content-Type: application/json" \
  -H "X-API-Key: tvoj-tajni-kljuc" \
  -d '{"name":"Test","sku":"TEST-001","price":99,"variations":[{"Pakovanje":"Tuba","Boje":"A1"},{"Pakovanje":"Kapsula","Boje":"B1"}]}'
```
