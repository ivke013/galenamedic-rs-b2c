<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Igaster\LaravelTheme\Facades\Theme;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set default theme based on route prefix
        if (request()->is('admin*') || request()->is('dashboard*')) {
            Theme::set('admin-default');
        } else {
            Theme::set('storefront-clasic');
        }
        
        // Locale detection (handled by SetLocale middleware)
        // Additional locale setup can be added here if needed
    }
}
