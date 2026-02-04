# Customer Module

## Arhitektonski principi

### Odgovornosti
- Upravljanje registrovanim i guest customer-ima
- Customer profile management (billing/shipping addresses)
- Translatable content support (JSON strukture po jeziku)
- ActivityLog integracija
- Relationship sa User modelom za registrovan korisnike

### Struktura
- `App/Models/Customer.php` - Customer model (translatable ready, ActivityLog ready)
- `App/Http/Controllers/CustomerController.php` - CRUD operations za customer management
- `App/Http/Requests/StoreCustomerRequest.php` - Form request validation za kreiranje
- `App/Http/Requests/UpdateCustomerRequest.php` - Form request validation za ažuriranje
- `App/Services/CustomerService.php` - Business logika za customer management

### Arhitektonski principi
- **Customer može biti registrovan korisnik ili gost** - `user_id` može biti null za guest customers
- **Translatable content** - `first_name` i `last_name` se čuvaju kao JSON strukture po jeziku
- **Address management** - Billing i shipping addresses se čuvaju kao JSON strukture
- **ActivityLog ready** - Sve izmene se loguju automatski preko LogsActivity trait-a
- **Snapshot pattern** - Order modul koristi snapshot customer podataka (nezavisno od ovog modula)

### Eventi
Modul emituje sledeće evente:
- `CustomerCreated` - kada se customer kreira
- `CustomerUpdated` - kada se customer ažurira
- `CustomerDeleted` - kada se customer obriše

### Integracije
- **User Model**: Customer može biti povezan sa User modelom za registrovan korisnike
- **ActivityLog**: Sve izmene se loguju automatski (LogNames::CUSTOMER)
- **Checkout Module**: Koristi Customer koncept za checkout proces (snapshot pattern)
- **Orders Module**: Order čuva snapshot customer podataka

### Customer Statuses
- `active` - Aktivni customer
- `inactive` - Neaktivan customer
- `blocked` - Blokiran customer

### Translatable Content
- `first_name` - JSON struktura po jeziku
- `last_name` - JSON struktura po jeziku
- Fallback na default language ako prevod ne postoji

### Address Management
- `billing_address` - JSON struktura za billing address
- `shipping_address` - JSON struktura za shipping address (opciono, fallback na billing_address)

### Guest vs Registered Customers
- **Guest customers**: `user_id` je null, koriste se za guest checkout
- **Registered customers**: `user_id` povezan sa User modelom
- Customer može biti kreiran iz User modela (`Customer::fromUser()`)
- Customer može biti kreiran kao guest (`Customer::createGuest()`)

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije
- CustomerService može biti proširen kroz dependency injection
- Customer model može biti proširen kroz trait-ove
- Address struktura može biti proširena za dodatna polja

### Usage Examples

#### Create customer from user
```php
$customer = Customer::fromUser($user);
// or
$customer = $customerService->findOrCreateFromUser($user);
```

#### Create guest customer
```php
$customer = Customer::createGuest([
    'email' => 'guest@example.com',
    'phone' => '+1234567890',
    'first_name' => ['en' => 'John'],
    'last_name' => ['en' => 'Doe'],
]);
// or
$customer = $customerService->createGuest($data);
```

#### Update addresses
```php
$customerService->updateBillingAddress($customer, [
    'street' => '123 Main St',
    'city' => 'New York',
    'country' => 'US',
    // ...
]);

$customerService->updateShippingAddress($customer, [
    'street' => '456 Oak Ave',
    'city' => 'Los Angeles',
    'country' => 'US',
    // ...
]);
```

#### Get translatable name
```php
$fullName = $customer->getFullName('en'); // Get name in English
$fullName = $customer->getFullName(); // Get name in current locale
```
