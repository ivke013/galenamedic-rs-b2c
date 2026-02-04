<?php

namespace Modules\Plugins\App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Modules\Plugins\App\Services\PluginRegistry;
use Modules\Plugins\App\Models\Plugin;

class PluginsServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Plugins';

    protected string $moduleNameLower = 'plugins';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        $this->registerCommands();
        $this->registerCommandSchedules();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/migrations'));
        
        // Boot enabled plugins
        $this->bootEnabledPlugins();
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
        
        // Register PluginRegistry as singleton
        $this->app->singleton(PluginRegistry::class, function ($app) {
            return new PluginRegistry();
        });
    }

    /**
     * Boot enabled plugins
     * 
     * @return void
     */
    protected function bootEnabledPlugins(): void
    {
        try {
            $enabledPlugins = Plugin::where('status', Plugin::STATUS_ENABLED)->get();
            $registry = $this->app->make(PluginRegistry::class);

            foreach ($enabledPlugins as $plugin) {
                try {
                    $pluginClass = $registry->getPluginClass($plugin->name);
                    if ($pluginClass && class_exists($pluginClass)) {
                        $pluginInstance = new $pluginClass();
                        if ($pluginInstance instanceof \Modules\Plugins\App\Contracts\PluginInterface) {
                            $pluginInstance->boot();
                            $registry->register($plugin->name, $pluginInstance);
                        }
                    }
                } catch (\Exception $e) {
                    // Log error but don't break application
                    \Log::error("Failed to boot plugin {$plugin->name}: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            // If database is not ready, skip plugin booting
            // This is normal during migrations
        }
    }

    /**
     * Register commands in the format of Command::class
     */
    protected function registerCommands(): void
    {
        // $this->commands([]);
    }

    /**
     * Register command Schedules.
     */
    protected function registerCommandSchedules(): void
    {
        // $this->app->booted(function () {
        //     $schedule = $this->app->make(Schedule::class);
        //     $schedule->command('inspire')->hourly();
        // });
    }

    /**
     * Register translations.
     */
    public function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/'.$this->moduleNameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(module_path($this->moduleName, 'lang'), $this->moduleNameLower);
            $this->loadJsonTranslationsFrom(module_path($this->moduleName, 'lang'));
        }
    }

    /**
     * Register config.
     */
    protected function registerConfig(): void
    {
        $this->publishes([module_path($this->moduleName, 'config/config.php') => config_path($this->moduleNameLower.'.php')], 'config');
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/config.php'), $this->moduleNameLower);
    }

    /**
     * Register views.
     */
    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/'.$this->moduleNameLower);
        $sourcePath = module_path($this->moduleName, 'resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->moduleNameLower.'-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);

        $componentNamespace = str_replace('/', '\\', config('modules.namespace').'\\'.$this->moduleName.'\\'.config('modules.paths.generator.component-class.path'));
        Blade::componentNamespace($componentNamespace, $this->moduleNameLower);
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path.'/modules/'.$this->moduleNameLower)) {
                $paths[] = $path.'/modules/'.$this->moduleNameLower;
            }
        }

        return $paths;
    }
}
