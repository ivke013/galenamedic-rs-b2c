<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Igaster\LaravelTheme\Facades\Theme;
use Modules\Theme\App\Services\ThemeManagerService;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Models\UserSession;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->booting(fn () => $this->mergeDbThemesIntoConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrap();

        // Load storefront theme translations from themes/storefront/storefront-clasic/lang
        $storefrontThemeLangPath = base_path('themes/storefront/storefront-clasic/lang');
        if (is_dir($storefrontThemeLangPath)) {
            $this->loadTranslationsFrom($storefrontThemeLangPath, 'storefront');
        }

        // Morph map za Spatie Permission: model_has_roles/model_has_permissions sadrže model_type "App\Models\User"
        Relation::enforceMorphMap([
            'App\Models\User' => User::class,
            'Modules\Catalog\App\Models\Category' => \Modules\Catalog\App\Models\Category::class,
            'Modules\Catalog\App\Models\Product' => \Modules\Catalog\App\Models\Product::class,
            'Modules\Catalog\App\Models\ProductVariant' => \Modules\Catalog\App\Models\ProductVariant::class,
            'Modules\Catalog\App\Models\Brand' => \Modules\Catalog\App\Models\Brand::class,
            'Modules\Catalog\App\Models\Attribute' => \Modules\Catalog\App\Models\Attribute::class,
            'Modules\Catalog\App\Models\AttributeValue' => \Modules\Catalog\App\Models\AttributeValue::class,
            'Modules\Catalog\App\Models\ProductBundleOption' => \Modules\Catalog\App\Models\ProductBundleOption::class,
            'Modules\Catalog\App\Models\ProductBundleSelection' => \Modules\Catalog\App\Models\ProductBundleSelection::class,
            'Modules\Catalog\App\Models\ProductDownloadableLink' => \Modules\Catalog\App\Models\ProductDownloadableLink::class,
            'Modules\Media\App\Models\MediaItem' => \Modules\Media\App\Models\MediaItem::class,
            'Modules\Reviews\App\Models\ProductReview' => \Modules\Reviews\App\Models\ProductReview::class,
            'Modules\Customer\App\Models\Customer' => \Modules\Customer\App\Models\Customer::class,
            'Modules\Orders\App\Models\Order' => \Modules\Orders\App\Models\Order::class,
            'Modules\Orders\App\Models\OrderItem' => \Modules\Orders\App\Models\OrderItem::class,
            'Modules\Payments\App\Models\Payment' => \Modules\Payments\App\Models\Payment::class,
            'media' => \Spatie\MediaLibrary\MediaCollections\Models\Media::class,
        ]);

        // Set admin theme only here. Storefront theme is set by SetStorefrontTheme middleware (per store).
        if (request()->is('admin*') || request()->is('dashboard*')) {
            $adminTheme = $this->app->make(ThemeManagerService::class)->getAdminTheme();
            Theme::set($adminTheme);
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

        // Storefront: cart item count za badge pored korpe
        View::composer(['layouts.app', 'theme::layouts.app'], function ($view) {
            if (request()->is('admin*') || request()->is('dashboard*')) {
                return;
            }
            try {
                $cartService = app(\Modules\Cart\App\Services\CartService::class);
                View::share('cartItemCount', $cartService->getItemCount());
            } catch (\Throwable $e) {
                View::share('cartItemCount', 0);
            }
        });

        // Admin nav: badge za nova Q&A (pending pitanja) – prikazuje se u meniju pored "Product Q&A"
        // Composer za layout + svi menu partials; koristimo View::share da broj bude dostupan svim view-ovima u requestu
        View::composer(['layouts.app', 'theme::layouts.app', 'theme::partials.aside', 'theme::partials.menu', 'theme::partials.menu2', 'partials.aside', 'partials.menu'], function ($view) {
            if (! request()->is('admin*') && ! request()->is('dashboard*')) {
                return;
            }
            $qCount = Cache::remember(\Modules\Catalog\App\Services\ProductQuestionService::ADMIN_PENDING_COUNT_CACHE_KEY, 60, function () {
                return \Modules\Catalog\App\Models\ProductQuestion::where('status', \Modules\Catalog\App\Models\ProductQuestion::STATUS_PENDING)->count();
            });
            View::share('pending_questions_count', (int) $qCount);
            $rCount = Cache::remember(\App\Http\Middleware\ShareAdminPendingQuestionsCount::PENDING_REVIEWS_CACHE_KEY, 60, function () {
                return \Modules\Reviews\App\Models\ProductReview::where('status', \Modules\Reviews\App\Models\ProductReview::STATUS_PENDING)->count();
            });
            View::share('pending_reviews_count', (int) $rCount);
        });

        // Locale detection (handled by SetLocale middleware)
        // Additional locale setup can be added here if needed
    }

    protected function mergeDbThemesIntoConfig(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('themes')) {
                return;
            }
            $themes = config('themes.themes', []);
            foreach (\Modules\Theme\App\Models\Theme::all() as $theme) {
                if (!isset($themes[$theme->name])) {
                    $themes[$theme->name] = [
                        'views-path' => $theme->path . '/views',
                        'asset-path' => $theme->path . '/assets',
                    ];
                }
            }
            config(['themes.themes' => $themes]);
        } catch (\Throwable) {
            // DB may not be ready (e.g. during migrations)
        }
    }
}
