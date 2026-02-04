# Checkout Module

## Arhitektonski principi

### Odgovornosti
- Orchestration checkout procesa
- Customer i Address snapshot koncept
- Integracija sa Cart, Payments, Shipping modulima

### Struktura
- `App/Services/CheckoutService.php` - Checkout proces orchestration
- `App/Http/Controllers/CheckoutController.php` - Checkout flow (steps)
- `App/Models/Customer.php` - Customer koncept (registrovan ili gost)
- `App/Models/Address.php` - Address koncept (billing/shipping)

### Arhitektonski principi
- **Order mora čuvati snapshot customer i address podataka**
- **Order ne zavisi od kasnijih promena user profila**
- **Customer može biti registrovan korisnik ili gost (guest checkout)**

### Eventi
Modul emituje sledeće evente:
- `CheckoutStarted` - kada korisnik započne checkout proces
- `CheckoutCompleted` - kada se checkout proces uspešno završi (order created)
- `CheckoutFailed` - kada checkout proces ne uspe

### Integracije
- **Cart Module**: Koristi CartService za dobijanje cart podataka
- **Orders Module**: Kreira order nakon uspešnog checkout-a
- **Payments Module**: Integracija sa payment processing-om
- **Shipping Module**: Integracija sa shipping calculation-om

### Snapshot Pattern
- Customer i Address podaci se čuvaju kao snapshot u Order modelu
- Ovo omogućava da Order ne zavisi od kasnijih promena user profila
- Snapshot se kreira u trenutku checkout-a

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije
- CheckoutService može biti proširen kroz dependency injection
- Checkout flow može biti proširen sa dodatnim koracima
