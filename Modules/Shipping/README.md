# Shipping Module

## Arhitektonski principi

### Odgovornosti
- Shipping method management (više metoda: FlatRate, FreeShipping, Courier API)
- Shipping calculation (cena, vreme dostave)
- ShippingMethod koncept - ekstenzibilan za nove metode
- Integracija sa MoneyService

### Struktura
- `App/Services/ShippingService.php` - Shipping calculation i method selection
- `App/Contracts/ShippingMethodInterface.php` - Interface za shipping metode
- `App/Methods/FlatRate.php` - Flat rate shipping method
- `App/Methods/FreeShipping.php` - Free shipping method
- `App/Methods/CourierApi.php` - Courier API integration (skeleton)

### Arhitektonski principi
- **ShippingMethod interface omogućava dodavanje novih metoda**
- **ShippingService vraća dostupne metode i cene**
- **Ne implementirati konkretne kalkulacije - samo strukturu**

### Eventi
Modul emituje sledeće evente:
- `ShippingMethodSelected` - kada se shipping metoda izabere
- `ShippingCalculated` - kada se shipping cena izračuna

### Integracije
- **MoneyService**: Svi iznosi koriste MoneyService (integer u najmanjoj jedinici)
- **Cart Module**: Koristi cart items za kalkulaciju

### Extension Points
- Novi shipping metodi se dodaju implementacijom ShippingMethodInterface
- ShippingService može biti proširen kroz dependency injection
- CourierApi može biti proširen sa konkretnom implementacijom
