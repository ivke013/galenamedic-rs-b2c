# Cart Module

## Arhitektonski principi

### Odgovornosti
- Upravljanje shopping cart-om (session ili cookie)
- Integracija sa MoneyService za kalkulacije
- Cart item management (add, remove, update, clear)

### Struktura
- `App/Services/CartService.php` - Session/cookie based cart management
- `App/Http/Controllers/CartController.php` - Add, remove, update, clear operations

### Eventi
Modul emituje sledeće evente:
- `CartUpdated` - kada se korpa ažurira
- `CartItemAdded` - kada se proizvod doda u korpu
- `CartItemRemoved` - kada se proizvod ukloni iz korpe
- `CartCleared` - kada se korpa isprazni

### Integracije
- **MoneyService**: Svi kalkulacije koriste MoneyService (integer u najmanjoj jedinici)
- **Session Storage**: Cart se čuva u session-u (može biti prošireno na cookie ili database)

### Kalkulacije
- Subtotal (bez PDV-a)
- Total VAT (ukupan PDV)
- Total (sa PDV-om)
- Item count

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije (npr. inventory reservation)
- Cart storage može biti proširen (database, Redis, itd.)
- CartService može biti proširen kroz dependency injection
