# Replenishment: Auto vs Manual – tok i implementacija

## Šta je urađeno

### 1. Kolona `source` u replenishment narudžbinama
- **Migracija:** `2026_03_03_100000_add_source_to_replenishment_orders.php`
- Vrednosti: `manual` (podrazumevano) | `auto`
- **Backfill:** `2026_03_03_100001_backfill_source_auto_replenishments.php` – postojeće auto narudžbine (notes LIKE 'Auto-generated%') dobijaju `source = 'auto'`

### 2. Auto-replenishment – postavljanje dobavljača
- **Uslov:** Ako svi proizvodi u narudžbini imaju istog dobavljača → `supplier_id` se postavlja na narudžbinu
- **Ako nisu svi isti ili neki nemaju dobavljača:** `supplier_id` ostaje prazan da je vidljivo da treba ručno izabrati

**Izmenjeni fajlovi:**
- `AutoReplenishOnStockLow` (listener) – pri kreiranju/dodavanju stavki računaju se supplier_ids, postavlja se samo ako su svi isti
- `AutoReplenishCommand` – pri kreiranju narudžbine postavlja se `supplier_id` ako svi warehouse stocks imaju istog dobavljača

### 3. Ručno kreirane narudžbine
- `ReplenishmentController::store` – sada eksplicitno postavlja `source = 'manual'`

### 4. Tabela replenishments – nova kolona i prošireni filteri
- **Nova kolona:** Source – badge "Auto" (plavo) ili "Manual" (sivo)
- **Filteri:**
  - Warehouse
  - Supplier
  - Status (draft, ordered, …)
  - Source (Manual / Auto)
  - PO Number (tekst)
  - From (datum kreiranja)
  - To (datum kreiranja)

---

## Tok rada

### Auto narudžbina (event-driven)
1. Zalihe padnu ispod reorder point-a → event `StockDecremented`
2. Listener `AutoReplenishOnStockLow`:
   - Traži postojeću draft auto narudžbinu za taj warehouse (notes LIKE 'Auto-generated%')
   - Ako ne postoji → kreira novu sa `source=auto`, `supplier_id` iz prvog proizvoda (ako ima)
   - Ako postoji → dodaje stavku, pa ponovo računa `supplier_id` iz svih stavki
   - Ako su svi proizvodi od istog dobavljača → `supplier_id` se postavlja
   - Ako su različiti ili neki nemaju dobavljača → `supplier_id = null`

### Auto narudžbina (command)
1. Pokretanje: `php artisan inventory:auto-replenish`
2. Command:
   - Grupiše stocks ispod reorder point-a po warehouse
   - Za svaki warehouse kreira jednu narudžbinu sa `source=auto`
   - Iz svih stavki izračunava: ako svi imaju istog dobavljača → `supplier_id`, inače null
   - Kreira stavke i povećava `incoming` na stock-u

### Ručna narudžbina
1. Korisnik otvara Create replenishment (form ili Order by Supplier)
2. Bira warehouse, supplier (opciono), unosi stavke
3. Pri submit-u se kreira narudžbina sa `source=manual` i `supplier_id` iz forme

### Prikaz i filtriranje
- Index replenishments prikazuje kolonu Source (Auto/Manual)
- Filter po source omogućava prikaz samo auto ili samo manual narudžbina
- Filter po supplier, datum i PO broj omogućavaju detaljnije pretraživanje
