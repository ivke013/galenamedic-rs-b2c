<?php

namespace Modules\Theme\App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Theme\App\Services\ThemeManagerService;

class ThemeServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Theme';

    protected string $moduleNameLower = 'theme';

    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/migrations'));
        $this->registerStorefrontCustomCssComposer();
    }

    protected function registerStorefrontCustomCssComposer(): void
    {
        View::composer(['layouts.app', 'theme::layouts.app'], function ($view) {
            if (request()->is('admin*') || request()->is('dashboard*')) {
                return;
            }
            $store = function_exists('currentStore') ? currentStore() : null;
            $manager = $this->app->make(ThemeManagerService::class);
            $css = $manager->getCustomCssForStore($store);
            $js = $manager->getCustomJsForStore($store);
            if ($css !== '') {
                $view->with('storefrontCustomCss', $css);
            }
            if ($js !== '') {
                $view->with('storefrontCustomJs', $js);
            }
        });
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    public function registerTranslations(): void
    {
        $langPath = module_path($this->moduleName, 'resources/lang');
        $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
    }

    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);
        $sourcePath = module_path($this->moduleName, 'resources/views');
        $this->publishes([$sourcePath => $viewPath], ['views', $this->moduleNameLower . '-module-views']);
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
