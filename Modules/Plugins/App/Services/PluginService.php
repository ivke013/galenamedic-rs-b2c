<?php

namespace Modules\Plugins\App\Services;

use Modules\Plugins\App\Models\Plugin;
use Modules\Plugins\App\Contracts\PluginInterface;
use Modules\Plugins\App\Services\PluginRegistry;
use App\Events\Plugins\PluginInstalled;
use App\Events\Plugins\PluginUninstalled;
use App\Events\Plugins\PluginEnabled;
use App\Events\Plugins\PluginDisabled;
use App\Events\Plugins\PluginUpdated;
use App\Events\Plugins\PluginError;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * PluginService - Plugin lifecycle management
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Plugin lifecycle management (install, uninstall, enable, disable, update)
 * - Plugin dependency resolution (provera i validacija dependencies)
 * - Plugin isolation (svaki plugin ima svoj namespace)
 * - Ne dozvoljava disable ako drugi plugin zavisi od njega
 * - Emituje evente: PluginInstalled, PluginUninstalled, PluginEnabled, PluginDisabled, PluginUpdated, PluginError
 * 
 * @package Modules\Plugins\App\Services
 */
class PluginService
{
    protected PluginRegistry $registry;

    public function __construct(PluginRegistry $registry)
    {
        $this->registry = $registry;
    }

    /**
     * Install plugin
     * 
     * @param string $pluginName Plugin name
     * @return Plugin
     * @throws \Exception
     */
    public function install(string $pluginName): Plugin
    {
        $pluginPath = base_path("plugins/{$pluginName}");
        
        if (!File::exists($pluginPath)) {
            throw new \Exception("Plugin directory not found: {$pluginPath}");
        }

        $pluginJsonPath = "{$pluginPath}/plugin.json";
        if (!File::exists($pluginJsonPath)) {
            throw new \Exception("Plugin metadata file not found: {$pluginJsonPath}");
        }

        $metadata = json_decode(File::get($pluginJsonPath), true);
        if (!$metadata) {
            throw new \Exception("Invalid plugin.json file");
        }

        // Validate dependencies
        $this->validateDependencies($metadata['requires'] ?? []);

        // Load plugin class
        $pluginClass = $this->registry->getPluginClass($pluginName);
        if (!$pluginClass) {
            throw new \Exception("Plugin class not found for: {$pluginName}");
        }

        $pluginInstance = new $pluginClass();

        // Create or update plugin record
        $plugin = Plugin::updateOrCreate(
            ['name' => $pluginName],
            [
                'display_name' => $metadata['display_name'] ?? $pluginName,
                'version' => $metadata['version'] ?? '1.0.0',
                'description' => $metadata['description'] ?? '',
                'author' => $metadata['author'] ?? '',
                'license' => $metadata['license'] ?? 'MIT',
                'status' => Plugin::STATUS_INSTALLED,
                'metadata' => $metadata,
                'requires' => $metadata['requires'] ?? [],
                'provides' => $metadata['provides'] ?? [],
                'path' => $pluginPath,
            ]
        );

        // Call plugin register method
        try {
            $pluginInstance->register();
        } catch (\Exception $e) {
            $plugin->update([
                'status' => Plugin::STATUS_ERROR,
                'error_message' => $e->getMessage(),
            ]);
            event(new PluginError($plugin, $e->getMessage()));
            throw $e;
        }

        event(new PluginInstalled($plugin));

        return $plugin;
    }

    /**
     * Uninstall plugin
     * 
     * @param string $pluginName Plugin name
     * @return bool
     * @throws \Exception
     */
    public function uninstall(string $pluginName): bool
    {
        $plugin = Plugin::where('name', $pluginName)->first();
        
        if (!$plugin) {
            throw new \Exception("Plugin not found: {$pluginName}");
        }

        // Check if other plugins depend on this plugin
        $dependentPlugins = Plugin::where('name', '!=', $pluginName)
            ->get()
            ->filter(function ($p) use ($pluginName) {
                $requiredPlugins = $p->getRequiredPlugins();
                return isset($requiredPlugins[$pluginName]);
            });
        
        if ($dependentPlugins->isNotEmpty()) {
            throw new \Exception("Cannot uninstall plugin. Other plugins depend on it: " . $dependentPlugins->pluck('name')->implode(', '));
        }

        // Call plugin disable if enabled
        if ($plugin->isEnabled()) {
            $this->disable($pluginName);
        }

        // Call plugin uninstall logic if exists
        $pluginClass = $this->registry->getPluginClass($pluginName);
        if ($pluginClass && method_exists($pluginClass, 'uninstall')) {
            $pluginInstance = new $pluginClass();
            $pluginInstance->uninstall();
        }

        event(new PluginUninstalled($plugin));

        return $plugin->delete();
    }

    /**
     * Enable plugin
     * 
     * @param string $pluginName Plugin name
     * @return Plugin
     * @throws \Exception
     */
    public function enable(string $pluginName): Plugin
    {
        $plugin = Plugin::where('name', $pluginName)->first();
        
        if (!$plugin) {
            throw new \Exception("Plugin not found: {$pluginName}");
        }

        if ($plugin->isEnabled()) {
            return $plugin;
        }

        // Validate dependencies are enabled
        $this->validateDependenciesEnabled($plugin);

        $pluginClass = $this->registry->getPluginClass($pluginName);
        if (!$pluginClass) {
            throw new \Exception("Plugin class not found for: {$pluginName}");
        }

        $pluginInstance = new $pluginClass();

        try {
            // Call plugin activate method
            $pluginInstance->activate();
            
            // Call plugin boot method
            $pluginInstance->boot();

            $plugin->update([
                'status' => Plugin::STATUS_ENABLED,
                'error_message' => null,
            ]);

            event(new PluginEnabled($plugin));
        } catch (\Exception $e) {
            $plugin->update([
                'status' => Plugin::STATUS_ERROR,
                'error_message' => $e->getMessage(),
            ]);
            event(new PluginError($plugin, $e->getMessage()));
            throw $e;
        }

        return $plugin;
    }

    /**
     * Disable plugin
     * 
     * @param string $pluginName Plugin name
     * @return Plugin
     * @throws \Exception
     */
    public function disable(string $pluginName): Plugin
    {
        $plugin = Plugin::where('name', $pluginName)->first();
        
        if (!$plugin) {
            throw new \Exception("Plugin not found: {$pluginName}");
        }

        if ($plugin->isDisabled()) {
            return $plugin;
        }

        // Check if other plugins depend on this plugin
        $dependentPlugins = Plugin::where('status', Plugin::STATUS_ENABLED)
            ->where('name', '!=', $pluginName)
            ->get()
            ->filter(function ($p) use ($pluginName) {
                $requiredPlugins = $p->getRequiredPlugins();
                return isset($requiredPlugins[$pluginName]);
            });
        
        if ($dependentPlugins->isNotEmpty()) {
            throw new \Exception("Cannot disable plugin. Other enabled plugins depend on it: " . $dependentPlugins->pluck('name')->implode(', '));
        }

        $pluginClass = $this->registry->getPluginClass($pluginName);
        if ($pluginClass) {
            $pluginInstance = new $pluginClass();
            $pluginInstance->deactivate();
        }

        $plugin->update([
            'status' => Plugin::STATUS_DISABLED,
            'error_message' => null,
        ]);

        event(new PluginDisabled($plugin));

        return $plugin;
    }

    /**
     * Update plugin
     * 
     * @param string $pluginName Plugin name
     * @return Plugin
     * @throws \Exception
     */
    public function update(string $pluginName): Plugin
    {
        $plugin = Plugin::where('name', $pluginName)->first();
        
        if (!$plugin) {
            throw new \Exception("Plugin not found: {$pluginName}");
        }

        $wasEnabled = $plugin->isEnabled();

        // Disable if enabled
        if ($wasEnabled) {
            $this->disable($pluginName);
        }

        // Reinstall to update metadata
        $updatedPlugin = $this->install($pluginName);

        // Re-enable if was enabled
        if ($wasEnabled) {
            $this->enable($pluginName);
        }

        event(new PluginUpdated($updatedPlugin));

        return $updatedPlugin;
    }

    /**
     * Validate plugin dependencies
     * 
     * @param array $requires Dependencies array
     * @return void
     * @throws \Exception
     */
    protected function validateDependencies(array $requires): void
    {
        // Validate core version if specified
        if (isset($requires['core'])) {
            $requiredVersion = $requires['core'];
            $currentVersion = config('app.version', '1.0.0');
            // TODO: Implement version comparison
        }

        // Validate required plugins are installed
        if (isset($requires['plugins']) && is_array($requires['plugins'])) {
            foreach ($requires['plugins'] as $pluginName => $version) {
                $requiredPlugin = Plugin::where('name', $pluginName)->first();
                if (!$requiredPlugin) {
                    throw new \Exception("Required plugin not installed: {$pluginName}");
                }
            }
        }
    }

    /**
     * Validate dependencies are enabled
     * 
     * @param Plugin $plugin
     * @return void
     * @throws \Exception
     */
    protected function validateDependenciesEnabled(Plugin $plugin): void
    {
        $requiredPlugins = $plugin->getRequiredPlugins();
        
        foreach ($requiredPlugins as $pluginName => $version) {
            $requiredPlugin = Plugin::where('name', $pluginName)->first();
            if (!$requiredPlugin || !$requiredPlugin->isEnabled()) {
                throw new \Exception("Required plugin not enabled: {$pluginName}");
            }
        }
    }
}
