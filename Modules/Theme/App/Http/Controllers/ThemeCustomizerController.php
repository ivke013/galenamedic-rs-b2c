<?php

namespace Modules\Theme\App\Http\Controllers;

use App\Http\Controllers\Controller;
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

        $settings = $this->manager->defaultCustomizerSettings();
        $allowed = array_keys($settings);
        $input = array_intersect_key($request->only($allowed), array_flip($allowed));
        $merged = array_merge($settings, $input);

        $this->manager->saveCustomizerSettings($storeId, $theme, $merged);

        return redirect()->route('admin.themes.customizer', ['theme' => $theme, 'store_id' => $storeId])
            ->with('success', __('theme::theme.customizer_saved'));
    }
}
