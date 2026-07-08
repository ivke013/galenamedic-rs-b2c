<?php

namespace PanCode\UserManager;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use PanCode\UserManager\Http\Middleware\AuthorizeUserManagerPermission;

class UserManagerServiceProvider extends ServiceProvider
{
    protected string $packageName = 'usermanager';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerMiddleware();
        $this->registerMigrations();
        $this->registerTranslations();
        $this->registerViews();
        $this->registerRouteModelBinding();
        $this->publishAssets();
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/usermanager.php', $this->packageName);
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../config/usermanager.php' => config_path('usermanager.php'),
        ], 'usermanager-config');

        $this->publishes([
            __DIR__ . '/../config/role_hierarchy.php' => config_path('usermanager_role_hierarchy.php'),
        ], 'usermanager-role-hierarchy');
    }

    protected function registerMiddleware(): void
    {
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('usermanager.permission', AuthorizeUserManagerPermission::class);
    }

    protected function registerMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function registerTranslations(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', $this->packageName);
    }

    protected function registerViews(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', $this->packageName);
    }

    protected function registerRouteModelBinding(): void
    {
        \Illuminate\Support\Facades\Route::bind('user', function ($value) {
            $model = config('usermanager.models.user');
            return $model::withTrashed()->where((new $model)->getRouteKeyName(), $value)->firstOrFail();
        });
    }

    protected function publishAssets(): void
    {
        $this->publishes([
            __DIR__ . '/../resources/js' => public_path('vendor/' . $this->packageName . '/js'),
        ], 'usermanager-js');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/' . $this->packageName),
        ], 'usermanager-views');
    }
}
