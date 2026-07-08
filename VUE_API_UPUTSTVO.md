# Vue / Storefront API – Uputstvo za integraciju

Ovaj dokument opisuje kako Vue frontend (u odvojenom projektu) treba da se poveže i komunicira sa B2C Storefront API-jem. Koristiti kao referencu za Cursor i implementaciju.

---

## 1. Base URL i konfiguracija

**Base URL:** `{API_BASE}/api/storefront/v1`

Primer: `https://api.example.com/api/storefront/v1` ili `http://localhost:8000/api/storefront/v1`

Konfiguracija u Vue `.env`:
```
VITE_API_BASE_URL=https://api.example.com
```

---

## 2. Headers (za sve zahteve)

| Header | Obavezan | Opis |
|--------|----------|------|
| `Content-Type` | Da (za POST/PUT) | `application/json` |
| `Accept` | Preporučeno | `application/json` |
| `X-Store-Id` | Ne | ID prodavnice (multi-store). Bez njega store se određuje po hostu. |
| `X-Cart-Token` | Za cart | Token korpe – čuvati iz response headera i slati u svakom cart zahtevu. |
| `Authorization` | Za auth rute | `Bearer {token}` – token iz login/register. |

---

## 3. Store rezolucija

- Ako host odgovara domenu store-a u backendu, store se automatski određuje.
- Za specifičan store pošalji `X-Store-Id: {id}`.
- Prvi poziv: `GET /store` da dobiješ `id`, `currency`, `locale`, `currency_symbol` itd.

---

## 4. Endpointi

### 4.1 Store

**GET /store**

Response (200):
```json
{
  "data": {
    "id": 1,
    "name": "Prodavnica",
    "code": "DEFAULT",
    "domain": "shop.local",
    "currency": "RSD",
    "currency_symbol": "din.",
    "locale": "sr",
    "timezone": "Europe/Belgrade"
  }
}
```

---

### 4.2 Meni

**GET /menus/{location}**

`{location}`: `header`, `footer` itd.

Response (200):
```json
{
  "id": 1,
  "location": "header",
  "name": "Main Menu",
  "items": [
    {
      "id": 1,
      "label": "Početna",
      "url": "/",
      "type": "custom",
      "open_in_new_tab": false,
      "entity_id": null,
      "entity_type": null,
      "children": []
    }
  ]
}
```

---

### 4.3 Home

**GET /home**

Response (200):
```json
{
  "featured_products": { "data": [...] },
  "latest_products": { "data": [...] },
  "featured_categories": { "data": [...] },
  "brands": { "data": [...] }
}
```

Svaki `{ "data": [...] }` je Laravel API Resource – `data` sadrži niz objekata.

---

### 4.4 Kategorije

**GET /categories** – lista root kategorija

Response (200):
```json
{
  "categories": {
    "data": [
      {
        "id": 1,
        "name": "Kategorija",
        "slug": "kategorija",
        "url_path": "/kategorija",
        "image_url": "https://...",
        "description_above": null,
        "description_below": null,
        "children": { "data": [] },
        "display_mode": "products_and_page",
        "is_anchor": false
      }
    ]
  }
}
```

**GET /categories/{id}** – detalji kategorije + proizvodi

Query parametri:
- `sort`: `position` | `name` | `price` | `newest`
- `dir`: `asc` | `desc`
- `per_page`: 1–48 (default 12)
- `filter_{attributeId}`: filteri (array ili vrednost)

Response (200):
```json
{
  "category": { ... },
  "products": {
    "data": [...],
    "current_page": 1,
    "last_page": 3,
    "per_page": 12,
    "total": 35
  },
  "filterable_attributes": [
    {
      "id": 1,
      "name": "Boja",
      "code": "color",
      "values": ["Crna", "Bela"]
    }
  ]
}
```

---

### 4.5 Proizvodi

**GET /products/search**

Query parametri:
- `q` – string pretrage
- `per_page` – 1–48
- `sort` – `newest` | `name` | `price`
- `dir` – `asc` | `desc`

Response (200):
```json
{
  "query": "test",
  "data": [...],
  "current_page": 1,
  "last_page": 1,
  "per_page": 12,
  "total": 5
}
```

**GET /products/{id}**

Response (200):
```json
{
  "id": 1,
  "sku": "PROD-001",
  "name": "Proizvod",
  "short_description": "...",
  "description": "...",
  "price": 999.99,
  "special_price": 799.99,
  "vat_rate": 20,
  "type": "simple",
  "url_path": "product/proizvod-slug",
  "image_url": "https://...",
  "images": ["https://..."],
  "enabled": true,
  "brand": { "id": 1, "name": "...", "slug": "...", "url_path": "...", "logo_url": "..." },
  "variants": [],
  "related_products": { "data": [...] },
  "grouped_products": { "data": [...] }
}
```

Za configurable proizvode: `variants` sadrži podatke o varijantama.

---

### 4.6 Brendovi

**GET /brands**

Response (200):
```json
{
  "brands": { "data": [...] }
}
```

**GET /brands/{id}**

Query: `per_page` – 1–48

Response (200):
```json
{
  "brand": { "id": 1, "name": "...", "slug": "...", "url_path": "...", "logo_url": "..." },
  "products": {
    "data": [...],
    "current_page": 1,
    "last_page": 1,
    "per_page": 12,
    "total": 10
  }
}
```

---

### 4.7 Auth

**POST /login**

Body:
```json
{
  "email": "user@example.com",
  "password": "password"
}
```

Response (200):
```json
{
  "token": "1|abc123...",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "User Name",
    "email": "user@example.com",
    "email_verified_at": "2024-01-01T00:00:00.000000Z"
  },
  "customer": {
    "id": 1,
    "first_name": "User Name",
    "email": "user@example.com",
    "store_id": 1
  }
}
```

Response 422 (validaciona greška):
```json
{
  "message": "The given data was invalid.",
  "errors": { "email": ["These credentials do not match our records."] }
}
```

**POST /register**

Body:
```json
{
  "first_name": "John",
  "last_name": "Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "terms": true
}
```

`terms` je obavezan ako backend zahteva prihvat uslova.

Response (201): isto kao login.

**POST /logout** (zahtevava auth)

Headers: `Authorization: Bearer {token}`

Response (200):
```json
{
  "message": "Logged out successfully"
}
```

**GET /user** (zahtevava auth)

Headers: `Authorization: Bearer {token}`

Response (200):
```json
{
  "user": { ... },
  "customer": { ... }
}
```

---

### 4.8 Korpa

Svi cart zahtevi treba da šalju `X-Cart-Token` ako frontend radi na drugom domenu od API-ja. Token se dobija iz response headera `X-Cart-Token` pri prvom cart zahtevu i čuva (npr. u `localStorage`).

**GET /cart**

Response (200): Header `X-Cart-Token` ako je nov token generisan.

Body:
```json
{
  "data": {
    "items": [
      {
        "index": 0,
        "product_id": 1,
        "product_variant_id": null,
        "quantity": 2,
        "price": 9990,
        "vat_rate": 20,
        "product_name": "Proizvod",
        "price_formatted": "99.90 din.",
        "line_total_formatted": "199.80 din.",
        "bundle_children": []
      }
    ],
    "subtotal": 19980,
    "subtotal_formatted": "199.80 din.",
    "total_vat": 3996,
    "total": 23976,
    "total_formatted": "239.76 din.",
    "item_count": 2
  }
}
```

Napomena: `price`, `subtotal`, `total` su u najmanjoj jedinici (npr. para za RSD).

**POST /cart** – dodaj u korpu

Body:
```json
{
  "product_id": 1,
  "product_variant_id": null,
  "quantity": 2,
  "price": 99.90,
  "vat_rate": 20,
  "bundle_selections": null
}
```

- `price` – decimal (99.90), backend konvertuje u najmanju jedinicu.
- `product_variant_id` – za configurable proizvode.
- `bundle_selections` – JSON string za bundle, npr. `[{"option_id":1,"product_id":2,"qty":1}]`.

Response (201): isti format kao GET /cart + header `X-Cart-Token` ako nov token.

**PUT /cart/{productId}** – ažuriraj količinu

Body:
```json
{
  "quantity": 3,
  "product_variant_id": null,
  "bundle_selections": null
}
```

**DELETE /cart/{productId}** – ukloni iz korpe

Query: `product_variant_id`, `bundle_selections` (JSON string) – opciono za preciziranje stavke.

**POST /cart/clear** – isprazni korpu

Response (200): prazna korpa, isti format kao GET /cart.

---

## 5. Primer Axios klijenta (Vue 3 + Composition API)

```javascript
// api/client.js
import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL + '/api/storefront/v1',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
})

// Opciono: X-Store-Id
api.defaults.headers.common['X-Store-Id'] = import.meta.env.VITE_STORE_ID || ''

// Auth token
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  const cartToken = localStorage.getItem('cart_token')
  if (cartToken && config.url?.includes('cart')) {
    config.headers['X-Cart-Token'] = cartToken
  }
  return config
})

// Čuvanje X-Cart-Token iz response-a
api.interceptors.response.use(
  (response) => {
    const cartToken = response.headers['x-cart-token']
    if (cartToken) {
      localStorage.setItem('cart_token', cartToken)
    }
    return response
  },
  (error) => Promise.reject(error)
)

export default api
```

Upotreba:
```javascript
// store
const { data } = await api.get('/store')

// login
const { data } = await api.post('/login', { email, password })
localStorage.setItem('auth_token', data.token)

// cart
const { data } = await api.get('/cart')
// ili
await api.post('/cart', { product_id: 1, quantity: 1, price: 99.90 })
```

---

## 6. CORS

- Backend CORS je omogućen za `api/*`.
- Za cross-origin frontend, backend mora da expozuje `X-Cart-Token` u CORS (`Access-Control-Expose-Headers`) kako bi frontend mogao da ga pročita iz response headera.

---

## 7. HTTP status kodovi i greške

| Kod | Opis |
|-----|------|
| 200 | Uspeh |
| 201 | Kreirano (register, POST cart) |
| 401 | Nije autentifikovan (logout, user) |
| 404 | Nije pronađeno (store, product, category...) |
| 422 | Validaciona greška (login, register, cart) |
| 503 | Nema konfigurisane prodavnice |

Format greške (422):
```json
{
  "message": "...",
  "errors": {
    "field": ["Poruka greške"]
  }
}
```

---

## 8. Redosled implementacije u Vue projektu

1. **Store config** – `GET /store` za base, currency, locale
2. **Meni** – `GET /menus/header`, `GET /menus/footer`
3. **Home** – `GET /home`
4. **Kategorije** – `GET /categories`, `GET /categories/{id}`
5. **Proizvodi** – `GET /products/{id}`, `GET /products/search`
6. **Brendovi** – `GET /brands`, `GET /brands/{id}`
7. **Auth** – login, register, logout, user
8. **Cart** – sa `X-Cart-Token` i perzistencijom u localStorage
