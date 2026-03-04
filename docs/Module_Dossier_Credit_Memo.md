# Module Dossier: Credit Memo

## Pregled

Credit Memo modul omogućava kreiranje kreditnih faktura za porudžbine – dokumenta koja kreditiraju kupca bez automatskog refundiranja plaćanja. Može ili vratiti zalihu u magacin (return_to_stock) ili samo kreditirati na papiru.

**Bez TAX/PDV sistema** – totals: subtotal - discount_total + shipping_refund = grand_total

---

## Entiteti

### CreditMemo
- `order_id`, `invoice_id` (nullable)
- `number` (unique)
- `status`: draft | issued | voided
- `issued_at`, `voided_at` (nullable)
- `subtotal`, `discount_total`, `shipping_refund`, `total` (grand_total)
- `total_vat` (zadržan za backward compat, ne koristi se)
- `currency`
- `return_to_stock` (boolean)
- `warehouse_id` (nullable, obavezno kad return_to_stock=true)

### CreditMemoItem
- `credit_memo_id`, `order_item_id`
- `qty`, `price`, `total`
- `vat_amount` (zadržan za compat, 0)

### OrderItem (extended)
- `qty_credited` – kreditirano putem Credit Memo / RMA
- `qty_refunded` – novac vraćen putem Payment Refund

---

## Flow

```
Create (draft) → Issue → [Void]
```

1. **Create:** Admin bira order, opcije (return_to_stock, warehouse, discount_total, shipping_refund), stavke i količine
2. **Issue:** Ako return_to_stock=true i warehouse_id postoji: InventoryService.returnStockForOrderItems; uvek inkrementira qty_credited
3. **Void:** Samo za issued. Ako return_to_stock=true: takeStockForOrderItems (reverse); uvek smanji qty_credited

---

## Totals formula

- **grand_total** = subtotal - discount_total + shipping_refund
- Bez total_vat / vat_amount u kalkulaciji

---

## Limit po itemu

- **return_to_stock=true:** max = qty_shipped - qty_credited
- **return_to_stock=false:** max = qty_ordered - qty_credited

---

## Tehnički reference

| Komponenta | Fajl |
|------------|------|
| Model | `Modules/Orders/App/Models/CreditMemo.php` |
| CreditMemoItem | `Modules/Orders/App/Models/CreditMemoItem.php` |
| Service | `Modules/Orders/App/Services/CreditMemoService.php` |
| Controller | `Modules/Orders/App/Http/Controllers/Admin/CreditMemoController.php` |
| InventoryService | `returnStockForOrderItems`, `takeStockForOrderItems` |
