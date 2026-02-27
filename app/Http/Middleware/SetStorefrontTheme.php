<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Igaster\LaravelTheme\Facades\Theme as ThemeFacade;
use Modules\Catalog\App\Models\Category;
use Modules\Theme\App\Models\Theme as ThemeModel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the storefront theme and shares menu categories for the current store.
 * Must run after StoreResolver. Skips admin/dashboard routes.
 */
class SetStorefrontTheme
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin*') || $request->is('dashboard*')) {
            return $next($request);
        }

        $store = function_exists('currentStore') ? currentStore() : null;

        $themeSlug = $store?->storefront_theme ?? ThemeModel::getDefaultStorefrontSlug();

        $themes = config('themes.themes', []);
        if (!isset($themes[$themeSlug])) {
            $themeSlug = ThemeModel::getDefaultStorefrontSlug();
        }

        ThemeFacade::set($themeSlug);

        // Prepend storefront theme views path so account.layout etc. resolve from the theme
        $themesConfig = config('themes.themes', []);
        $themesPath = config('themes.themes_path', base_path('themes'));
        if (isset($themesConfig[$themeSlug]['views-path'])) {
            $themeViewPath = $themesPath . '/' . $themesConfig[$themeSlug]['views-path'];
            if (is_dir($themeViewPath)) {
                View::getFinder()->prependLocation($themeViewPath);
            }
        }

        $menuCategories = $store
            ? Cache::remember('menu_tree_' . $store->id, 300, fn () => Category::getMenuTree($store->id))
            : collect();

        View::share('menuCategories', $menuCategories);

        return $next($request);
    }
}
