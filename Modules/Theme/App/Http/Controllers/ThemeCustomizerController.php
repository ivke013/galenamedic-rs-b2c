<?php

namespace Modules\Theme\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Igaster\LaravelTheme\Facades\Theme as ThemeFacade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Store\App\Models\Store;
use Modules\Theme\App\Models\Theme;
use Modules\Theme\App\Services\ThemeManagerService;

class ThemeCustomizerController extends Controller
{
    public function __construct(
        protected ThemeManagerService $manager
    ) {}

    public function storefront(string $theme, Request $request): View|RedirectResponse
    {
        $themeModel = Theme::where('name', $theme)->where('type', 'storefront')->firstOrFail();
        $storeId = (int) $request->get('store_id');
        $store = Store::findOrFail($storeId);

        $settings = $this->manager->getCustomizerSettings($storeId, $theme);
        $defaults = $this->manager->defaultCustomizerSettings();

        return view('theme::customizer.storefront', [
            'theme' => $themeModel,
            'store' => $store,
            'settings' => array_merge($defaults, $settings),
        ]);
    }

    public function updateStorefront(string $theme, Request $request): RedirectResponse
    {
        $themeModel = Theme::where('name', $theme)->where('type', 'storefront')->firstOrFail();
        $storeId = (int) $request->get('store_id');
        $store = Store::findOrFail($storeId);

        $customCss = $request->input('custom_css', '');
        $customJs = $request->input('custom_js', '');
        $settings = ['custom_css' => $customCss, 'custom_js' => $customJs];

        $this->manager->saveCustomizerSettings($storeId, $theme, $settings);

        return redirect()->route('admin.themes.customizer', ['theme' => $theme, 'store_id' => $storeId])
            ->with('success', __('theme::theme.customizer_saved'));
    }

    public function preview(string $theme, Request $request): View
    {
        $themeModel = Theme::where('name', $theme)->where('type', 'storefront')->firstOrFail();
        $storeId = (int) $request->get('store_id');
        $store = Store::findOrFail($storeId);

        ThemeFacade::set($theme);
        app()->instance('currentStore', $store);

        return view('theme::home');
    }

    public function adminCustomizer(string $theme): View
    {
        $themeModel = Theme::where('name', $theme)->where('type', 'admin')->firstOrFail();
        $settings = $this->manager->getAdminThemeSettings();

        return view('theme::customizer.admin', [
            'theme' => $themeModel,
            'settings' => $settings,
        ]);
    }

    public function updateAdminCustomizer(string $theme, Request $request): RedirectResponse
    {
        Theme::where('name', $theme)->where('type', 'admin')->firstOrFail();

        $settings = [
            'logo' => $request->input('logo', ''),
            'favicon' => $request->input('favicon', ''),
            'primary_color' => $request->input('primary_color', '#3699FF'),
            'secondary_color' => $request->input('secondary_color', '#6c757d'),
        ];
        $this->manager->setAdminThemeSettings($settings);

        return redirect()->route('admin.themes.admin-customizer', $theme)
            ->with('success', __('theme::theme.customizer_saved'));
    }
}
