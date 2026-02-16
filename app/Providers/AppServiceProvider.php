<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Igaster\LaravelTheme\Facades\Theme;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Models\UserSession;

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
        Paginator::useBootstrap();

        // Morph map za Spatie Permission: model_has_roles/model_has_permissions sadrže model_type "App\Models\User"
        Relation::enforceMorphMap([
            'App\Models\User' => User::class,
            'Modules\Catalog\App\Models\Category' => \Modules\Catalog\App\Models\Category::class,
            'Modules\Catalog\App\Models\Product' => \Modules\Catalog\App\Models\Product::class,
        ]);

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
        
        // Aside: online/offline status za trenutnog korisnika (poslednja aktivnost u 5 min)
        View::composer(['theme::partials.aside', 'partials.aside'], function ($view) {
            $userIsOnline = false;
            if (Auth::check()) {
                $userIsOnline = UserSession::where('user_id', Auth::id())
                    ->where('last_activity', '>=', Carbon::now()->subMinutes(5))
                    ->exists();
            }
            $view->with('userIsOnline', $userIsOnline);
        });

        // Locale detection (handled by SetLocale middleware)
        // Additional locale setup can be added here if needed
    }
}
