<?php

namespace Modules\UserProfile\App\Providers;

use Illuminate\Support\ServiceProvider;

class UserProfileServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'UserProfile';
    protected string $moduleNameLower = 'userprofile';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->registerTranslations();
        $this->publishAssets();
    }

    protected function registerTranslations(): void
    {
        $langPath = realpath(module_path($this->moduleName, 'resources/lang')) ?: module_path($this->moduleName, 'resources/lang');
        $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
    }

    /**
     * Publish module JS to public/modules/userprofile/js (npr. overview.js).
     * Pokretanje: php artisan vendor:publish --tag=userprofile-js
     */
    protected function publishAssets(): void
    {
        $this->publishes([
            module_path($this->moduleName, 'resources/js') => public_path('modules/' . $this->moduleNameLower . '/js'),
        ], 'userprofile-js');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/config.php'), $this->moduleNameLower);
    }

    public function registerViews(): void
    {
        $sourcePath = module_path($this->moduleName, 'resources/views');
        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);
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
