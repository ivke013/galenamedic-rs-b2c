<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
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
        // #region agent log
        $log = function ($msg, $data = []) {
            $line = json_encode(array_merge(['timestamp' => (int)(microtime(true)*1000), 'location' => 'SetStorefrontTheme', 'message' => $msg], $data)) . "\n";
            @file_put_contents(base_path('.cursor/debug.log'), $line, FILE_APPEND);
        };
        $log('middleware_entry', ['path' => $request->path(), 'isAdmin' => $request->is('admin*'), 'isDashboard' => $request->is('dashboard*')]);
        // #endregion

        if ($request->is('admin*') || $request->is('dashboard*')) {
            return $next($request);
        }

        $store = function_exists('currentStore') ? currentStore() : null;
        // #region agent log
        $log('store_resolved', ['storeId' => $store?->id, 'storeName' => $store?->name]);
        // #endregion

        $themeSlug = $store?->storefront_theme ?? ThemeModel::getDefaultStorefrontSlug();

        $themes = config('themes.themes', []);
        if (!isset($themes[$themeSlug])) {
            $themeSlug = ThemeModel::getDefaultStorefrontSlug();
        }

        ThemeFacade::set($themeSlug);

        $menuCategories = $store ? Category::getMenuTree($store->id) : collect();
        // #region agent log
        $log('menu_shared', ['menuCount' => $menuCategories->count(), 'hypothesisId' => 'H2,H3']);
        // #endregion

        View::share('menuCategories', $menuCategories);

        return $next($request);
    }
}
