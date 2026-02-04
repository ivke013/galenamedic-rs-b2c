<?php

namespace Modules\Plugins\App\Contracts;

/**
 * PluginInterface
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Interface koji svi pluginovi moraju implementirati
 * - Definiše lifecycle metode: boot(), register(), activate(), deactivate()
 * - getMetadata() vraća plugin metadata
 * - Plugin isolation - svaki plugin ima svoj namespace
 * 
 * @package Modules\Plugins\App\Contracts
 */
interface PluginInterface
{
    /**
     * Boot the plugin
     * 
     * Called when plugin is loaded (enabled plugins only)
     * Use this to register routes, views, translations, etc.
     * 
     * @return void
     */
    public function boot(): void;

    /**
     * Register the plugin
     * 
     * Called when plugin is registered (all installed plugins)
     * Use this to register service providers, bindings, etc.
     * 
     * @return void
     */
    public function register(): void;

    /**
     * Activate the plugin
     * 
     * Called when plugin is enabled
     * Use this for activation logic (run migrations, seed data, etc.)
     * 
     * @return void
     */
    public function activate(): void;

    /**
     * Deactivate the plugin
     * 
     * Called when plugin is disabled
     * Use this for deactivation logic (cleanup, etc.)
     * 
     * @return void
     */
    public function deactivate(): void;

    /**
     * Get plugin metadata
     * 
     * Returns plugin metadata as array:
     * - name: Plugin name (unique identifier)
     * - display_name: Human-readable name
     * - version: Plugin version
     * - description: Plugin description
     * - author: Plugin author
     * - license: License type
     * - requires: Dependencies (core version, other plugins)
     * - provides: What plugin provides (routes, views, migrations, assets)
     * 
     * @return array
     */
    public function getMetadata(): array;
}
