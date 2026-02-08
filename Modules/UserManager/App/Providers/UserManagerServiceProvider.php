<?php

namespace Modules\UserManager\App\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Modules\UserManager\App\Http\Middleware\AuthorizeUserManagerPermission;

class UserManagerServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'UserManager';

    protected string $moduleNameLower = 'usermanager';

    public function boot(): void
    {
        $this->registerMiddleware();
        $this->registerCommands();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/migrations'));
        $this->publishAssets();
    }

    /**
     * Publish module JS to public/modules/usermanager/js.
     * Run: php artisan vendor:publish --tag=usermanager-js
     */
    protected function publishAssets(): void
    {
        $this->publishes([
            module_path($this->moduleName, 'resources/js') => public_path('modules/' . $this->moduleNameLower . '/js'),
        ], 'usermanager-js');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerMiddleware(): void
    {
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('usermanager.permission', AuthorizeUserManagerPermission::class);
    }

    protected function registerCommands(): void
    {
        // $this->commands([]);
    }

    public function registerTranslations(): void
    {
        $langPath = module_path($this->moduleName, 'resources/lang');
        $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            module_path($this->moduleName, 'config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/config.php'), $this->moduleNameLower);
    }

    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);
        $sourcePath = module_path($this->moduleName, 'resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->moduleNameLower . '-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);

        $componentNamespace = str_replace('/', '\\', config('modules.namespace') . '\\' . $this->moduleName . '\\' . config('modules.paths.generator.component-class.path'));
        Blade::componentNamespace($componentNamespace, $this->moduleNameLower);
    }

    public function provides(): array
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path . '/modules/' . $this->moduleNameLower)) {
                $paths[] = $path . '/modules/' . $this->moduleNameLower;
            }
        }

        return $paths;
    }
}
