# Payments Module

## Arhitektonski principi

### Odgovornosti
- Payment processing i gateway abstrakcija
- Payment entitet (Payment model) sa status lifecycle-om
- Order ↔ Payment relationship + status sync via events
- Životni ciklus plaćanja: pending → paid / failed / refunded / cancelled
- Webhooks kao obavezan deo arhitekture (Stripe, PayPal, itd.)
- Integracija sa MoneyService

### Struktura
- `App/Models/Payment.php` - Payment model (skeleton) - Payment entitet sa status lifecycle-om
- `App/Services/PaymentService.php` - Payment processing orchestration
- `App/Contracts/PaymentGatewayInterface.php` - Interface za payment gateway-ove
- `App/Gateways/CashOnDelivery.php` - COD gateway implementacija
- `App/Gateways/StripeGateway.php` - Stripe gateway implementacija
- `App/Http/Controllers/PaymentController.php` - Payment operations
- `App/Http/Controllers/WebhookController.php` - Webhook handling (Stripe, PayPal, itd.)
- `App/Listeners/SyncPaymentStatusOnOrderStatusChange.php` - Event listener za status sync

### Arhitektonski principi
- **PaymentGateway interface omogućava dodavanje novih gateway-ova**
- **Webhooks su obavezni za async payment processing**
- **Payment statusi su immutable** (ne mogu se vraćati unazad)

### Eventi
Modul emituje sledeće evente:
- `PaymentInitiated` - kada se plaćanje inicira
- `PaymentPaid` - kada se plaćanje uspešno izvrši
- `PaymentFailed` - kada plaćanje ne uspe
- `PaymentRefunded` - kada se plaćanje refundira

### Payment Statuses
- `pending` - Plaćanje je inicirano, čeka na potvrdu
- `paid` - Plaćanje je uspešno izvršeno
- `failed` - Plaćanje nije uspelo
- `refunded` - Plaćanje je refundirano
- `cancelled` - Plaćanje je otkazano

### Integracije
- **MoneyService**: Svi iznosi koriste MoneyService (integer u najmanjoj jedinici)
- **Orders Module**: 
  - Order ↔ Payment relationship (Order hasMany Payments, Payment belongsTo Order)
  - Status sync via events (OrderStatusChanged → Payment status update)
  - PaymentService kreira Payment model instance kada se procesira plaćanje

### Extension Points
- Novi gateway-ovi se dodaju implementacijom PaymentGatewayInterface
- WebhookController može biti proširen sa novim gateway webhook endpoint-ima
- PaymentService može biti proširen kroz dependency injection
