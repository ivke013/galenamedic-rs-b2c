# RMA, Credit Memo i Return Stock – Uputstvo za korišćenje

## Pregled

Ovaj dokument opisuje rad sa modulima RMA (Reklamacije), Credit Memo (Kreditne fakture) i automatskim vraćanjem zalhe pri refundu.

---

## 1. Return Stock on Payment Refunded

**Svrha:** Kada admin refundira pun iznos plaćanja, zaliha se automatski vraća u magacin.

**Workflow:**
1. Admin na stranici Order → tab **Payment** → klikne **Refund** pored plaćanja sa statusom `paid`
2. Event `PaymentRefunded` se emituje
3. Listener `ReturnStockOnPaymentRefunded` automatski vraća svu otpremljenu robu u zalihu i ažurira `qty_refunded` na order items
4. Ako su sva plaćanja refundirana, `order.payment_status` se postavlja na `refunded`, i akcija se zapisuje u order history

**Napomena:** Samo **pun refund** (iznos refunda >= ukupna vrednost porudžbine) podstiče vraćanje zalhe. Za parcijalne refunde koristite Credit Memo.

---

## 2. Credit Memo (Kreditna faktura)

**Svrha:** Dokument koji „poništava“ deo fakture – može ili vraćati zalihu za izabrane stavke (return_to_stock) ili samo kreditirati bez vraćanja zalibe. Ne refundira automatski plaćanje.

**Totals:** subtotal - discount_total + shipping_refund = grand_total (bez PDV-a)

**Polja:**
- `return_to_stock` (boolean): da li da vrati zalihu u magacin pri Issue
- `warehouse_id` (obavezno kad return_to_stock=true)
- `discount_total`, `shipping_refund` (minor units)

**Statusi:** draft → issued (ili voided)

### Korak po korak

1. Admin: **Sales > Credit Memos > Create Credit Memo**
2. Izaberite porudžbinu (Order)
3. Opcije: **Return to stock** (checkbox), **Warehouse** (obavezno kad return_to_stock), discount_total, shipping_refund
4. Za svaku stavku unesite količinu za kredit:
   - **return_to_stock=true:** max = `qty_shipped - qty_credited`
   - **return_to_stock=false:** max = `qty_ordered - qty_credited`
5. Sačuvajte (Credit Memo ostaje u statusu **Draft**)
6. Otvorite Credit Memo i kliknite **Issue Credit Memo**
7. Ako return_to_stock=true: zaliha se vraća u magacin; uvek se ažurira `OrderItem.qty_credited`
8. (Opciono) Admin ručno refundira plaćanje na Order stranici (tab Payment → Refund) – ažurira `qty_refunded`
9. **Void:** Za issued Credit Memo – reverse inventory (ako return_to_stock), smanji qty_credited, status → voided

**Razlika qty_credited vs qty_refunded:**
- `qty_credited` = kreditirano putem Credit Memo / RMA (dokument, eventualno vraćanje zalibe)
- `qty_refunded` = novac vraćen putem Payment Refund

---

## 3. RMA (Reklamacije)

**Svrha:** Upravljanje povratom robe – od zahteva do primitka i vraćanja zalhe.

### Korak po korak

1. Admin: **Sales > RMA (Reklamacije) > Create RMA**
2. Izaberite porudžbinu
3. Unesite razlog i napomenu (opciono)
4. Za svaku stavku unesite `qty_requested` (količinu za povrat)
5. Sačuvajte – RMA dobija status **Pending**
6. Admin: **Approve** – RMA prelazi u **Approved**
7. Kupac šalje robu nazad
8. Admin: **Mark as Received** – otvara se modal sa unosom `qty_received` po stavci
9. Potvrdite – zaliha se vraća u magacin, `OrderItem.qty_credited` se ažurira, RMA prelazi u **Received**
10. (Opciono) Admin refundira plaćanje na Order stranici

**Statusi RMA:** Pending → Approved → Received (ili Rejected)

---

## 4. Prioritet akcija

| Akcija | Put | Kada koristiti |
|--------|-----|----------------|
| Full refund | Payment refund → `ReturnStockOnPaymentRefunded` | Direktan pun refund plaćanja |
| Parcijalni refund | Credit Memo | Refund samo određenih stavki / količina |
| Povrat robe | RMA | Kupac šalje robu nazad, zatim se vraća zaliha |

---

## 5. Prevodi (sr / en)

### Credit Memo
- EN: Credit Memo, Credit Memos, Create Credit Memo, Issue Credit Memo, Draft, Issued
- SR: Kreditna faktura, Kreditne fakture, Kreiraj kreditnu fakturu, Izdaj kreditnu fakturu, Nacrt, Izdato

### RMA
- EN: RMA, Return requests, Pending, Approved, Received, Rejected, Create RMA, Mark as Received
- SR: Reklamacije, Na čekanju, Odobreno, Primljeno, Odbijeno, Kreiraj reklamaciju, Označi kao primljeno

---

## 6. Tehnički reference

- **ReturnStockOnPaymentRefunded:** `Modules\Inventory\App\Listeners\ReturnStockOnPaymentRefunded`
- **InventoryService::returnStockForRefundedOrder:** full refund
- **InventoryService::returnStockForOrderItems:** Credit Memo / RMA (item-level), inkrementira `qty_credited`
- **InventoryService::takeStockForOrderItems:** Void Credit Memo (reverse inventory)
- **CreditMemoService:** `Modules\Orders\App\Services\CreditMemoService`
- **RmaService:** `Modules\Rma\App\Services\RmaService`

---

## 7. Order stranica – novi elementi (implementirano)

- **Tab Overview – Items tabela:** Kolone Qty shipped, Qty credited, Qty refunded, Max refundable
- **Tab Credit Memos:** Lista credit memos za porudžbinu, link Create Credit Memo
- **Tab Payment:** Dugme **Refund** pored plaćanja sa statusom `paid` – pokreće pun refund i ReturnStockOnPaymentRefunded
- **Tab History:** Akcije `credit_memo_issued`, `rma_received`, `payment_refunded` zapisuju se u order_status_histories
