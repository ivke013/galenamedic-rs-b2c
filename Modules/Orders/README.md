# Orders Module

## Arhitektonski principi

### Odgovornosti
- Order predstavlja porudžbinu sa statusima (pending, processing, shipped, delivered, cancelled)
- OrderItem predstavlja snapshot proizvoda u trenutku kupovine
- OrderItem čuva: naziv proizvoda, cenu, PDV, količinu, ukupnu vrednost (snapshot)
- Integracija sa MoneyService za totals

### Struktura
- `App/Models/Order.php` - Order model (statusi, customer snapshot, address snapshot)
- `App/Models/OrderItem.php` - OrderItem model (snapshot proizvoda u trenutku kupovine)
- `App/Services/OrderService.php` - Order management i status transitions
- `App/Http/Controllers/OrderController.php` - Order CRUD operations

### Arhitektonski principi
- **OrderItem je immutable snapshot** - ne menja se ako se proizvod promeni kasnije
- **Order sadrži sve potrebne podatke za historiju** (customer, address, items)
- **Order čuva snapshot customer i address podataka** - ne zavisi od kasnijih promena user profila

### Eventi
Modul emituje sledeće evente:
- `OrderPlaced` - kada se porudžbina kreira
- `OrderStatusChanged` - kada se status porudžbine promeni
- `OrderCancelled` - kada se porudžbina otkaže

### Integracije
- **MoneyService**: Svi totals koriste MoneyService (integer u najmanjoj jedinici)
- **Checkout Module**: Kreira order nakon uspešnog checkout-a
- **Payments Module**: Integracija sa payment status-om
- **Shipping Module**: Integracija sa shipping status-om

### Order Statuses
- `pending` - Porudžbina je kreirana, čeka na plaćanje
- `processing` - Porudžbina se obrađuje
- `shipped` - Porudžbina je poslata
- `delivered` - Porudžbina je isporučena
- `cancelled` - Porudžbina je otkazana

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije
- OrderService može biti proširen kroz dependency injection
- Order statusi mogu biti prošireni
