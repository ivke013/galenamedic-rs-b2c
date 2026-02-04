# Promotions Module

## Arhitektonski principi

### Odgovornosti
- Promotion management (Promotion model)
- Coupon code sistem (Coupon model)
- Discount rules system (PromotionRuleInterface)
- MoneyService integracija (integer-based prices)
- ActivityLog integracija

### Struktura
- `App/Models/Promotion.php` - Promotion model (rules, discounts, ActivityLog ready)
- `App/Models/Coupon.php` - Coupon model (code, usage limits, ActivityLog ready)
- `App/Services/PromotionService.php` - Business logika za promotions
- `App/Contracts/PromotionRuleInterface.php` - Interface za promotion rules
- `App/Rules/AppliesToCartRule.php` - Rule za primenu na cart
- `App/Rules/AppliesToProductRule.php` - Rule za primenu na product
- `App/Rules/MinCartTotalRule.php` - Rule za minimalnu vrednost korpe (opciono)
- `App/Rules/CustomerGroupRule.php` - Rule za customer grupe (opciono)
- `App/Actions/PercentageDiscount.php` - Action za percentage discount
- `App/Actions/FixedAmountDiscount.php` - Action za fixed amount discount
- `App/Actions/FreeShipping.php` - Action za free shipping
- `App/Providers/PromotionsServiceProvider.php` - Service provider

### Arhitektonski principi
- **Catalog nikad ne zna da postoji popust**: Catalog samo daje podatke (product, category, price)
- **Cart pita Promotions modul**: "ima li popusta?" - Cart poziva PromotionService
- **Checkout zaključava popust**: Checkout čuva snapshot primenjenih promocija
- **Orders čuva snapshot**: Order čuva snapshot primenjenih promocija (ne zavisi od kasnijih promena)
- **MoneyService obavezno**: Svi discount amounts koriste MoneyService (integer u najmanjoj jedinici)

### Kako se veže sa ostalima
- **Catalog → samo daje podatke** (product, category, price)
- **Cart → pita Promotions modul**: "ima li popusta?"
- **Checkout → zaključava popust** (snapshot)
- **Orders → čuva snapshot** primenjenih promocija
- **Catalog nikad ne zna da postoji popust**

### Promotion Statuses
- `active` - Promotion je aktivan
- `inactive` - Promotion je neaktivan
- `expired` - Promotion je istekao

### Discount Types
- `percentage` - Procenat popusta (1-100)
- `fixed` - Fiksni iznos popusta (u najmanjoj jedinici preko MoneyService)

### Eventi
Modul emituje sledeće evente:
- `PromotionApplied` - kada se promotion primeni
- `CouponApplied` - kada se coupon primeni
- `CouponRejected` - kada se coupon odbije

### Integracije
- **MoneyService**: Svi discount amounts koriste MoneyService (integer u najmanjoj jedinici)
- **Cart Module**: Cart poziva PromotionService da proveri da li ima popusta
- **Checkout Module**: Checkout čuva snapshot primenjenih promocija
- **Orders Module**: Order čuva snapshot primenjenih promocija
- **ActivityLog**: Sve izmene se loguju automatski

### Rules System
- **PromotionRuleInterface**: Interface za promotion rules
- **AppliesToCartRule**: Rule za primenu na cart
- **AppliesToProductRule**: Rule za primenu na product
- **MinCartTotalRule**: Rule za minimalnu vrednost korpe (opciono)
- **CustomerGroupRule**: Rule za customer grupe (opciono)

### Actions System
- **PercentageDiscount**: Action za percentage discount
- **FixedAmountDiscount**: Action za fixed amount discount
- **FreeShipping**: Action za free shipping
- Actions su praktičnije od hardcode discount calculation

### Extension Points
- PromotionRuleInterface omogućava dodavanje novih rule tipova
- Actions sistem omogućava dodavanje novih discount actions
- PromotionService može biti proširen kroz dependency injection
- Pluginovi mogu slušati evente za dodatne akcije
