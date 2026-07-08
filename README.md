# B2C Modular Skeleton Architecture

[![Laravel](https://img.shields.io/badge/Laravel-10.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.1+-blue.svg)](https://php.net)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

**White-label B2C e-commerce platforma sa modularnom skeleton arhitekturom, spremna za prodaju.**

## 📋 Sadržaj

- [Opis Projekta](#opis-projekta)
- [Zahtevi](#zahtevi)
- [Instalacija](#instalacija)
- [Arhitektura](#arhitektura)
- [Moduli](#moduli)
- [Core Services](#core-services)
- [Events System](#events-system)
- [Settings System](#settings-system)
- [Localization](#localization)
- [Permissions & Roles](#permissions--roles)
- [Teme](#teme)
- [Extension Points](#extension-points)
- [Struktura Projekta](#struktura-projekta)
- [Razvoj](#razvoj)
- [Licenca](#licenca)

## 🎯 Opis Projekta

B2C Modular Skeleton Architecture je **skeleton arhitektura** za white-label B2C e-commerce platformu. Projektat je dizajniran sa fokusom na:

- **Modularnost**: Svaki modul je nezavisan i može biti proširen bez modifikacije core koda
- **Event-Driven**: Plugin-ready arhitektura kroz evente
- **Interface-Based**: Gateway-ovi i metode koriste interface-e za ekstenzibilnost
- **Money as Integer**: Zabranjeno float za novac, sve preko MoneyService
- **Snapshot Pattern**: Order i OrderItem čuvaju snapshot podataka
- **Translatable by Design**: JSON strukture za prevode, ne translation tabele
- **Permission-Based Access**: Svaki modul i settings tab ima svoje permisije
- **White-Label Ready**: Svi brand elementi kroz Settings (logo, colors, itd.)

### ⚠️ Važno

Ovo je **SKELETON ARHITEKTURA** - bez migracija i konkretne implementacije. Fokus je na strukturi, odgovornostima, servisima, eventima i ekstenzibilnosti. Svi moduli su spremni za implementaciju, ali ne sadrže konkretnu business logiku.

## 📦 Zahtevi

### Neophodni paketi

- **PHP** >= 8.1
- **Composer** >= 2.0
- **Node.js** >= 18.x
- **npm** >= 9.x ili **yarn**
- **MySQL** >= 8.0 ili **PostgreSQL** >= 13
- **Git**

### PHP Ekstenzije

- BCMath
- Ctype
- Fileinfo
- JSON
- Mbstring
- OpenSSL
- PDO
- Tokenizer
- XML

### Composer Paketi

Glavni paketi (automatski instaliraju se sa `composer install`):

- `laravel/framework` ^10.10 - Laravel framework
- `nwidart/laravel-modules` ^10.0 - Modularna arhitektura
- `spatie/laravel-activitylog` ^4.11 - Activity logging
- `spatie/laravel-medialibrary` ^10.15 - Media management
- `spatie/laravel-permission` ^6.24 - Permissions & Roles
- `spatie/laravel-settings` ^3.4 - Settings management
- `igaster/laravel-theme` ^2.0 - Theme system
- `laravel/sanctum` ^3.3 - API authentication

### Node.js Paketi

- `vite` ^5.0.0 - Build tool
- `tailwindcss` ^3.1.0 - CSS framework
- `alpinejs` ^3.4.2 - JavaScript framework
- `axios` ^1.6.4 - HTTP client

## 🚀 Instalacija

### 1. Kloniranje repozitorijuma

```bash
git clone https://github.com/ivke013/B2C.git
cd B2C
```

### 2. Instalacija PHP zavisnosti

```bash
composer install
```

### 3. Instalacija Node.js zavisnosti

```bash
npm install
# ili
yarn install
```

### 4. Konfiguracija okruženja

```bash
cp .env.example .env
php artisan key:generate
```

### 5. Konfiguracija baze podataka

Uredite `.env` fajl i postavite:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=b2c
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Pokretanje migracija

```bash
php artisan migrate
```

### 7. Pokretanje seeder-a

```bash
# Roles i Permissions
php artisan db:seed --class=RolesAndPermissionsSeeder

# Opciono: Seed za test podatke (ako postoje)
php artisan db:seed
```

### 8. Build assets

```bash
# Development
npm run dev

# Production
npm run build
```

### 9. Pokretanje servera

```bash
php artisan serve
```

Aplikacija će biti dostupna na `http://localhost:8000`

## 🏗️ Arhitektura

### Modularna Struktura

Projektat koristi **nwidart/laravel-modules** za modularnu arhitekturu. Svaki modul je nezavisan i ima svoju strukturu:

```
Modules/
├── Catalog/          # Proizvodi, kategorije, atributi, varijante
├── Cart/             # Shopping cart management
├── Checkout/         # Checkout proces
├── Orders/           # Order management
├── Payments/         # Payment processing
├── Shipping/         # Shipping methods
├── Cms/              # CMS stranice
├── Settings/         # Settings management
├── Media/            # Media upload i management
├── Plugins/          # Plugin management sistem
├── Customer/         # Customer management
├── Reviews/          # Product reviews
├── Blog/             # Blog posts
└── Promotions/       # Promotions i coupons
```

### Arhitektonski Principi

1. **Separation of Concerns** - Svaki modul ima jasno definisane odgovornosti
2. **Event-Driven** - Plugin-ready arhitektura kroz evente
3. **Interface-Based** - Gateway-ovi i metode koriste interface-e za ekstenzibilnost
4. **Money as Integer** - Zabranjeno float za novac, sve preko MoneyService
5. **Snapshot Pattern** - Order i OrderItem čuvaju snapshot podataka
6. **Translatable by Design** - JSON strukture za prevode, ne translation tabele
7. **Permission-Based Access** - Svaki modul i settings tab ima svoje permisije
8. **White-Label Ready** - Svi brand elementi kroz Settings (logo, colors, itd.)

## 📚 Moduli

### 1. Catalog Module

**Odgovornosti:**
- Upravljanje proizvodima i kategorijama
- Translatable sadržaj (JSON strukture po jeziku)
- Integracija sa MoneyService za cene
- Product listing & filtering (atributi/brand/tag filteri)
- Variant pricing/stock hooks

**Struktura:**
- `Models/Product.php` - Product model (translatable, MediaLibrary ready, ActivityLog ready)
- `Models/Category.php` - Category model (translatable, ActivityLog ready)
- `Models/Brand.php` - Brand model (ActivityLog ready)
- `Models/Attribute.php` - Attribute model (ActivityLog ready)
- `Models/AttributeValue.php` - AttributeValue model (ActivityLog ready)
- `Models/ProductVariant.php` - ProductVariant model (SKU varijante, ActivityLog ready)
- `Services/ProductService.php` - Business logika za proizvode
- `Services/CategoryService.php` - Business logika za kategorije

**Eventi:**
- `ProductCreated`, `ProductUpdated`, `ProductDeleted`
- `CategoryCreated`, `CategoryUpdated`, `CategoryDeleted`

**Dokumentacija:** `Modules/Catalog/README.md`

### 2. Cart Module

**Odgovornosti:**
- Upravljanje shopping cart-om (session ili cookie)
- Integracija sa MoneyService za kalkulacije
- Integracija sa Promotions modulom za popuste

**Struktura:**
- `Services/CartService.php` - Session/cookie based cart management
- `Http/Controllers/CartController.php` - Add, remove, update, clear operations

**Eventi:**
- `CartUpdated`, `CartItemAdded`, `CartItemRemoved`, `CartCleared`

**Dokumentacija:** `Modules/Cart/README.md`

### 3. Checkout Module

**Odgovornosti:**
- Orchestration checkout procesa
- Customer i Address snapshot koncept (Order čuva snapshot, ne zavisi od kasnijih promena)
- Integracija sa Cart, Payments, Shipping modulima

**Struktura:**
- `Services/CheckoutService.php` - Checkout proces orchestration
- `Http/Controllers/CheckoutController.php` - Checkout flow (steps)
- `Models/Customer.php` - Customer koncept (registrovan ili gost)
- `Models/Address.php` - Address koncept (billing/shipping)

**Arhitektonski principi:**
- Order mora čuvati snapshot customer i address podataka
- Order ne zavisi od kasnijih promena user profila
- Customer može biti registrovan korisnik ili gost (guest checkout)

**Eventi:**
- `CheckoutStarted`, `CheckoutCompleted`, `CheckoutFailed`

**Dokumentacija:** `Modules/Checkout/README.md`

### 4. Orders Module

**Odgovornosti:**
- Order predstavlja porudžbinu sa statusima (pending, processing, shipped, delivered, cancelled)
- OrderItem predstavlja snapshot proizvoda u trenutku kupovine
- OrderItem čuva: naziv proizvoda, cenu, PDV, količinu, ukupnu vrednost (snapshot)
- Integracija sa MoneyService za totals

**Struktura:**
- `Models/Order.php` - Order model (statusi, customer snapshot, address snapshot)
- `Models/OrderItem.php` - OrderItem model (snapshot proizvoda u trenutku kupovine)
- `Services/OrderService.php` - Order management i status transitions
- `Http/Controllers/OrderController.php` - Order CRUD operations

**Arhitektonski principi:**
- OrderItem je immutable snapshot - ne menja se ako se proizvod promeni kasnije
- Order sadrži sve potrebne podatke za historiju (customer, address, items)

**Eventi:**
- `OrderPlaced`, `OrderStatusChanged`, `OrderCancelled`

**Dokumentacija:** `Modules/Orders/README.md`

### 5. Payments Module

**Odgovornosti:**
- Payment processing i gateway abstrakcija
- Payment entitet (Payment model) sa status lifecycle-om
- Order ↔ Payment relationship + status sync via events
- Životni ciklus plaćanja: pending → paid / failed / refunded / cancelled
- Webhooks kao obavezan deo arhitekture (Stripe, PayPal, itd.)
- Integracija sa MoneyService

**Struktura:**
- `Models/Payment.php` - Payment model (skeleton) - Payment entitet sa status lifecycle-om
- `Services/PaymentService.php` - Payment processing orchestration
- `Contracts/PaymentGatewayInterface.php` - Interface za payment gateway-ove
- `Gateways/CashOnDelivery.php` - COD gateway implementacija
- `Gateways/StripeGateway.php` - Stripe gateway implementacija
- `Http/Controllers/PaymentController.php` - Payment operations
- `Http/Controllers/WebhookController.php` - Webhook handling (Stripe, PayPal, itd.)
- `Listeners/SyncPaymentStatusOnOrderStatusChange.php` - Event listener za status sync

**Arhitektonski principi:**
- PaymentGateway interface omogućava dodavanje novih gateway-ova
- Webhooks su obavezni za async payment processing
- Payment statusi su immutable (ne mogu se vraćati unazad)

**Eventi:**
- `PaymentInitiated`, `PaymentPaid`, `PaymentFailed`, `PaymentRefunded`

**Dokumentacija:** `Modules/Payments/README.md`

### 6. Shipping Module

**Odgovornosti:**
- Shipping method management (više metoda: FlatRate, FreeShipping, Courier API)
- Shipping calculation (cena, vreme dostave)
- ShippingMethod koncept - ekstenzibilan za nove metode
- Integracija sa MoneyService

**Struktura:**
- `Services/ShippingService.php` - Shipping calculation i method selection
- `Contracts/ShippingMethodInterface.php` - Interface za shipping metode
- `Methods/FlatRate.php` - Flat rate shipping method
- `Methods/FreeShipping.php` - Free shipping method
- `Methods/CourierApi.php` - Courier API integration (skeleton)

**Arhitektonski principi:**
- ShippingMethod interface omogućava dodavanje novih metoda
- ShippingService vraća dostupne metode i cene
- Ne implementirati konkretne kalkulacije - samo strukturu

**Eventi:**
- `ShippingMethodSelected`, `ShippingCalculated`

**Dokumentacija:** `Modules/Shipping/README.md`

### 7. Cms Module

**Odgovornosti:**
- Upravljanje CMS stranicama
- Translatable sadržaj (JSON strukture po jeziku)
- SEO podrška po jeziku (slug, meta tags)

**Struktura:**
- `Models/Page.php` - Page model (translatable, ActivityLog ready)
- `Http/Controllers/PageController.php` - Page management
- `Services/PageService.php` - Business logika

**Eventi:**
- `PageCreated`, `PageUpdated`, `PageDeleted`

**Dokumentacija:** `Modules/Cms/README.md`

### 8. Settings Module

**Odgovornosti:**
- Settings management sa tabovima
- Svaki tab ima svoj controller
- Svaki tab ima svoj permission scope (settings.store.*, settings.payments.*, itd.)
- spatie/laravel-settings se koristi kao storage sloj

**Struktura:**
- `Http/Controllers/StoreSettingsController.php` - Store tab
- `Http/Controllers/PaymentSettingsController.php` - Payments tab
- `Http/Controllers/ShippingSettingsController.php` - Shipping tab
- `Http/Controllers/ThemeSettingsController.php` - Theme tab
- `Http/Controllers/SEOSettingsController.php` - SEO tab
- `Http/Controllers/NotificationSettingsController.php` - Notifications tab
- `Http/Controllers/LocalizationSettingsController.php` - Localization tab
- `Http/Middleware/CheckSettingsPermission.php` - Permission middleware po tabu

**Settings Klase (app/Settings/):**
- `StoreSettings.php` - Store name, email, address, currency, tax settings
- `PaymentSettings.php` - Payment gateway konfiguracije (Stripe keys, PayPal, itd.)
- `ShippingSettings.php` - Shipping opcije i default metode
- `ThemeSettings.php` - Aktivna tema, logo, favicon, brand colors
- `SEOSettings.php` - Default meta tags, og tags, sitemap settings
- `NotificationSettings.php` - Email/SMS notifikacije konfiguracije
- `LocalizationSettings.php` - Default language, enabled languages, fallback

**Eventi:**
- `SettingsUpdated` - sa tab informacijom

**Dokumentacija:** `Modules/Settings/README.md`

### 9. Media Module

**Odgovornosti:**
- Univerzalni upload API (admin + opcionalno storefront)
- Validacija fajlova (konceptualno - tipovi, veličina, itd.)
- Integracija sa Spatie MediaLibrary
- Media library / browser UI je opciono (Phase 2)

**Struktura:**
- `Http/Controllers/MediaController.php` - Media management
- `Services/MediaService.php` - Media operations

**Arhitektonski principi:**
- RESTful API za upload/delete/update
- Support za različite file types (images, documents, itd.)
- Storage abstraction (local, S3, itd.)

**Eventi:**
- `MediaUploaded`

**Dokumentacija:** `Modules/Media/README.md`

### 10. Plugins Module

**Odgovornosti:**
- Upravljanje pluginovima (install, uninstall, enable, disable, update)
- Plugin discovery i registry (automatko pronalaženje pluginova u `plugins/` direktorijumu)
- Plugin lifecycle management (boot, register, activate, deactivate)
- Plugin metadata storage (naziv, verzija, autor, opis, dependencies)
- Plugin status tracking (installed, enabled, disabled, error)
- Plugin dependency resolution (provera i validacija dependencies)
- Plugin isolation (svaki plugin ima svoj namespace i ne može direktno pristupati drugim pluginovima)

**Struktura:**
- `Models/Plugin.php` - Plugin model (metadata, status, version, ActivityLog ready)
- `Http/Controllers/PluginController.php` - Plugin management (install, uninstall, enable, disable, update)
- `Services/PluginService.php` - Plugin lifecycle management
- `Services/PluginRegistry.php` - Plugin registry i discovery
- `Contracts/PluginInterface.php` - Interface koji svi pluginovi moraju implementirati

**Arhitektonski principi:**
- Pluginovi se čuvaju u `plugins/` direktorijumu (root nivo)
- Svaki plugin ima svoj direktorij sa strukturom: `plugins/{plugin-name}/`
- Plugin struktura: `composer.json`, `plugin.json` (metadata), `src/` (kod), `routes/`, `views/`, `migrations/`, `assets/`
- PluginInterface obavezuje sve pluginove da implementiraju: `boot()`, `register()`, `activate()`, `deactivate()`, `getMetadata()`
- PluginService upravlja lifecycle-om (ne dozvoljava disable ako drugi plugin zavisi od njega)
- PluginRegistry automatski pronalazi i registruje pluginove
- Pluginovi mogu slušati evente iz core sistema (event-driven integracija)
- Pluginovi mogu dodavati nove routes, views, middleware, service providers
- Pluginovi ne mogu direktno modifikovati core kod (samo kroz extension points)
- Plugin dependency system - plugin može zahtevati druge pluginove ili verzije core sistema

**Eventi:**
- `PluginInstalled`, `PluginUninstalled`, `PluginEnabled`, `PluginDisabled`, `PluginUpdated`, `PluginError`

**Dokumentacija:** `Modules/Plugins/README.md`

### 11. Customer Module

**Odgovornosti:**
- Customer management
- Customer profiles
- Customer groups (za promotions)

**Struktura:**
- `Models/Customer.php` - Customer model
- `Http/Controllers/CustomerController.php` - Customer management
- `Services/CustomerService.php` - Business logika

**Dokumentacija:** `Modules/Customer/README.md`

### 12. Reviews Module

**Odgovornosti:**
- Ratings sistem
- Moderacija komentara
- Integracija sa Product modelom

**Struktura:**
- `Models/Review.php` - Review model
- `Http/Controllers/ReviewController.php` - Review management
- `Services/ReviewService.php` - Business logika

**Dokumentacija:** `Modules/Reviews/README.md`

### 13. Blog Module

**Odgovornosti:**
- Posts, categories, tags
- Translatable content
- SEO optimizacija

**Struktura:**
- `Models/Post.php` - Blog post model
- `Models/Category.php` - Blog category model
- `Models/Tag.php` - Blog tag model
- `Http/Controllers/PostController.php` - Post management
- `Services/PostService.php` - Business logika

**Dokumentacija:** `Modules/Blog/README.md`

### 14. Promotions Module

**Odgovornosti:**
- Promotion management (Promotion model)
- Coupon code sistem (Coupon model)
- Discount rules system (PromotionRuleInterface)
- MoneyService integracija (integer-based prices)
- ActivityLog integracija

**Struktura:**
- `Models/Promotion.php` - Promotion model (rules, discounts, ActivityLog ready)
- `Models/Coupon.php` - Coupon model (code, usage limits, ActivityLog ready)
- `Services/PromotionService.php` - Business logika za promotions
- `Contracts/PromotionRuleInterface.php` - Interface za promotion rules
- `Rules/AppliesToCartRule.php` - Rule za primenu na cart
- `Rules/AppliesToProductRule.php` - Rule za primenu na product
- `Rules/MinCartTotalRule.php` - Rule za minimalnu vrednost korpe (opciono)
- `Rules/CustomerGroupRule.php` - Rule za customer grupe (opciono)
- `Actions/PercentageDiscount.php` - Action za percentage discount
- `Actions/FixedAmountDiscount.php` - Action za fixed amount discount
- `Actions/FreeShipping.php` - Action za free shipping

**Arhitektonski principi:**
- **Catalog nikad ne zna da postoji popust**: Catalog samo daje podatke (product, category, price)
- **Cart pita Promotions modul**: "ima li popusta?" - Cart poziva PromotionService
- **Checkout zaključava popust**: Checkout čuva snapshot primenjenih promocija
- **Orders čuva snapshot**: Order čuva snapshot primenjenih promocija (ne zavisi od kasnijih promena)
- **MoneyService obavezno**: Svi discount amounts koriste MoneyService (integer u najmanjoj jedinici)

**Eventi:**
- `PromotionApplied`, `CouponApplied`, `CouponRejected`

**Dokumentacija:** `Modules/Promotions/README.md`

## 🔧 Core Services

### MoneyService

**Lokacija:** `app/Services/Core/MoneyService.php`

**Odgovornosti:**
- Zabranjeno korišćenje float za novac
- Sve cene se tretiraju kao integer u najmanjoj jedinici (cents, para, itd.)
- Računanje cena, PDV-a, totals
- Formatiranje za prikaz (currency formatting)
- Konverzija valuta (skeleton za buduće)

**Korišćenje:**
- Svi moduli (Catalog, Cart, Checkout, Orders, Payments, Shipping) koriste MoneyService
- Nema direktnog rada sa float/decimal za novac

### InventoryService

**Lokacija:** `app/Services/Core/InventoryService.php`

**Odgovornosti:**
- Stock tracking kao opciona funkcionalnost
- Rezervacija stock-a tokom checkout procesa
- Oslobađanje stock-a ako payment failed ili order cancelled
- Integracija sa Product modelom (opciono)

**Arhitektonski principi:**
- Samo konceptualno - bez konkretnih polja
- Rezervacija se dešava tokom checkout flow-a
- Oslobađanje se dešava na evente (PaymentFailed, OrderCancelled)

## 📡 Events System

Events sistem omogućava **plugin-ready arhitekturu**. Svi core eventi su implementirani i pluginovi mogu slušati evente bez modifikacije core koda.

### Eventi po Modulima

**Cart Events:**
- `CartUpdated` - Kada se cart ažurira
- `CartItemAdded` - Kada se item doda u cart
- `CartItemRemoved` - Kada se item ukloni iz cart-a
- `CartCleared` - Kada se cart očisti

**Checkout Events:**
- `CheckoutStarted` - Kada checkout proces počne
- `CheckoutCompleted` - Kada checkout proces završi uspešno
- `CheckoutFailed` - Kada checkout proces ne uspe

**Orders Events:**
- `OrderPlaced` - Kada se porudžbina kreira
- `OrderStatusChanged` - Kada se status porudžbine promeni
- `OrderCancelled` - Kada se porudžbina otkaže

**Payments Events:**
- `PaymentInitiated` - Kada se plaćanje inicira
- `PaymentPaid` - Kada se plaćanje uspešno izvrši
- `PaymentFailed` - Kada plaćanje ne uspe
- `PaymentRefunded` - Kada se plaćanje refundira

**Settings Events:**
- `SettingsUpdated` - Kada se settings ažuriraju (sa tab informacijom)

**Media Events:**
- `MediaUploaded` - Kada se media upload-uje

**Catalog Events:**
- `ProductCreated`, `ProductUpdated`, `ProductDeleted`
- `CategoryCreated`, `CategoryUpdated`, `CategoryDeleted`

**CMS Events:**
- `PageCreated`, `PageUpdated`, `PageDeleted`

**Plugins Events:**
- `PluginInstalled`, `PluginUninstalled`, `PluginEnabled`, `PluginDisabled`, `PluginUpdated`, `PluginError`

**Promotions Events:**
- `PromotionApplied` - Kada se promotion primeni
- `CouponApplied` - Kada se coupon primeni
- `CouponRejected` - Kada se coupon odbije

**Shipping Events:**
- `ShippingMethodSelected` - Kada se shipping metoda izabere
- `ShippingCalculated` - Kada se shipping cena izračuna

### Kako koristiti Evente

```php
// Emitovanje eventa
event(new OrderPlaced($order));

// Slušanje eventa (u EventServiceProvider ili Plugin-u)
Event::listen(OrderPlaced::class, function ($event) {
    // Handle event
});
```

## ⚙️ Settings System

Settings sistem koristi **spatie/laravel-settings** za storage. Svi settings se čuvaju u bazi podataka.

### Settings Klase

Sve settings klase se nalaze u `app/Settings/`:

1. **StoreSettings** - Store name, email, address, currency, tax settings
2. **PaymentSettings** - Payment gateway konfiguracije (Stripe keys, PayPal, itd.)
3. **ShippingSettings** - Shipping opcije i default metode
4. **ThemeSettings** - Aktivna tema, logo, favicon, brand colors
5. **SEOSettings** - Default meta tags, og tags, sitemap settings
6. **NotificationSettings** - Email/SMS notifikacije konfiguracije
7. **LocalizationSettings** - Default language, enabled languages, fallback

### Kako koristiti Settings

```php
use App\Settings\StoreSettings;

$storeSettings = app(StoreSettings::class);
$storeName = $storeSettings->store_name;
```

## 🌍 Localization

### Admin UI Localization

**Laravel lang files** za admin panel jezik (zasebno od content translations):
- `SetAdminLanguage` middleware - Postavljanje admin UI jezika
- `LanguageController` - Controller za promenu admin UI jezika
- Admin može menjati UI jezik admin panela nezavisno od storefront locale-a
- Language preference se čuva u session i cookies
- Language dropdown u header toolbar-u i user menu-u
- Podržani jezici: English (en), Serbian (sr)
- Konfiguracija kroz `LocalizationSettings` (admin_default_language, admin_enabled_languages)

### Storefront Localization

**Locale management** za storefront:
- `LocaleService` - Locale management
- `SetLocale` middleware - Postavljanje locale-a
- `LocalizedRoutes` middleware - Lokalizovane rute
- URL struktura: `/{locale}/...` za storefront

### Content Translations

**JSON strukture** za translatable content (Product, Category, CMS Page, itd.):
- Zasebno od admin UI localization
- Admin forme imaju tabove po jeziku za content editing
- Prevodi se čuvaju kao JSON strukture (po jeziku), ne kao posebne translation tabele
- Fallback na default language ako prevod ne postoji

### SEO po jeziku

- Slug po jeziku za sve translatable entitete
- Meta title / description po jeziku
- hreflang tagovi u storefront temi
- Sitemap po jeziku (konceptualno)

## 🔐 Permissions & Roles

### Roles

- **admin** - Puni pristup svim modulima i settings-ima
- **manager** - Ograničen pristup (bez settings, bez user management)
- **customer** - Samo frontend pristup (storefront)

### Permissions Structure

Permission naming convention:

- `catalog.*` - Catalog management (catalog.view, catalog.create, catalog.update, catalog.delete)
- `orders.*` - Orders management
- `settings.store.*` - Store settings
- `settings.payments.*` - Payment settings
- `settings.shipping.*` - Shipping settings
- `settings.theme.*` - Theme settings
- `settings.seo.*` - SEO settings
- `settings.notifications.*` - Notification settings
- `settings.localization.*` - Localization settings
- `cms.*` - CMS management
- `media.*` - Media management
- `plugins.*` - Plugin management (plugins.view, plugins.install, plugins.uninstall, plugins.enable, plugins.disable, plugins.update)
- `cart.*` - Cart operations (opciono)
- `checkout.*` - Checkout operations (opciono)

### Middleware

- `CheckPermission` - Provjera permisija
- `CheckSettingsPermission` - Settings permission middleware

## 🎨 Teme

Projektat koristi **igaster/laravel-theme** za theme sistem.

### storefront-classic

**Struktura:**
- `themes/storefront-classic/views/layouts/app.blade.php` - Main layout (locale aware)
- `themes/storefront-classic/views/home.blade.php` - Homepage
- `themes/storefront-classic/views/category.blade.php` - Category listing
- `themes/storefront-classic/views/product.blade.php` - Product detail
- `themes/storefront-classic/views/cart.blade.php` - Shopping cart
- `themes/storefront-classic/views/checkout.blade.php` - Checkout page
- `themes/storefront-classic/assets/css/app.css` - Styles
- `themes/storefront-classic/assets/js/app.js` - JavaScript

**Odgovornosti:**
- Locale aware views (hreflang, language switcher)
- SEO optimizacija (meta tags po jeziku)
- Responsive design (skeleton)

### admin-default

**Struktura:**
- `themes/admin-default/views/layouts/app.blade.php` - Main admin layout
- `themes/admin-default/views/partials/` - Blade partials (header, aside, footer, head, scripts, menu)
- `themes/admin-default/views/dashboard.blade.php` - Admin dashboard
- `themes/admin-default/views/orders/index.blade.php` - Orders list
- `themes/admin-default/views/products/index.blade.php` - Products list
- `themes/admin-default/views/categories/index.blade.php` - Categories list
- `themes/admin-default/views/plugins/index.blade.php` - Plugins list
- `themes/admin-default/views/settings/` - Settings views po tabovima
- `public/admin-default/assets/` - Public assets (CSS, JS, images, fonts, plugins)

**Odgovornosti:**
- Admin interface za sve module
- Settings forms sa tabovima
- Translatable content forms (tabovi po jeziku)
- **Admin UI Localization**: Language switching for admin panel (English/Serbian)
- **Activity Logs**: Real-time activity logs drawer with timeline display
- **Theme Customization**: Custom logo, theme mode toggle (light/dark)
- **User Menu**: User profile menu with sign out functionality

## 🔌 Extension Points

### Payment Gateway Interface

Dodavanje novih payment gateway-ova kroz `PaymentGatewayInterface`:

```php
class NewGateway implements PaymentGatewayInterface
{
    // Implementacija
}
```

### Shipping Method Interface

Dodavanje novih shipping metoda kroz `ShippingMethodInterface`:

```php
class NewShippingMethod implements ShippingMethodInterface
{
    // Implementacija
}
```

### Event System

Pluginovi mogu slušati evente za dodatne akcije:

```php
Event::listen(OrderPlaced::class, function ($event) {
    // Custom logic
});
```

### Settings Tabs

Dodavanje novih settings tabova kroz Settings klase.

### Theme System

Dodavanje novih tema kroz `themes/` direktorijum.

### Translatable Trait

Dodavanje translatable funkcionalnosti novim modelima.

### Plugin System

Dodavanje novih pluginova kroz `PluginInterface`, plugin discovery, lifecycle management.

## 📁 Struktura Projekta

```
B2C/
├── app/
│   ├── Activity/
│   │   └── LogNames.php              # Log name konstante
│   ├── Events/                       # Svi core eventi
│   │   ├── Cart/
│   │   ├── Checkout/
│   │   ├── Orders/
│   │   ├── Payments/
│   │   ├── Settings/
│   │   ├── Media/
│   │   ├── Catalog/
│   │   ├── Cms/
│   │   ├── Plugins/
│   │   └── Promotions/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   │   └── User.php
│   ├── Providers/
│   ├── Services/
│   │   ├── Core/
│   │   │   ├── MoneyService.php
│   │   │   └── InventoryService.php
│   │   └── Localization/
│   │       └── LocaleService.php
│   ├── Settings/                     # Settings klase
│   │   ├── StoreSettings.php
│   │   ├── PaymentSettings.php
│   │   ├── ShippingSettings.php
│   │   ├── ThemeSettings.php
│   │   ├── SEOSettings.php
│   │   ├── NotificationSettings.php
│   │   └── LocalizationSettings.php
│   └── Traits/
│       └── LogsActivity.php          # Automatsko logovanje
├── Modules/                          # Modularna arhitektura
│   ├── Catalog/
│   ├── Cart/
│   ├── Checkout/
│   ├── Orders/
│   ├── Payments/
│   ├── Shipping/
│   ├── Cms/
│   ├── Settings/
│   ├── Media/
│   ├── Plugins/
│   ├── Customer/
│   ├── Reviews/
│   ├── Blog/
│   └── Promotions/
├── themes/                          # Teme
│   ├── storefront-classic/
│   └── admin-default/
├── plugins/                         # Pluginovi (opciono)
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
├── routes/
│   ├── web.php
│   ├── api.php
│   └── auth.php
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── public/
├── composer.json
├── package.json
└── README.md
```

## 📊 Activity Logs

Admin panel includes a real-time Activity Logs drawer that displays system activities:

- **Activity Logs Drawer**: Side drawer accessible from header toolbar
- **Real-time Data**: Displays activities from `activity_log` table (last 20 activities)
- **Timeline Display**: Visual timeline with icons based on activity type
- **Activity Types**: 
  - Created (green icon)
  - Updated (blue icon)
  - Deleted (red icon)
  - Login (green icon)
- **Activity Information**: Shows description, user, timestamp, log name, and subject details
- **Controller**: `ActivityLogController` for fetching activity logs
- **Route**: `/admin/activity-logs` (API endpoint)

## 🛠️ Razvoj

### Development Commands

```bash
# Development server
php artisan serve

# Watch assets
npm run dev

# Build assets
npm run build

# Run tests
php artisan test

# Code formatting
./vendor/bin/pint
```

### Module Commands

```bash
# Kreiranje novog modula
php artisan module:make ModuleName

# Enable/Disable modul
php artisan module:enable ModuleName
php artisan module:disable ModuleName

# Migracije za modul
php artisan module:migrate ModuleName
php artisan module:migrate-rollback ModuleName
```

### Database Commands

> ⚠️ **Važno:** Testovi koriste `b2c_testing`. Za detalje: [docs/DATABASE.md](docs/DATABASE.md)

```bash
# Migracije
php artisan migrate

# Seed (b2c – dev baza)
composer db:seed
# ili: php artisan db:seed

# Pun reset dev baze (b2c)
composer db:fresh
# ili: php artisan migrate:fresh --seed

# Migracije za testove (b2c_testing)
composer test:migrate
```

## 📝 Dokumentacija

Svaki modul ima svoj `README.md` fajl sa:
- Arhitektonskim principima
- Odgovornostima modula
- Eventima koje emituje
- Integracijama sa drugim modulima
- Extension points za pluginove

## 🤝 Doprinos

Projektat je trenutno u skeleton fazi. Za doprinos, molimo otvorite issue ili pull request.

## 📄 Licenca

MIT License - pogledajte [LICENSE](LICENSE) fajl za detalje.

## 🔗 Linkovi

- **GitHub Repository:** https://github.com/ivke013/B2C.git
- **Laravel Documentation:** https://laravel.com/docs
- **nwidart/laravel-modules:** https://nwidart.com/laravel-modules
- **Spatie Packages:** https://spatie.be/docs

## 📞 Kontakt

Za pitanja ili podršku, molimo otvorite issue na GitHub-u.

---

**Napomena:** Ovo je skeleton arhitektura - bez migracija i konkretne implementacije. Svi moduli su spremni za implementaciju, ali ne sadrže konkretnu business logiku.
