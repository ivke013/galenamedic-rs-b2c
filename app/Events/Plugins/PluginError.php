<?php

namespace App\Events\Plugins;

use Modules\Plugins\App\Models\Plugin;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PluginError Event
 * 
 * Emituje se kada se desi greška u plugin-u
 * Pluginovi mogu slušati ovaj event za dodatne akcije
 * 
 * @package App\Events\Plugins
 */
class PluginError
{
    use Dispatchable, SerializesModels;

    /**
     * Plugin instance
     * 
     * @var Plugin
     */
    public Plugin $plugin;

    /**
     * Error message
     * 
     * @var string
     */
    public string $errorMessage;

    /**
     * Create a new event instance.
     * 
     * @param Plugin $plugin Plugin instance
     * @param string $errorMessage Error message
     */
    public function __construct(Plugin $plugin, string $errorMessage)
    {
        $this->plugin = $plugin;
        $this->errorMessage = $errorMessage;
    }
}
