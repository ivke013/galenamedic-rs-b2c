# Credit Memo / Refund Workflow – Korak po korak

Ovaj dokument opisuje kompletan tok Credit Memo (kreditne fakture) i refund procesa u B2C sistemu.

---

## Tok sistema – Redosled koraka

```
Order → Invoice → Create Credit Memo → Select items + qty → Choose refund method → Create (Draft) → Issue → Update order + inventory [+ Email]
```

---

## 1. Admin otvara porudžbinu

**Put:** Sales → Orders → View (ili direktan link na order)

**Sistem učitava:**
- Order (porudžbina)
- Order items (stavke)
- Totals (ukupne cene)
- Invoices
- Credit memos
- Payments
- Shipments

---

## 2. Provera da li postoji Invoice

**Pravilo:** Refund je moguć **samo ako postoji issued invoice**.

- Ako **nema** issued invoice → blokira se kreiranje Credit Memo
- Dugme "Create Credit Memo" se ne prikazuje
- Na create formi prikazuje se upozorenje: "Credit memo requires invoice"
- Link vodi na Order → tab Invoices

**Razlog:** Ne možeš vratiti novac koji nije naplaćen.

---

## 3. Admin klikne "Create Credit Memo"

**Put:** Order show → Create Credit Memo (ili Sales → Credit Memos → Create)

**Sistem:**
1. Učitava listu porudžbina sa issued invoice-om
2. Admin bira order
3. Prikazuje formu sa:
   - Return to stock (checkbox)
   - Warehouse (obavezno ako je return_to_stock)
   - Discount total
   - Shipping refund
   - **Adjustment refund** (dodatni refund – kompenzacija)
   - **Adjustment fee** (naknada – restocking, processing)
   - **Refund method** (online / offline)
   - **Comment** (beleška)
   - **Send email** (obaveštavanje kupca pri Issue)
   - Items tabela (qty to credit po stavci)

---

## 4. Items to Refund

Za svaku stavku admin unosi **qty_to_refund**.

**Validacija:**
- Ako `return_to_stock = true`: `0 ≤ qty_to_refund ≤ (qty_shipped - qty_credited)`
- Ako `return_to_stock = false`: `0 ≤ qty_to_refund ≤ (qty_ordered - qty_credited)`

**Max refundable** prikazuje se u tabeli.

---

## 5. Return to Stock

- **Opcija:** `return_to_stock = true | false`
- **Ako true:** pri Issue – inventory += qty_to_refund u izabrani magacin
- **Ako false:** zaliha se ne menja

**Warehouse** je obavezan kada je return_to_stock uključen.

---

## 6. Refund Shipping

- **Polje:** `shipping_refund` (u minor jedinicama, npr. 100 = 1.00 RSD)
- **Validacija:** `shipping_refund ≤ (shipping_cost - shipping_refunded)`
- `shipping_refunded` = zbir shipping_refund iz svih issued credit memos za order

---

## 7. Adjustment Refund

- **Polje:** `adjustment_refund` (minor jedinice)
- Primeri: dodatna kompenzacija, ručni adjustment
- **Formula:** `grand_refund += adjustment_refund`

---

## 8. Adjustment Fee

- **Polje:** `adjustment_fee` (minor jedinice)
- Primeri: restocking fee, processing fee
- **Formula:** `grand_refund -= adjustment_fee`

---

## 9. Izračunavanje refund iznosa

**Formula:**
```
items_refund_total = sum(item_price × qty_to_refund)
grand_refund = items_refund_total
             - discount_total
             + shipping_refund
             + adjustment_refund
             - adjustment_fee
```

**Validacija:**
`grand_refund ≤ (order_total - order_refunded_total - payment_refunded)`

---

## 10. Komentar i Email

- **Comment:** opciona beleška (interna ili za kupca)
- **Send email:** ako je `true` – pri Issue šalje se kupcu email obaveštenje o refundu

---

## 11. Odabir načina refund-a

**Refund method:**
- **Online:** preko payment gateway API (PayPal, Stripe, kartice) – za sada samo evidencija
- **Offline:** ručni refund (Cash on delivery, bank transfer) – novac se vraća ručno

**Napomena:** Credit Memo samo beleži kredit. Stvarni refund novca (online) može se izvršiti posebno na Order → Payment tab → Refund dugme.

---

## 12. Kreiranje (Draft)

- Admin submituje formu
- Sistem kreira **Credit Memo** sa statusom **draft**
- Sačuvaju se sve opcije i stavke

---

## 13. Issue Credit Memo (Finalizacija)

Admin otvara Credit Memo i klikne **Issue Credit Memo**.

**Sistem radi:**
1. `credit_memo.status = issued`
2. `order_item.qty_credited += qty_to_refund` za sve stavke
3. Ako `return_to_stock = true`: `inventory += qty_to_refund` u magacin
4. Zapis u `order_status_history`: credit_memo_issued
5. Ako `send_email = true`: šalje se **CreditMemoRefundMail** kupcu

**Order total_refunded** se automatski računa kao zbir issued credit memos + refundovanih plaćanja.

---

## 14. Evidencija

**Sistem beleži:**
- `credit_memos` (sa svim poljima)
- `credit_memo_items`
- `order_status_history`
- `order_item.qty_credited` ažuriran

---

## Pravila sistema

| # | Pravilo |
|---|---------|
| 1 | Invoice mora postojati (issued) – no invoice → no credit memo |
| 2 | Refund ne sme preći plaćeni iznos: `grand_refund ≤ order_total - total_refunded` |
| 3 | Refund količina: `qty_to_refund ≤ qty_ordered - qty_refunded` (ili qty_shipped - qty_credited ako return_to_stock) |
| 4 | Shipping refund: `shipping_refund ≤ shipping_cost - shipping_refunded` |
| 5 | Podržani višestruki partial refundovi – `total_refunded` je zbir svih issued CM + refundovanih plaćanja |

---

## Kratak tok – Rezime

1. **Order** – porudžbina postoji
2. **Invoice** – mora postojati issued invoice
3. **Create Credit Memo** – admin bira order, unosi stavke i opcije
4. **Select items + qty** – za svaku stavku qty to credit
5. **Choose refund method** – online ili offline
6. **Create (Draft)** – kreira se draft credit memo
7. **Issue** – admin izdaje credit memo
8. **Update order + inventory** – qty_credited, zaliha (ako return_to_stock), order history
9. **Email** – ako send_email, kupac dobija obaveštenje

---

## Tehničke reference

- **CreditMemoService:** `Modules\Orders\App\Services\CreditMemoService`
- **CreditMemoController:** `Modules\Orders\App\Http\Controllers\Admin\CreditMemoController`
- **CreditMemoRefundMail:** `Modules\Orders\App\Mail\CreditMemoRefundMail`
- **SendCreditMemoRefundEmail:** `Modules\Orders\App\Jobs\SendCreditMemoRefundEmail`
- **Views:** `Modules\Orders\resources\views\admin\credit-memos\`
