<?php

namespace App\Providers;

use App\Settings\ContactSettings;
use Carbon\Carbon;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Merge DB themes into config after all providers have booted (DB is then available).
        $this->app->booted(fn () => $this->mergeDbThemesIntoConfig());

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

        // Register theme view namespace immediately so theme:: views resolve before any view is requested.
        // (View composer runs too late – it executes when a view is composed, but we need the namespace to find the view.)
        try {
            $themeName = Theme::get();
            if ($themeName) {
                $themesConfig = config('themes.themes', []);
                $themesPath = config('themes.themes_path', base_path('themes'));
                if (isset($themesConfig[$themeName]['views-path'])) {
                    $themePath = $themesPath.'/'.$themesConfig[$themeName]['views-path'];
                } else {
                    $themePath = $themesPath.'/'.$themeName.'/views';
                }
                if (is_dir($themePath)) {
                    View::addNamespace('theme', $themePath);
                }
            }
        } catch (\Exception $e) {
            // Theme may not be initialized (e.g. during migrations)
        }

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

        // Storefront: cart + wishlist item count za badge u headeru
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
            $wishlistItemCount = 0;
            if (Auth::check()) {
                try {
                    $customer = \Modules\Customer\App\Models\Customer::where('user_id', Auth::id())->first();
                    if ($customer) {
                        $wishlistItemCount = $customer->wishlistItems()->count();
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
            }
            View::share('wishlistItemCount', $wishlistItemCount);
            try {
                View::share('contactSettings', app(ContactSettings::class));
            } catch (\Throwable $e) {
                View::share('contactSettings', null);
            }
        });

        // Storefront: pageType za parcijalno učitavanje CSS/JS po stranici (ako kontroler nije prosledio)
        View::composer('theme::layouts.app', function ($view) {
            $data = $view->getData();
            if (array_key_exists('pageType', $data) && $data['pageType'] !== null && $data['pageType'] !== '') {
                return;
            }
            $routeName = \Illuminate\Support\Facades\Route::currentRouteName();
            $pageType = 'default';
            if ($routeName === 'storefront.search.index' || $routeName === 'storefront.search.index.en') {
                $pageType = 'search';
            } elseif ($routeName === 'storefront.brands.index') {
                $pageType = 'brands';
            } elseif (str_starts_with((string) $routeName, 'storefront.blog')) {
                $pageType = 'blog';
            } elseif ($routeName === 'storefront.url' && request()->path() === '') {
                $pageType = 'home';
            } elseif (str_starts_with((string) $routeName, 'account.')) {
                $pageType = 'account';
            }
            $view->with('pageType', $pageType);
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
            if (! \Illuminate\Support\Facades\Schema::hasTable('themes')) {
                return;
            }
            $themes = config('themes.themes', []);
            $fromDb = [];
            foreach (\Modules\Theme\App\Models\Theme::all() as $theme) {
                $fromDb[] = ['name' => $theme->name, 'path' => $theme->path];
                if (! isset($themes[$theme->name])) {
                    $themes[$theme->name] = [
                        'views-path' => $theme->path.'/views',
                        'asset-path' => $theme->path.'/assets',
                    ];
                }
            }
            config(['themes.themes' => $themes]);
        } catch (\Throwable $e) {
            // DB may not be ready (e.g. during migrations)
        }
    }
}
