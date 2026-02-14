<?php

namespace Modules\Theme\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Store\App\Models\Store;
use Modules\Theme\App\Models\Theme;
use Modules\Theme\App\Services\ThemeManagerService;
use Modules\Theme\App\Services\ThemeUploadService;

class ThemeManagerController extends Controller
{
    public function __construct(
        protected ThemeManagerService $manager,
        protected ThemeUploadService $uploader
    ) {}

    public function index(Request $request): View
    {
        $storefrontThemes = Theme::where('type', 'storefront')->orderBy('title')->get();
        $adminThemes = Theme::where('type', 'admin')->orderBy('title')->get();
        $stores = Store::active()->orderBy('name')->get();
        $defaultStoreId = Store::active()->default()->value('id') ?? $stores->first()?->id ?? 0;
        $currentStoreId = (int) $request->get('store_id', $defaultStoreId);

        return view('theme::manager.index', [
            'storefrontThemes' => $storefrontThemes,
            'adminThemes' => $adminThemes,
            'stores' => $stores,
            'currentStoreId' => $currentStoreId,
            'adminTheme' => $this->manager->getAdminTheme(),
        ]);
    }

    public function activate(int $id, Request $request): RedirectResponse
    {
        $theme = Theme::findOrFail($id);
        $storeId = (int) $request->get('store_id');

        if ($theme->isStorefront()) {
            $store = Store::findOrFail($storeId);
            $this->manager->activateForStore($theme, $store);
            return redirect()->route('admin.themes.index', ['store_id' => $storeId])
                ->with('success', __('theme::theme.activated'));
        }

        $this->manager->setAdminTheme($theme->name);
        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.admin_theme_activated'));
    }

    public function customize(int $id, Request $request): RedirectResponse|View
    {
        $theme = Theme::findOrFail($id);
        $storeId = (int) $request->get('store_id');

        if ($theme->isStorefront()) {
            $store = Store::findOrFail($storeId);
            return redirect()->route('admin.themes.customizer', ['theme' => $theme->name, 'store_id' => $storeId]);
        }

        return redirect()->route('admin.themes.admin-customizer', ['theme' => $theme->name]);
    }

    public function destroy(int $id, Request $request): RedirectResponse
    {
        $theme = Theme::findOrFail($id);
        $this->manager->deleteTheme($theme);
        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.deleted'));
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'theme_zip' => 'required|file|mimes:zip|max:20480',
        ]);

        $theme = $this->uploader->upload($request->file('theme_zip'));
        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.uploaded', ['name' => $theme->title]));
    }
}
