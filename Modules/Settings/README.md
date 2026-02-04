# Settings Module

## Arhitektonski principi

### Odgovornosti
- Svaki tab ima svoj controller
- Svaki tab ima svoj permission scope (settings.store.*, settings.payments.*, itd.)
- spatie/laravel-settings se koristi kao storage sloj
- Emituje: SettingsUpdated event sa tab informacijom

### Struktura
- `App/Http/Controllers/StoreSettingsController.php` - Store tab
- `App/Http/Controllers/PaymentSettingsController.php` - Payments tab
- `App/Http/Controllers/ShippingSettingsController.php` - Shipping tab
- `App/Http/Controllers/ThemeSettingsController.php` - Theme tab
- `App/Http/Controllers/SEOSettingsController.php` - SEO tab
- `App/Http/Controllers/NotificationSettingsController.php` - Notifications tab
- `App/Http/Controllers/LocalizationSettingsController.php` - Localization tab
- `App/Http/Middleware/CheckSettingsPermission.php` - Permission middleware po tabu

### Permission Scopes
- `settings.store.*` - Store settings
- `settings.payments.*` - Payment settings
- `settings.shipping.*` - Shipping settings
- `settings.theme.*` - Theme settings
- `settings.seo.*` - SEO settings
- `settings.notifications.*` - Notification settings
- `settings.localization.*` - Localization settings

### Eventi
Modul emituje sledeće evente:
- `SettingsUpdated` - kada se settings ažuriraju (sa tab informacijom)

### Integracije
- **spatie/laravel-settings**: Storage sloj za sve settings
- **Settings Classes**: Svaki tab koristi svoju Settings klasu (app/Settings/)

### Extension Points
- Novi settings tabovi se dodaju kreiranjem novog kontrolera i Settings klase
- CheckSettingsPermission middleware može biti proširen
