<?php

namespace App\Http\Middleware;

use Closure;
use Igaster\LaravelTheme\Facades\Theme as ThemeFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Modules\Catalog\App\Models\Category;
use Modules\Cms\App\Models\Page;
use Modules\Cms\App\Services\MenuService;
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
        if (! isset($themes[$themeSlug])) {
            $themeSlug = ThemeModel::getDefaultStorefrontSlug();
        }

        ThemeFacade::set($themeSlug);

        // Prepend storefront theme views path so account.layout etc. resolve from the theme
        $themesConfig = config('themes.themes', []);
        $themesPath = config('themes.themes_path', base_path('themes'));
        $themeViewPath = null;
        if (isset($themesConfig[$themeSlug]['views-path'])) {
            $themeViewPath = $themesPath.'/'.$themesConfig[$themeSlug]['views-path'];
            if (is_dir($themeViewPath)) {
                View::getFinder()->prependLocation($themeViewPath);
                // So theme:: (e.g. theme::layouts.app) resolves to the current storefront theme.
                // Boot runs before this and may have set theme namespace to default; replace with active theme.
                View::replaceNamespace('theme', [$themeViewPath]);

                // Load storefront translations from the active theme (e.g. Galena uses its own lang/en, lang/sr)
                $themeDir = dirname($themeViewPath);
                $themeLangPath = $themeDir.DIRECTORY_SEPARATOR.'lang';
                if (is_dir($themeLangPath)) {
                    app('translator')->getLoader()->addNamespace('storefront', $themeLangPath);
                }
            }
        }

        $menuCategories = $store
            ? Cache::remember('menu_tree_'.$store->id, 300, fn () => Category::getMenuTree($store->id))
            : collect();

        View::share('menuCategories', $menuCategories);

        $menuService = app(MenuService::class);
        $mainMenu = $store
            ? Cache::remember('main_menu_main-menu_'.$store->id, 300, fn () => $menuService->getMenuByLocation('main-menu', $store->id))
            : $menuService->getMenuByLocation('main-menu', null);
        View::share('mainMenu', $mainMenu);

        $secondMenu = $store
            ? Cache::remember('second_menu_second-menu_'.$store->id, 300, fn () => $menuService->getMenuByLocation('second-menu', $store->id))
            : $menuService->getMenuByLocation('second-menu', null);
        View::share('secondMenu', $secondMenu);

        $cmsPages = $store
            ? Page::query()
                ->where('status', Page::STATUS_PUBLISHED)
                ->where(fn ($q) => $q->where('store_id', $store->id)->orWhereNull('store_id'))
                ->orderByRaw('store_id IS NOT NULL DESC')
                ->orderBy('title')
                ->get(['id', 'title', 'slug'])
            : Page::query()->where('status', Page::STATUS_PUBLISHED)->whereNull('store_id')->orderBy('title')->get(['id', 'title', 'slug']);
        View::share('cmsPages', $cmsPages);

        return $next($request);
    }
}
