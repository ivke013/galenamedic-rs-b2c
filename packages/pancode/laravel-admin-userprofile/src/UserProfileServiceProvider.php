<?php

namespace PanCode\UserProfile;

use Illuminate\Support\ServiceProvider;

class UserProfileServiceProvider extends ServiceProvider
{
    protected string $packageName = 'userprofile';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->registerTranslations();
        $this->publishAssets();
    }

    protected function registerTranslations(): void
    {
        $langPath = __DIR__ . '/../resources/lang';
        $this->loadTranslationsFrom($langPath, $this->packageName);
    }

    protected function publishAssets(): void
    {
        $this->publishes([
            __DIR__ . '/../resources/js' => public_path('vendor/' . $this->packageName . '/js'),
        ], 'userprofile-js');
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/userprofile.php', $this->packageName);
        $this->app->bind(
            \PanCode\UserProfile\Contracts\SessionServiceContract::class,
            config('userprofile.services.session')
        );
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../config/userprofile.php' => config_path('userprofile.php'),
        ], 'userprofile-config');
    }

    protected function registerViews(): void
    {
        $sourcePath = __DIR__ . '/../resources/views';
        $this->loadViewsFrom($sourcePath, $this->packageName);
    }
}
