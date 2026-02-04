<?php

namespace Modules\Plugins\App\Services;

use Modules\Plugins\App\Contracts\PluginInterface;
use Illuminate\Support\Facades\File;

/**
 * PluginRegistry - Plugin registry i discovery
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Automatsko pronalaženje pluginova u `plugins/` direktorijumu
 * - Plugin discovery i registry
 * - Plugin class loading
 * - Plugin metadata caching
 * 
 * @package Modules\Plugins\App\Services
 */
class PluginRegistry
{
    protected array $plugins = [];

    protected string $pluginsPath;

    public function __construct()
    {
        $this->pluginsPath = base_path('plugins');
    }

    /**
     * Discover all plugins
     * 
     * Scans plugins directory and discovers all available plugins
     * 
     * @return array Array of plugin names
     */
    public function discover(): array
    {
        $plugins = [];

        if (!File::exists($this->pluginsPath)) {
            return $plugins;
        }

        $directories = File::directories($this->pluginsPath);

        foreach ($directories as $directory) {
            $pluginName = basename($directory);
            $pluginJsonPath = "{$directory}/plugin.json";

            if (File::exists($pluginJsonPath)) {
                $plugins[] = $pluginName;
            }
        }

        return $plugins;
    }

    /**
     * Get plugin class
     * 
     * @param string $pluginName Plugin name
     * @return string|null Plugin class name or null
     */
    public function getPluginClass(string $pluginName): ?string
    {
        $pluginPath = "{$this->pluginsPath}/{$pluginName}";
        
        if (!File::exists($pluginPath)) {
            return null;
        }

        // Try to find plugin class in src directory
        $srcPath = "{$pluginPath}/src";
        if (File::exists($srcPath)) {
            $files = File::allFiles($srcPath);
            
            foreach ($files as $file) {
                if ($file->getExtension() === 'php') {
                    $content = File::get($file->getPathname());
                    
                    // Check if class implements PluginInterface
                    if (strpos($content, 'implements') !== false && 
                        strpos($content, 'PluginInterface') !== false) {
                        $namespace = $this->extractNamespace($content);
                        $className = $file->getFilenameWithoutExtension();
                        
                        return "{$namespace}\\{$className}";
                    }
                }
            }
        }

        // Fallback: try standard namespace convention
        $namespace = "Plugins\\{$pluginName}";
        $className = ucfirst($pluginName) . 'Plugin';
        
        if (class_exists("{$namespace}\\{$className}")) {
            return "{$namespace}\\{$className}";
        }

        return null;
    }

    /**
     * Get plugin metadata
     * 
     * @param string $pluginName Plugin name
     * @return array|null Plugin metadata or null
     */
    public function getPluginMetadata(string $pluginName): ?array
    {
        $pluginPath = "{$this->pluginsPath}/{$pluginName}";
        $pluginJsonPath = "{$pluginPath}/plugin.json";

        if (!File::exists($pluginJsonPath)) {
            return null;
        }

        $metadata = json_decode(File::get($pluginJsonPath), true);
        
        return $metadata ?: null;
    }

    /**
     * Register plugin
     * 
     * @param string $pluginName Plugin name
     * @param PluginInterface $pluginInstance Plugin instance
     * @return void
     */
    public function register(string $pluginName, PluginInterface $pluginInstance): void
    {
        $this->plugins[$pluginName] = $pluginInstance;
    }

    /**
     * Get registered plugin
     * 
     * @param string $pluginName Plugin name
     * @return PluginInterface|null
     */
    public function get(string $pluginName): ?PluginInterface
    {
        return $this->plugins[$pluginName] ?? null;
    }

    /**
     * Get all registered plugins
     * 
     * @return array
     */
    public function all(): array
    {
        return $this->plugins;
    }

    /**
     * Extract namespace from PHP file content
     * 
     * @param string $content File content
     * @return string
     */
    protected function extractNamespace(string $content): string
    {
        if (preg_match('/namespace\s+([^;]+);/', $content, $matches)) {
            return trim($matches[1]);
        }

        return '';
    }
}
