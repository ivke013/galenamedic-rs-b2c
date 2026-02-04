<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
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
        
        // Register theme view hint path after theme is set
        // This allows using 'theme::' namespace in Blade templates
        // We need to register it in a view composer or after theme is set
        View::composer('*', function ($view) {
            try {
                $themeName = Theme::get();
                if ($themeName) {
                    // Get theme views path from config
                    $themesConfig = config('themes.themes', []);
                    $themesPath = config('themes.themes_path', base_path('themes'));
                    
                    if (isset($themesConfig[$themeName]['views-path'])) {
                        $viewsPath = $themesConfig[$themeName]['views-path'];
                        $themePath = $themesPath . '/' . $viewsPath;
                    } else {
                        // Fallback to default structure
                        $themePath = $themesPath . '/' . $themeName . '/views';
                    }
                    
                    if (is_dir($themePath)) {
                        // Check if namespace is already registered
                        $namespaces = View::getFinder()->getHints();
                        if (!isset($namespaces['theme'])) {
                            View::addNamespace('theme', $themePath);
                        }
                    }
                }
            } catch (\Exception $e) {
                // Theme might not be initialized yet, ignore
            }
        });
        
        // Locale detection (handled by SetLocale middleware)
        // Additional locale setup can be added here if needed
    }
}
