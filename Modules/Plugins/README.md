# Plugins Module

## Arhitektonski principi

### Odgovornosti
- Upravljanje pluginovima (install, uninstall, enable, disable, update)
- Plugin discovery i registry (automatko pronalaženje pluginova u `plugins/` direktorijumu)
- Plugin lifecycle management (boot, register, activate, deactivate)
- Plugin metadata storage (naziv, verzija, autor, opis, dependencies)
- Plugin status tracking (installed, enabled, disabled, error)
- Plugin dependency resolution (provera i validacija dependencies)
- Plugin isolation (svaki plugin ima svoj namespace i ne može direktno pristupati drugim pluginovima)
- ActivityLog integracija

### Struktura
- `App/Models/Plugin.php` - Plugin model (metadata, status, version, ActivityLog ready)
- `App/Http/Controllers/PluginController.php` - Plugin management (install, uninstall, enable, disable, update)
- `App/Services/PluginService.php` - Plugin lifecycle management
- `App/Services/PluginRegistry.php` - Plugin registry i discovery
- `App/Contracts/PluginInterface.php` - Interface koji svi pluginovi moraju implementirati

### Arhitektonski principi
- **Pluginovi se čuvaju u `plugins/` direktorijumu** (root nivo)
- **Svaki plugin ima svoj direktorij** sa strukturom: `plugins/{plugin-name}/`
- **Plugin struktura**: `composer.json`, `plugin.json` (metadata), `src/` (kod), `routes/`, `views/`, `migrations/`, `assets/`
- **PluginInterface obavezuje sve pluginove** da implementiraju: `boot()`, `register()`, `activate()`, `deactivate()`, `getMetadata()`
- **PluginService upravlja lifecycle-om** (ne dozvoljava disable ako drugi plugin zavisi od njega)
- **PluginRegistry automatski pronalazi i registruje pluginove**
- **Pluginovi mogu slušati evente** iz core sistema (event-driven integracija)
- **Pluginovi mogu dodavati nove routes, views, middleware, service providers**
- **Pluginovi ne mogu direktno modifikovati core kod** (samo kroz extension points)
- **Plugin dependency system** - plugin može zahtevati druge pluginove ili verzije core sistema

### Plugin Metadata (plugin.json)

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

### Eventi
Modul emituje sledeće evente:
- `PluginInstalled` - kada se plugin instalira
- `PluginUninstalled` - kada se plugin deinstalira
- `PluginEnabled` - kada se plugin omogući
- `PluginDisabled` - kada se plugin onemogući
- `PluginUpdated` - kada se plugin ažurira
- `PluginError` - kada se desi greška u plugin-u

### Plugin Statuses
- `installed` - Plugin je instaliran ali nije omogućen
- `enabled` - Plugin je omogućen i aktivan
- `disabled` - Plugin je onemogućen
- `error` - Plugin ima grešku

### Integracije
- **ActivityLog**: Sve izmene se loguju automatski
- **Event System**: Pluginovi mogu slušati evente iz core sistema
- **Permission System**: Plugin management zahteva odgovarajuće permisije

### Permissions
- `plugins.view` - Pregled pluginova
- `plugins.install` - Instalacija pluginova
- `plugins.uninstall` - Deinstalacija pluginova
- `plugins.enable` - Omogućavanje pluginova
- `plugins.disable` - Onemogućavanje pluginova
- `plugins.update` - Ažuriranje pluginova

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije
- PluginInterface omogućava dodavanje novih pluginova
- PluginRegistry može biti proširen za dodatne discovery mehanizme
- PluginService može biti proširen kroz dependency injection

### Primer Plugin Implementacije

```php
<?php

namespace Plugins\ExamplePlugin;

use Modules\Plugins\App\Contracts\PluginInterface;

class ExamplePlugin implements PluginInterface
{
    public function boot(): void
    {
        // Register routes, views, etc.
    }

    public function register(): void
    {
        // Register service providers, bindings, etc.
    }

    public function activate(): void
    {
        // Run migrations, seed data, etc.
    }

    public function deactivate(): void
    {
        // Cleanup logic
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'example-plugin',
            'display_name' => 'Example Plugin',
            'version' => '1.0.0',
            'description' => 'Example plugin description',
            'author' => 'Author Name',
            'license' => 'MIT',
            'requires' => [
                'core' => '>=1.0.0',
            ],
            'provides' => [
                'routes' => true,
                'views' => true,
            ],
        ];
    }
}
```
