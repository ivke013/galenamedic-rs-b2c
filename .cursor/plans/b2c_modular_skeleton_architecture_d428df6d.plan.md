---
name: B2C Modular Skeleton Architecture
overview: SKELETON arhitektura za white-label B2C platformu sa fokusom na strukturu modula, odgovornosti, servise, evente i ekstenzibilnost. Bez migracija i konkretne implementacije - samo arhitektonska struktura spremna za prodaju.
todos:
  - id: create_modules_structure
    content: Kreirati osnovnu strukturu svih modula (Catalog, Cart, Checkout, Orders, Payments, Shipping, Cms, Settings, Media) sa module.json i README fajlovima
    status: completed
  - id: core_services
    content: "Kreirati Core Services layer: MoneyService (integer-based money handling), InventoryService (skeleton za stock tracking)"
    status: completed
  - id: events_system
    content: "Kreirati Events sistem: svi core eventi (Cart, Checkout, Orders, Payments, Settings, Media, Catalog) kao plugin-ready arhitektura"
    status: completed
  - id: catalog_module
    content: "Implementirati Catalog modul skeleton: Product i Category modeli (translatable ready), Controllers, Services, Requests struktura, README"
    status: completed
    dependencies:
      - create_modules_structure
      - core_services
      - events_system
  - id: cart_module
    content: "Implementirati Cart modul skeleton: CartService, CartController, integracija sa MoneyService, eventi, README"
    status: completed
    dependencies:
      - create_modules_structure
      - core_services
      - events_system
  - id: checkout_module
    content: "Implementirati Checkout modul skeleton: CheckoutService, Customer i Address snapshot koncept, CheckoutController, integracije, README"
    status: completed
    dependencies:
      - create_modules_structure
      - core_services
      - events_system
      - cart_module
  - id: orders_module
    content: "Implementirati Orders modul skeleton: Order i OrderItem modeli (snapshot pattern), OrderService, OrderController, statusi, README"
    status: completed
    dependencies:
      - create_modules_structure
      - core_services
      - events_system
      - checkout_module
  - id: payments_module
    content: "Implementirati Payments modul skeleton: PaymentGateway interface, CashOnDelivery i StripeGateway, PaymentService, WebhookController, statusi, README"
    status: completed
    dependencies:
      - create_modules_structure
      - core_services
      - events_system
  - id: shipping_module
    content: "Implementirati Shipping modul skeleton: ShippingMethod interface, FlatRate, FreeShipping, CourierApi metode, ShippingService, README"
    status: completed
    dependencies:
      - create_modules_structure
      - core_services
      - events_system
  - id: cms_module
    content: "Implementirati Cms modul skeleton: Page model (translatable ready), PageController, PageService, SEO support, README"
    status: completed
    dependencies:
      - create_modules_structure
      - events_system
  - id: settings_module
    content: "Implementirati Settings modul skeleton: 7 kontrolera (Store, Payments, Shipping, Theme, SEO, Notifications, Localization), permission middleware, README"
    status: completed
    dependencies:
      - create_modules_structure
      - events_system
  - id: settings_classes
    content: "Kreirati Settings klase u app/Settings/: StoreSettings, PaymentSettings, ShippingSettings, ThemeSettings, SEOSettings, NotificationSettings, LocalizationSettings"
    status: completed
  - id: localization_system
    content: "Implementirati Localization sistem: LocaleService, SetLocale middleware, LocalizedRoutes middleware, translatable trait/interface"
    status: completed
  - id: media_module
    content: "Implementirati Media modul skeleton: MediaController, MediaService, upload API, integracija sa Spatie MediaLibrary, eventi, README"
    status: completed
    dependencies:
      - create_modules_structure
      - events_system
  - id: activity_log
    content: Kreirati LogNames klasu i LogsActivity trait za automatsko logovanje, integrisati u sve modele
    status: completed
  - id: permissions_roles
    content: Kreirati RolesAndPermissionsSeeder sa roles (admin, manager, customer) i permissions za sve module, CheckPermission middleware
    status: completed
  - id: themes_refactor
    content: "Refaktorisati teme: dodati sve potrebne views za storefront-classic i admin-default, locale aware views, SEO support"
    status: completed
    dependencies:
      - localization_system
  - id: integration
    content: "Integrirati sve zajedno: route groups, middleware, service providers, AppServiceProvider updates, event listeners"
    status: completed
    dependencies:
      - catalog_module
      - cart_module
      - checkout_module
      - orders_module
      - payments_module
      - shipping_module
      - cms_module
      - settings_module
      - media_module
      - settings_classes
      - localization_system
      - activity_log
      - permissions_roles
      - themes_refactor
  - id: documentation
    content: Dodati detaljne komentare u sve fajlove, kreirati README.md u svakom modulu sa arhitektonskim principima i extension points
    status: completed
    dependencies:
      - integration
  - id: todo-1770074733008-qhnt9k3v2
    content: "Dodati Customer module sa svim detaljima kao predhodne module sto si kreirao. "
    status: completed
  - id: todo-1770075462329-1dif4bx2t
    content: Dodati Reviews za proizvode
    status: completed
  - id: todo-1770075471062-3etr2n93v
    content: Dodati Blog sa kategorijama i tagovima u cms moduilu
    status: completed
  - id: todo-1770075534660-bg0to1cj1
    content: "Kreirati modul Promotions da ima module Promotion.php i Coupon.php, Services, Rules PromotionRuleInterface.php AppliesToCartRule.php AppliesToProductRule.php, Rules PromotionRuleInterface.php AppliesToCartRule.php AppliesToProductRule.php, /Events PromotionApplied CouponAppliedCouponRejected KAKO SE VEŽE SA OSTALIMA Catalog → samo daje podatke (product, category, price), Cart → pita Promotions modul: “ima li popusta?”, Checkout → zaključava popust (snapshot), Orders → čuva snapshot primenjenih promocija, Catalog nikad ne zna da postoji popust. README fajlovima svim ostalim stvarimo. Ukoliko se koristi cena MoneyService obavezno i log activity. "
    status: completed
  - id: todo-1770075488182-k6z6krd2f
    content: "Dodati Plugin module  za upravljanje pluginovima ukoliko nedostaje ukoliko ima preskoci. "
    status: completed
  - id: todo-1770076041973-f6w6757ba
    content: Dodaj Brand u katalog modulu.
    status: completed
  - id: todo-1770076091347-uko056sgm
    content: "Dodaj Atribute u katalog (Primer: boja, veličina, materijal, zapremina)"
    status: completed
  - id: todo-1770076118395-wkgi98851
    content: Dodaj Variants (SKU varijante) u Katalog modul.
    status: completed
  - id: todo-1770076148499-8u7ysno3c
    content: "SEO data (po entitetu) Za Modul Catalog: Product Category Brand SEO mora biti: po jeziku override-able (nije uvek isto što i naziv)"
    status: completed
  - id: todo-1770105764709-x6bj6jtvu
    content: |-
      Dodaj u 1.1 Catalog Module / Struktura eksplicitno (skeleton): Models/Attribute.php, Models/AttributeValue.php Models/Variant.php (SKU varijante), Models/Variant.php (SKU varijante). U “Odgovornosti” dodaj:
      “Product listing & filtering” (atributi/brand/tag filteri)
      “Variant pricing/stock hooks” (ne implementacija)
      Zašto bitno? Jer Catalog je temelj za prodaju platforme – ovo mora biti “prvoklasno”, ne samo u fusnoti.U “Odgovornosti” dodaj: “Product listing & filtering” (atributi/brand/tag filteri) “Variant pricing/stock hooks” (ne implementacija) Zašto bitno? Jer Catalog je temelj za prodaju platforme – ovo mora biti “prvoklasno”, ne samo u fusnoti.
    status: completed
  - id: todo-1770105958052-p9jdfxldk
    content: "Promotions/Coupons – super što je Phase 2, ali mora biti čisto definisano Na dnu si ubacio listu fajlova, ali je malo konfuzno i ponavlja se (“Rules …” duplirano). ✅ Predlog skeleton strukture u planu (9.4): Models/Promotion.php, Models/Coupon.php Services/PromotionService.php Rules/PromotionRuleInterface.php Rules/AppliesToCartRule.php, Rules/AppliesToProductRule.php, (opciono) MinCartTotalRule.php, CustomerGroupRule.php Actions/PercentageDiscount.php, FixedAmountDiscount.php, FreeShipping.php (Actions su praktičnije od “hardcode”) Events/PromotionApplied.php, CouponApplied.php, CouponRejected.php"
    status: completed
  - id: todo-1770106141110-v6djqi26y
    content: "Promotions/Coupons – super što je Phase 2, ali mora biti čisto definisano Na dnu si ubacio listu fajlova, ali je malo konfuzno i ponavlja se (“Rules …” duplirano). ✅ Predlog skeleton strukture u planu (9.4): Models/Promotion.php, Models/Coupon.php Services/PromotionService.php Rules/PromotionRuleInterface.php Rules/AppliesToCartRule.php, Rules/AppliesToProductRule.php, (opciono) MinCartTotalRule.php, CustomerGroupRule.php Actions/PercentageDiscount.php, FixedAmountDiscount.php, FreeShipping.php (Actions su praktičnije od “hardcode”) Events/PromotionApplied.php, CouponApplied.php, CouponRejected.php"
    status: completed
  - id: todo-1770106556403-ejpx6nd92
    content: "Payments – fali ti Payment “entitet” (koncept) i veza sa Orders Imaš PaymentService + gateways + webhooks + status lifecycle (odlično), ali nemaš jasno: da li postoji Payment model (čak i skeleton) kako se mapira na Order ✅ Dodaj u Payments strukturu: Models/Payment.php (skeleton) i u “Odgovornosti”: “Order ↔ Payment relationship + status sync via events”"
    status: completed
  - id: todo-1770106818154-qjls593sp
    content: "Multi-language – fali ti “admin localization” (jezik admin panela) kao stavka Ti si pokrio storefront locale, translatable JSON, SEO po jeziku — super. ✅ Dodaj kratko: Admin UI može menjati UI jezik admina (Laravel lang files) I zasebno: “content translations” (što već radiš) To su dve različite stvari, dobro je da ih razdvojiš u planu."
    status: completed
---

# B2C Modular Skeleton Architecture Plan

**TIP:** SKELETON ARHITEKTURA - Bez migracija i konkretne implementacije. Fokus na strukturi, odgovornostima, servisima, eventima i ekstenzibilnosti.

## 1. CORE B2C ARHITEKTURA (SKELETON)

### 1.1 Catalog Module

**Struktura:**

- `Modules/Catalog/app/Models/Product.php` - Product model (translatable, MediaLibrary ready, ActivityLog ready)
- `Modules/Catalog/app/Models/Category.php` - Category model (translatable, ActivityLog ready)
- `Modules/Catalog/app/Models/Attribute.php` - Attribute model (ActivityLog ready)
- `Modules/Catalog/app/Models/AttributeValue.php` - AttributeValue model (ActivityLog ready)
- `Modules/Catalog/app/Models/ProductVariant.php` - ProductVariant model (SKU varijante, ActivityLog ready)
- `Modules/Catalog/app/Http/Controllers/ProductController.php` - CRUD operations
- `Modules/Catalog/app/Http/Controllers/CategoryController.php` - CRUD operations
- `Modules/Catalog/app/Http/Requests/` - Form request validacije
- `Modules/Catalog/app/Services/ProductService.php` - Business logika za proizvode
- `Modules/Catalog/app/Services/CategoryService.php` - Business logika za kategorije
- `Modules/Catalog/app/Providers/CatalogServiceProvider.php` - Service provider
- `Modules/Catalog/module.json` - Konfiguracija modula
- `Modules/Catalog/README.md` - Dokumentacija arhitekture

**Odgovornosti:**

- Upravljanje proizvodima i kategorijama
- Translatable sadržaj (JSON strukture po jeziku)
- Integracija sa MoneyService za cene
- Product listing & filtering (atributi/brand/tag filteri)
- Variant pricing/stock hooks (ne implementacija)
- Emituje: ProductCreated, ProductUpdated, ProductDeleted, CategoryCreated, CategoryUpdated, CategoryDeleted

### 1.2 Cart Module

**Struktura:**

- `Modules/Cart/app/Services/CartService.php` - Session/cookie based cart management
- `Modules/Cart/app/Http/Controllers/CartController.php` - Add, remove, update, clear operations
- `Modules/Cart/app/Providers/CartServiceProvider.php` - Service provider
- `Modules/Cart/README.md` - Dokumentacija

**Odgovornosti:**

- Upravljanje shopping cart-om (session ili cookie)
- Integracija sa MoneyService za kalkulacije
- Emituje: CartUpdated, CartItemAdded, CartItemRemoved, CartCleared

### 1.3 Checkout Module

**Struktura:**

- `Modules/Checkout/app/Services/CheckoutService.php` - Checkout proces orchestration
- `Modules/Checkout/app/Http/Controllers/CheckoutController.php` - Checkout flow (steps)
- `Modules/Checkout/app/Models/Customer.php` - Customer koncept (registrovan ili gost)
- `Modules/Checkout/app/Models/Address.php` - Address koncept (billing/shipping)
- `Modules/Checkout/app/Providers/CheckoutServiceProvider.php` - Service provider
- `Modules/Checkout/README.md` - Dokumentacija

**Odgovornosti:**

- Orchestration checkout procesa
- Customer i Address snapshot koncept (Order čuva snapshot, ne zavisi od kasnijih promena)
- Integracija sa Cart, Payments, Shipping modulima
- Emituje: CheckoutStarted, CheckoutCompleted, CheckoutFailed

**Arhitektonski principi:**

- Order mora čuvati snapshot customer i address podataka
- Order ne zavisi od kasnijih promena user profila
- Customer može biti registrovan korisnik ili gost (guest checkout)

### 1.4 Orders Module

**Struktura:**

- `Modules/Orders/app/Models/Order.php` - Order model (statusi, customer snapshot, address snapshot)
- `Modules/Orders/app/Models/OrderItem.php` - OrderItem model (snapshot proizvoda u trenutku kupovine)
- `Modules/Orders/app/Services/OrderService.php` - Order management i status transitions
- `Modules/Orders/app/Http/Controllers/OrderController.php` - Order CRUD operations
- `Modules/Orders/app/Providers/OrdersServiceProvider.php` - Service provider
- `Modules/Orders/README.md` - Dokumentacija

**Odgovornosti:**

- Order predstavlja porudžbinu sa statusima (pending, processing, shipped, delivered, cancelled)
- OrderItem predstavlja snapshot proizvoda u trenutku kupovine
- OrderItem čuva: naziv proizvoda, cenu, PDV, količinu, ukupnu vrednost (snapshot)
- Integracija sa MoneyService za totals
- Emituje: OrderPlaced, OrderStatusChanged, OrderCancelled

**Arhitektonski principi:**

- OrderItem je immutable snapshot - ne menja se ako se proizvod promeni kasnije
- Order sadrži sve potrebne podatke za historiju (customer, address, items)

### 1.5 Payments Module

**Struktura:**

- `Modules/Payments/app/Services/PaymentService.php` - Payment processing orchestration
- `Modules/Payments/app/Contracts/PaymentGatewayInterface.php` - Interface za payment gateway-ove
- `Modules/Payments/app/Gateways/CashOnDelivery.php` - COD gateway implementacija
- `Modules/Payments/app/Gateways/StripeGateway.php` - Stripe gateway implementacija
- `Modules/Payments/app/Http/Controllers/PaymentController.php` - Payment operations
- `Modules/Payments/app/Http/Controllers/WebhookController.php` - Webhook handling (Stripe, PayPal, itd.)
- `Modules/Payments/app/Providers/PaymentsServiceProvider.php` - Service provider
- `Modules/Payments/README.md` - Dokumentacija

**Odgovornosti:**

- Payment processing i gateway abstrakcija
- Životni ciklus plaćanja: pending → paid / failed / refunded / cancelled
- Webhooks kao obavezan deo arhitekture (Stripe, PayPal, itd.)
- Integracija sa MoneyService
- Emituje: PaymentInitiated, PaymentPaid, PaymentFailed, PaymentRefunded

**Arhitektonski principi:**

- PaymentGateway interface omogućava dodavanje novih gateway-ova
- Webhooks su obavezni za async payment processing
- Payment statusi su immutable (ne mogu se vraćati unazad)

### 1.6 Shipping Module

**Struktura:**

- `Modules/Shipping/app/Services/ShippingService.php` - Shipping calculation i method selection
- `Modules/Shipping/app/Contracts/ShippingMethodInterface.php` - Interface za shipping metode
- `Modules/Shipping/app/Methods/FlatRate.php` - Flat rate shipping method
- `Modules/Shipping/app/Methods/FreeShipping.php` - Free shipping method
- `Modules/Shipping/app/Methods/CourierApi.php` - Courier API integration (skeleton)
- `Modules/Shipping/app/Providers/ShippingServiceProvider.php` - Service provider
- `Modules/Shipping/README.md` - Dokumentacija

**Odgovornosti:**

- Shipping method management (više metoda: FlatRate, FreeShipping, Courier API)
- Shipping calculation (cena, vreme dostave)
- ShippingMethod koncept - ekstenzibilan za nove metode
- Integracija sa MoneyService
- Emituje: ShippingMethodSelected, ShippingCalculated

**Arhitektonski principi:**

- ShippingMethod interface omogućava dodavanje novih metoda
- ShippingService vraća dostupne metode i cene
- Ne implementirati konkretne kalkulacije - samo strukturu

### 1.7 Core Services Layer

#### MoneyService (Centralni servis)

**Struktura:**

- `app/Services/Core/MoneyService.php` - Centralni servis za novac

**Odgovornosti:**

- Zabranjeno korišćenje float za novac
- Sve cene se tretiraju kao integer u najmanjoj jedinici (cents, para, itd.)
- Računanje cena, PDV-a, totals
- Formatiranje za prikaz (currency formatting)
- Konverzija valuta (skeleton za buduće)

**Korišćenje:**

- Svi moduli (Catalog, Cart, Checkout, Orders, Payments, Shipping) koriste MoneyService
- Nema direktnog rada sa float/decimal za novac

#### InventoryService (Opcioni skeleton)

**Struktura:**

- `app/Services/Core/InventoryService.php` - Stock tracking servis

**Odgovornosti:**

- Stock tracking kao opciona funkcionalnost
- Rezervacija stock-a tokom checkout procesa
- Oslobađanje stock-a ako payment failed ili order cancelled
- Integracija sa Product modelom (opciono)

**Arhitektonski principi:**

- Samo konceptualno - bez konkretnih polja
- Rezervacija se dešava tokom checkout flow-a
- Oslobađanje se dešava na evente (PaymentFailed, OrderCancelled)

### 1.8 Events System (Plugin-ready arhitektura)

**Struktura:**

- `app/Events/Cart/CartUpdated.php`
- `app/Events/Cart/CartItemAdded.php`
- `app/Events/Cart/CartItemRemoved.php`
- `app/Events/Cart/CartCleared.php`
- `app/Events/Checkout/CheckoutStarted.php`
- `app/Events/Checkout/CheckoutCompleted.php`
- `app/Events/Checkout/CheckoutFailed.php`
- `app/Events/Orders/OrderPlaced.php`
- `app/Events/Orders/OrderStatusChanged.php`
- `app/Events/Orders/OrderCancelled.php`
- `app/Events/Payments/PaymentInitiated.php`
- `app/Events/Payments/PaymentPaid.php`
- `app/Events/Payments/PaymentFailed.php`
- `app/Events/Payments/PaymentRefunded.php`
- `app/Events/Settings/SettingsUpdated.php`
- `app/Events/Media/MediaUploaded.php`
- `app/Events/Catalog/ProductCreated.php`
- `app/Events/Catalog/ProductUpdated.php`
- `app/Events/Catalog/ProductDeleted.php`
- `app/Events/Catalog/CategoryCreated.php`
- `app/Events/Catalog/CategoryUpdated.php`
- `app/Events/Catalog/CategoryDeleted.php`
- `app/Events/Plugins/PluginInstalled.php`
- `app/Events/Plugins/PluginUninstalled.php`
- `app/Events/Plugins/PluginEnabled.php`
- `app/Events/Plugins/PluginDisabled.php`
- `app/Events/Plugins/PluginUpdated.php`
- `app/Events/Plugins/PluginError.php`

**Odgovornosti:**

- Svi budući pluginovi i integracije koriste evente
- Core moduli ne znaju za pluginove (decoupling)
- Eventi omogućavaju ekstenzibilnost bez modifikacije core koda
- Plugin eventi omogućavaju reakciju na promene u plugin sistemu

### 1.9 Cms Module

**Struktura:**

- `Modules/Cms/app/Models/Page.php` - Page model (translatable, ActivityLog ready)
- `Modules/Cms/app/Http/Controllers/PageController.php` - Page management
- `Modules/Cms/app/Services/PageService.php` - Business logika
- `Modules/Cms/app/Providers/CmsServiceProvider.php` - Service provider
- `Modules/Cms/README.md` - Dokumentacija

**Odgovornosti:**

- Upravljanje CMS stranicama
- Translatable sadržaj (JSON strukture po jeziku)
- SEO podrška po jeziku (slug, meta tags)
- Emituje: PageCreated, PageUpdated, PageDeleted

### 1.10 Plugins Module

**Struktura:**

- `Modules/Plugins/app/Models/Plugin.php` - Plugin model (metadata, status, version, ActivityLog ready)
- `Modules/Plugins/app/Http/Controllers/PluginController.php` - Plugin management (install, uninstall, enable, disable, update)
- `Modules/Plugins/app/Services/PluginService.php` - Plugin lifecycle management
- `Modules/Plugins/app/Services/PluginRegistry.php` - Plugin registry i discovery
- `Modules/Plugins/app/Contracts/PluginInterface.php` - Interface koji svi pluginovi moraju implementirati
- `Modules/Plugins/app/Providers/PluginsServiceProvider.php` - Service provider
- `Modules/Plugins/README.md` - Dokumentacija

**Odgovornosti:**

- Upravljanje pluginovima (install, uninstall, enable, disable, update)
- Plugin discovery i registry (automatko pronalaženje pluginova u `plugins/` direktorijumu)
- Plugin lifecycle management (boot, register, activate, deactivate)
- Plugin metadata storage (naziv, verzija, autor, opis, dependencies)
- Plugin status tracking (installed, enabled, disabled, error)
- Plugin dependency resolution (provera i validacija dependencies)
- Plugin isolation (svaki plugin ima svoj namespace i ne može direktno pristupati drugim pluginovima)
- Emituje: PluginInstalled, PluginUninstalled, PluginEnabled, PluginDisabled, PluginUpdated, PluginError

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

**Plugin Metadata (plugin.json):**

```json
{
  "name": "plugin-name",
  "display_name": "Plugin Display Name",
  "version": "1.0.0",
  "description": "Plugin description",
  "author": "Author Name",
  "license": "MIT",
  "requires": {
    "core": ">=1.0.0",
    "plugins": {
      "required-plugin": ">=1.0.0"
    }
  },
  "provides": {
    "routes": true,
    "views": true,
    "migrations": true,
    "assets": true
  }
}
```

## 2. SETTINGS MODUL (SKELETON)

### 2.1 Settings Module Structure

**Struktura:**

- `Modules/Settings/app/Http/Controllers/StoreSettingsController.php` - Store tab
- `Modules/Settings/app/Http/Controllers/PaymentSettingsController.php` - Payments tab
- `Modules/Settings/app/Http/Controllers/ShippingSettingsController.php` - Shipping tab
- `Modules/Settings/app/Http/Controllers/ThemeSettingsController.php` - Theme tab
- `Modules/Settings/app/Http/Controllers/SEOSettingsController.php` - SEO tab
- `Modules/Settings/app/Http/Controllers/NotificationSettingsController.php` - Notifications tab
- `Modules/Settings/app/Http/Controllers/LocalizationSettingsController.php` - Localization tab
- `Modules/Settings/app/Http/Middleware/CheckSettingsPermission.php` - Permission middleware po tabu
- `Modules/Settings/app/Providers/SettingsServiceProvider.php` - Service provider
- `Modules/Settings/README.md` - Dokumentacija

**Odgovornosti:**

- Svaki tab ima svoj controller
- Svaki tab ima svoj permission scope (settings.store.*, settings.payments.*, itd.)
- spatie/laravel-settings se koristi kao storage sloj
- Emituje: SettingsUpdated event sa tab informacijom

**Views (konceptualno):**

- Admin views za svaki tab (form-based)
- Bez konkretne UI implementacije - samo struktura

## 3. SETTINGS KLASE (spatie/laravel-settings)

**Struktura:**

- `app/Settings/StoreSettings.php` - Store name, email, address, currency, tax settings
- `app/Settings/PaymentSettings.php` - Payment gateway konfiguracije (Stripe keys, PayPal, itd.)
- `app/Settings/ShippingSettings.php` - Shipping opcije i default metode
- `app/Settings/ThemeSettings.php` - Aktivna tema, logo, favicon, brand colors
- `app/Settings/SEOSettings.php` - Default meta tags, og tags, sitemap settings
- `app/Settings/NotificationSettings.php` - Email/SMS notifikacije konfiguracije
- `app/Settings/LocalizationSettings.php` - Default language, enabled languages, fallback

**Odgovornosti:**

- Svaka klasa extends `Spatie\LaravelSettings\Settings`
- Ima `group()` metodu za grupisanje
- Ima validaciju properties (konceptualno)
- Storage preko spatie/laravel-settings (baza podataka)

## 4. MULTI-LANGUAGE / LOCALIZATION (OBAVEZNO)

### 4.1 Localization Support

**Struktura:**

- `app/Services/Localization/LocaleService.php` - Locale management
- `app/Http/Middleware/SetLocale.php` - Middleware za postavljanje locale-a
- `app/Http/Middleware/LocalizedRoutes.php` - Middleware za lokalizovane rute

**Odgovornosti:**

- Podrška za više jezika u adminu i storefrontu
- Default language konfiguracija
- Enabled languages lista
- Fallback language mehanizam
- URL struktura: `/{locale}/...` za storefront

### 4.2 Translatable Content Architecture

**Odgovornosti:**

- Sledeći entiteti podržavaju prevode:
- Product (naziv, opis, slug)
- Category (naziv, opis, slug)
- CMS Page (title, content, slug)
- (Planirani Blog Post)
- Prevodi se čuvaju kao JSON strukture (po jeziku), ne kao posebne translation tabele
- Admin forme imaju tabove po jeziku
- Storefront koristi locale u URL-u

**Arhitektonski principi:**

- Translatable trait/interface za modele
- JSON storage za prevode (flexibilnije od translation tabela)
- Fallback na default language ako prevod ne postoji

### 4.3 SEO po jeziku

**Odgovornosti:**

- Slug po jeziku za sve translatable entitete
- Meta title / description po jeziku
- hreflang tagovi u storefront temi
- Sitemap po jeziku (konceptualno)

## 5. MEDIA MODUL (SKELETON)

### 5.1 Media Module Structure

**Struktura:**

- `Modules/Media/app/Http/Controllers/MediaController.php` - Media management
- `Modules/Media/app/Services/MediaService.php` - Media operations
- `Modules/Media/app/Providers/MediaServiceProvider.php` - Service provider
- `Modules/Media/README.md` - Dokumentacija

**Odgovornosti:**

- Univerzalni upload API (admin + opcionalno storefront)
- Validacija fajlova (konceptualno - tipovi, veličina, itd.)
- Integracija sa Spatie MediaLibrary
- Media library / browser UI je opciono (Phase 2)
- Emituje: MediaUploaded event

**Arhitektonski principi:**

- RESTful API za upload/delete/update
- Support za različite file types (images, documents, itd.)
- Storage abstraction (local, S3, itd.)

## 6. ACTIVITY LOG (spatie/laravel-activitylog)

### 6.1 LogNames Klasa

**Struktura:**

- `app/Activity/LogNames.php` - Enum/Class sa konstantama

**Konstante:**

- CATALOG
- ORDERS
- AUTH
- SYSTEM
- CART
- CHECKOUT
- PAYMENTS
- SHIPPING
- CMS
- SETTINGS
- MEDIA

**Odgovornosti:**

- Centralizovane log name konstante
- Korišćenje u svim modulima za konzistentno logovanje

### 6.2 Automatsko Logovanje

**Struktura:**

- `app/Traits/LogsActivity.php` - Trait za automatsko logovanje

**Odgovornosti:**

- Integrisati u sve modele (Product, Category, Order, OrderItem, Page, itd.)
- Automatsko logovanje: created, updated, deleted, restored
- Koristiti LogNames konstante
- Centralno logovanje u bazi (spatie/laravel-activitylog)

## 7. PERMISSIONS & ROLES (spatie/laravel-permission)

### 7.1 Roles

- **admin** - Puni pristup svim modulima i settings-ima
- **manager** - Ograničen pristup (bez settings, bez user management)
- **customer** - Samo frontend pristup (storefront)

### 7.2 Permissions Structure

**Permission naming convention:**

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

### 7.3 Middleware

**Struktura:**

- `app/Http/Middleware/CheckPermission.php` - Provjera permisija
- `app/Http/Middleware/CheckSettingsPermission.php` - Settings permission middleware

## 8. TEME (igaster/laravel-theme)

### 8.1 storefront-classic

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

### 8.2 admin-default

**Struktura:**

- `themes/admin-default/views/layouts/admin.blade.php` - Admin layout
- `themes/admin-default/views/dashboard.blade.php` - Admin dashboard
- `themes/admin-default/views/orders/index.blade.php` - Orders list
- `themes/admin-default/views/products/index.blade.php` - Products list
- `themes/admin-default/views/categories/index.blade.php` - Categories list
- `themes/admin-default/views/plugins/index.blade.php` - Plugins list
- `themes/admin-default/views/settings/` - Settings views po tabovima
- `themes/admin-default/assets/css/app.css` - Admin styles
- `themes/admin-default/assets/js/app.js` - Admin JavaScript

**Odgovornosti:**

- Admin interface za sve module
- Settings forms sa tabovima
- Translatable content forms (tabovi po jeziku)

## 9. PHASE 2 MODULE (Za prodaju platforme)

**Planirani moduli (bez implementacije):**

### 9.1 Reviews Module

- Ratings sistem
- Moderacija komentara
- Integracija sa Product modelom

### 9.2 Blog Module

- Posts, categories, tags
- Translatable content
- SEO optimizacija

### 9.3 Tags Module

- Polymorphic tagging sistem
- Tag management
- Tag cloud

### 9.4 Promotions / Coupons Module

- Coupon code sistem
- Discount rules
- Promotional campaigns

## 10. INTEGRACIJA I MIDDLEWARE

### 10.1 Route Groups

- Admin routes sa `admin` prefixom i `auth` + `permission` middleware
- API routes sa `api` prefixom
- Frontend routes sa `{locale?}` prefixom (opciono)

### 10.2 Service Providers

- Svaki modul ima svoj ServiceProvider
- Boot metode registruju routes, views, translations
- Event listeners se registruju u ServiceProvider-ima

### 10.3 AppServiceProvider Updates

- Theme switching logika
- Locale detection
- Global view composers (ako potrebno)

## 11. DOKUMENTACIJA

**Za svaki modul:**

- `README.md` sa:
- Arhitektonskim principima
- Odgovornostima modula
- Eventima koje emituje
- Integracijama sa drugim modulima
- Primerima korišćenja (konceptualno)
- Extension points za pluginove

**Komentari u kodu:**

- PHPDoc blokovi za sve klase i metode
- Arhitektonski komentari gde je potrebno
- TODO komentari za Phase 2 funkcionalnosti

## 12. ARHITEKTONSKI PRINCIPI

1. **Separation of Concerns** - Svaki modul ima jasno definisane odgovornosti
2. **Event-Driven** - Plugin-ready arhitektura kroz evente
3. **Interface-Based** - Gateway-ovi i metode koriste interface-e za ekstenzibilnost
4. **Money as Integer** - Zabranjeno float za novac, sve preko MoneyService
5. **Snapshot Pattern** - Order i OrderItem čuvaju snapshot podataka
6. **Translatable by Design** - JSON strukture za prevode, ne translation tabele
7. **Permission-Based Access** - Svaki modul i settings tab ima svoje permisije
8. **White-Label Ready** - Svi brand elementi kroz Settings (logo, colors, itd.)

## 13. EKSTENZIBILNOST

**Extension Points:**

- Payment Gateway interface - dodavanje novih gateway-ova
- Shipping Method interface - dodavanje novih shipping metoda
- Event system - pluginovi mogu slušati evente
- Settings tabs - dodavanje novih settings tabova
- Theme system - dodavanje novih tema
- Translatable trait - dodavanje translatable funkcionalnosti novim modelima
- Plugin system - dodavanje novih pluginova kroz PluginInterface, plugin discovery, lifecycle management