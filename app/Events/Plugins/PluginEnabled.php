<?php

namespace App\Events\Plugins;

use Modules\Plugins\App\Models\Plugin;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PluginEnabled Event
 * 
 * Emituje se kada se plugin omogući
 * Pluginovi mogu slušati ovaj event za dodatne akcije
 * 
 * @package App\Events\Plugins
 */
class PluginEnabled
{
    use Dispatchable, SerializesModels;

    /**
     * Plugin instance
     * 
     * @var Plugin
     */
    public Plugin $plugin;

    /**
     * Create a new event instance.
     * 
     * @param Plugin $plugin Plugin instance
     */
    public function __construct(Plugin $plugin)
    {
        $this->plugin = $plugin;
    }
}
