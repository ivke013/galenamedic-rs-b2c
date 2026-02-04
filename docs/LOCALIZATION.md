# Localization System

## Pregled

B2C platforma podržava tri nivoa lokalizacije:

1. **Admin UI Localization** - Laravel lang files za admin panel jezik
2. **Storefront Localization** - Locale management za storefront
3. **Content Translations** - JSON strukture za translatable content

## 1. Admin UI Localization

**ARHITEKTONSKI PRINCIPI:**
- Admin UI localization koristi Laravel lang files (`lang/` direktorijum)
- Zasebno od content translations (JSON structures)
- Admin može menjati UI jezik admin panela nezavisno od storefront locale-a

**Struktura:**
- `app/Settings/LocalizationSettings.php` - Settings sa `admin_default_language` i `admin_enabled_languages`
- `app/Services/Localization/LocaleService.php` - Metode: `getAdminDefaultLanguage()`, `getAdminEnabledLanguages()`, `isAdminLanguageEnabled()`
- `app/Http/Middleware/SetAdminLanguage.php` - Middleware za postavljanje admin UI jezika

**Korišćenje:**
- Admin routes koriste `SetAdminLanguage` middleware
- Admin može izabrati jezik admin panela kroz settings ili user preference
- Laravel `__()` helper koristi se za admin UI prevode

**Primer:**
```php
// Admin UI prevod (Laravel lang file)
// lang/sr/admin.php
return [
    'products' => 'Proizvodi',
    'orders' => 'Porudžbine',
];

// U admin view-u
{{ __('admin.products') }}
```

## 2. Storefront Localization

**ARHITEKTONSKI PRINCIPI:**
- Storefront locale se postavlja preko URL strukture: `/{locale}/...`
- LocaleService upravlja storefront locale-om
- SetLocale middleware postavlja locale na osnovu URL segmenta

**Struktura:**
- `app/Services/Localization/LocaleService.php` - Metode: `getDefaultLocale()`, `getEnabledLocales()`, `getFallbackLocale()`
- `app/Http/Middleware/SetLocale.php` - Middleware za postavljanje storefront locale-a
- `app/Http/Middleware/LocalizedRoutes.php` - Middleware za lokalizovane rute

**Korišćenje:**
- Storefront routes koriste `LocalizedRoutes` middleware
- URL struktura: `/sr/products`, `/en/products`
- Fallback na default locale ako locale nije validan

## 3. Content Translations

**ARHITEKTONSKI PRINCIPI:**
- Content translations se čuvaju kao JSON strukture (po jeziku)
- Ne koriste se Laravel lang files
- Admin forme imaju tabove po jeziku za content editing

**Struktura:**
- Translatable entiteti: Product, Category, CMS Page, Blog Post, Brand, itd.
- JSON polja: `name`, `description`, `slug`, `meta_title`, `meta_description`, `seo_data`
- Fallback na default language ako prevod ne postoji

**Primer:**
```php
// Product model
$product->name = [
    'en' => 'Product Name',
    'sr' => 'Naziv Proizvoda',
];

// U storefront view-u
{{ $product->getName(app()->getLocale()) }}
```

## Razlike

| Aspekt | Admin UI Localization | Content Translations |
|--------|----------------------|---------------------|
| **Storage** | Laravel lang files | JSON strukture u bazi |
| **Scope** | Admin panel UI (buttons, labels, messages) | Content (products, categories, pages) |
| **Upravljanje** | Laravel translation files | Admin forme sa tabovima po jeziku |
| **Nezavisnost** | Zasebno od content translations | Zasebno od admin UI |
| **Primer** | "Save", "Delete", "Edit" buttons | Product name, description |

## Settings

**LocalizationSettings** klasa sadrži:
- `default_language` - Default storefront locale
- `enabled_languages` - Enabled storefront locales
- `fallback_language` - Fallback locale
- `admin_default_language` - Default admin UI language
- `admin_enabled_languages` - Enabled admin UI languages

## Extension Points

- Novi admin UI jezici se dodaju kroz Laravel lang files
- Novi storefront locales se dodaju kroz LocalizationSettings
- Novi translatable entiteti se dodaju kroz JSON strukture u modelima
