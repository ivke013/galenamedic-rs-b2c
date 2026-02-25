# Downloadable Product – implementacija i uputstvo

## Šta je urađeno

### 1. Baza podataka

- **products** – dodate kolone: `download_limit` (int, nullable), `download_expires_in_days` (int, nullable), `download_requires_login` (boolean, default true).
- **product_downloadable_links** – dodate kolone: `link_type` ('file' | 'url'), `label` (string, nullable). Za tip "file" u `file_path` se čuva relativna putanja u storage; za "url" – pun URL.
- **order_downloads** – nova tabela: `order_id`, `order_item_id`, `product_downloadable_link_id`, `user_id`, `token` (unique), `expires_at`, `download_count`, `max_downloads`. Jedan red = jedna dozvola za preuzimanje jednog linka za jednu stavku narudžbine.

### 2. Modeli

- **Product** – fillable/casts za `download_limit`, `download_expires_in_days`, `download_requires_login`.
- **ProductDownloadableLink** – fillable za `link_type`, `label`; metode `isFile()` i `getDisplayLabel()`.
- **OrderDownload** (App\Models) – relacije ka Order, OrderItem, ProductDownloadableLink, User; metode `isExpired()`, `isLimitReached()`, `canDownload()`.

### 3. Admin (Catalog)

- **Polja forme za tip "downloadable":**
  - Sakrivena: Stock Status, Weight/Unit, Country of Manufacture, Supplier/Manufacturer.
  - Ostala: Enable, Name, SKU, Brand, Price, Special price, Visibility, Categories, SEO, Images, Related/Upsell/Cross-sell, Websites, Content.
- **Accordion "Downloads / Digitalni sadržaj":**
  - **Pravila:** Download limit (broj preuzimanja, prazno = neograničeno), Expires in days (prazno = ne ističe), Requires login (checkbox).
  - **Lista linkova (Ajax CRUD):** za svaki link – Label, Tip (Fajl / URL), Fajl (upload) ili URL, redosled; dugmad Dodaj i Obriši. Rute: GET/POST `admin/catalog/products/{product}/downloadable-links`, PUT/DELETE `.../downloadable-links/{downloadable_link}`.
- Pravila se šalju uz glavni product save (hidden/input polja u accordionu). Linkovi se upravljaju samo preko Ajax poziva (dodavanje/brisanje bez reload-a stranice).

### 4. Storefront – stranica proizvoda

- Za proizvod tipa **downloadable** prikazuje se:
  - **Badge:** "Digitalni proizvod" (iz prevoda `digital_product_badge`).
  - **Tekst:** "Preuzimanje dostupno nakon uspešne kupovine" (`download_available_after_purchase`).
- Add-to-cart ostaje kao za običan proizvod (količina + dugme "Add to cart").

### 5. Narudžbina i preuzimanje

- **Kada se plaćanje označi kao uspešno (PaymentPaid):** listener `GenerateDownloadTokensOnPaymentPaid` za datu narudžbinu učitava stavke; za svaku stavku čiji je proizvod tipa downloadable i koji ima linkove kreira jedan red u `order_downloads` po linku (token, expires_at iz pravila proizvoda, max_downloads iz pravila, user_id iz order.customer['id']).
- **Stranica "Moja preuzimanja":** `/profile/my-downloads` (samo ulogovani). Lista svih OrderDownload za trenutnog korisnika (user_id) koji još mogu da se preuzmu (canDownload i order plaćen). Za svaki red: broj narudžbine, naziv proizvoda, label linka, datum isteka (ako postoji), dugme "Preuzmi" koje vodi na secure download URL.
- **Secure download endpoint:** `GET /download/{token}`. Provera: token postoji; narudžbina ima plaćanje u statusu paid; ako je na proizvodu `download_requires_login` – korisnik mora biti ulogovan i order.customer['id'] mora odgovarati auth()->id(); provera isteka (expires_at) i limita (download_count < max_downloads). Zatim se uvećava `download_count`. Ako je link tipa "file" – stream fajla iz storage (sa imenom iz labela); ako je "url" – redirect na taj URL.

---

## Scenario / workflow

1. **Admin kreira downloadable proizvod**
   - Tip = Downloadable, unosi osnovne podatke (ime, cena, kategorije, itd.). Ne vidi polja za zalihu, težinu, zemlju, dobavljača.
   - U accordionu "Downloads / Digitalni sadržaj" postavlja pravila (limit preuzimanja, isteka, da li traži prijavu).
   - Preko forme "Dodaj link" dodaje fajlove (upload) ili URL-ove sa labelom (npr. "Uputstvo.pdf"). Lista linkova se ažurira preko Ajax-a.

2. **Kupac na storefrontu**
   - Vidi stranicu proizvoda sa badge-om "Digitalni proizvod" i tekstom da je preuzimanje dostupno nakon kupovine.
   - Dodaje proizvod u korpu i nastavlja do plaćanja kao kod običnog proizvoda.

3. **Plaćanje**
   - Kada se plaćanje označi kao uspešno (npr. gateway callback pozove `PaymentService::markAsPaid`), emituje se `PaymentPaid`.
   - Listener kreira zapise u `order_downloads` za sve downloadable stavke te narudžbine (jedan red po linku po stavci), sa tokenom, expires_at i max_downloads iz pravila proizvoda.

4. **Preuzimanje**
   - Korisnik u profilu otvara "Moja preuzimanja" (`/profile/my-downloads`). Vidi listu dostupnih preuzimanja (narudžbina, proizvod, label, dugme "Preuzmi").
   - Klik na "Preuzmi" vodi na `/download/{token}`. Aplikacija proveri token, plaćanje, (ako treba) prijavu i vlasništvo, istek i limit; zatim servira fajl ili radi redirect na URL.

---

## Šta treba da se prikazuje na frontu

### Stranica proizvoda (downloadable)

- **Badge:** kratak, uočljiv (npr. "Digitalni proizvod") ispod cene ili pored nje.
- **Poruka:** jedan red teksta: "Preuzimanje dostupno nakon uspešne kupovine".
- **Add to cart:** isto kao kod simple proizvoda – količina i dugme za dodavanje u korpu. Nema skrivanja forme.

### Moja preuzimanja (`/profile/my-downloads`)

- Naslov stranice: "Moja preuzimanja".
- Ako nema zapisa: poruka da nema dostupnih preuzimanja i da će se pojaviti nakon kupovine digitalnih proizvoda.
- Ako ima: lista (tabela ili kartice) sa za svaki red:
  - Broj narudžbine
  - Naziv proizvoda + label linka (npr. "E-knjiga — Glava 1.pdf")
  - Opciono: datum isteka (ako je postavljen)
  - Dugme/link "Preuzmi" koji vodi na `/download/{token}` (otvaranje u novom tabu je u redu).

### Order detail (opciono, ako postoji stranica detalja narudžbine)

- Za svaku stavku koja je downloadable proizvod: prikazati listu linkova (label) sa dugmetom "Preuzmi" za svaki, koristeći isti URL `/download/{token}` (token iz `order_downloads` za tu stavku i taj link).

---

## Fajlovi koje treba pogledati / izmeniti

- **Migracije:**  
  `Modules/Catalog/Database/migrations/2026_02_26_100000_add_downloadable_rules_to_products_table.php`,  
  `2026_02_26_100001_add_link_type_to_product_downloadable_links_table.php`,  
  `database/migrations/2026_02_26_100002_create_order_downloads_table.php`
- **Modeli:**  
  `Modules/Catalog/App/Models/Product.php`,  
  `Modules/Catalog/App/Models/ProductDownloadableLink.php`,  
  `app/Models/OrderDownload.php`
- **Admin:**  
  `Modules/Catalog/resources/views/products/partials/sections/_general-fields.blade.php`,  
  `Modules/Catalog/resources/views/products/form.blade.php`,  
  `Modules/Catalog/resources/views/products/partials/sections/_downloadable-section.blade.php`,  
  `Modules/Catalog/App/Http/Controllers/ProductController.php`,  
  `Modules/Catalog/App/Http/Controllers/ProductDownloadableLinkController.php`,  
  `Modules/Catalog/routes/web.php`
- **Storefront:**  
  `themes/storefront/storefront-clasic/views/product.blade.php`,  
  `themes/storefront/storefront-clasic/views/my-downloads.blade.php`
- **Plaćanje i preuzimanje:**  
  `app/Listeners/GenerateDownloadTokensOnPaymentPaid.php`,  
  `app/Providers/EventServiceProvider.php`,  
  `app/Http/Controllers/DownloadController.php`,  
  `app/Http/Controllers/MyDownloadsController.php`,  
  `routes/web.php`
- **Prevodi:**  
  `Modules/Catalog/resources/lang/en/catalog.php`,  
  `Modules/Catalog/resources/lang/sr/catalog.php`

Napomena: za "Order detail" (detalj narudžbine sa dugmadima za preuzimanje) potrebno je da postoji ruta i view za prikaz jedne narudžbine i da se u view-u za svaku downloadable stavku učitaju odgovarajući `OrderDownload` zapisi i prikažu linkovi "Preuzmi". Ako takva stranica već postoji, dovoljno je u nju dodati ovu logiku; u suprotnom treba dodati rutu, kontroler i view (npr. `GET /profile/orders/{order}`).
