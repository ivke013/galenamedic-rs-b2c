<?php

namespace Modules\Theme\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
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

    public function create(): View
    {
        return view('theme::manager.create');
    }

    public function createFromSkeletonForm(): View
    {
        return view('theme::manager.create-from-skeleton');
    }

    public function storeFromSkeleton(Request $request): RedirectResponse
    {
        $request->validate([
            'slug' => 'required|string|max:100',
            'title' => 'required|string|max:255',
        ]);

        $theme = $this->manager->createFromSkeleton(
            $request->input('slug'),
            $request->input('title')
        );

        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.theme_created_from_skeleton', ['name' => $theme->title, 'slug' => $theme->name]));
    }

    public function index(Request $request): View
    {
        $storefrontThemes = Theme::where('type', 'storefront')->orderBy('title')->get();
        $stores = Store::active()->orderBy('name')->get();
        $defaultStoreId = Store::active()->default()->value('id') ?? $stores->first()?->id ?? 0;
        $currentStoreId = (int) $request->get('store_id', $defaultStoreId);

        return view('theme::manager.index', [
            'storefrontThemes' => $storefrontThemes,
            'stores' => $stores,
            'currentStoreId' => $currentStoreId,
        ]);
    }

    public function activate(int $id, Request $request): RedirectResponse
    {
        $theme = Theme::findOrFail($id);
        if (!$theme->isStorefront()) {
            abort(403, __('theme::theme.admin_theme_not_changeable'));
        }
        $storeId = (int) $request->get('store_id');
        $store = Store::findOrFail($storeId);
        $this->manager->activateForStore($theme, $store);
        return redirect()->route('admin.themes.index', ['store_id' => $storeId])
            ->with('success', __('theme::theme.activated'));
    }

    public function customize(int $id, Request $request): RedirectResponse
    {
        $theme = Theme::findOrFail($id);
        if (!$theme->isStorefront()) {
            abort(403, __('theme::theme.admin_theme_not_changeable'));
        }
        $storeId = (int) $request->get('store_id');
        $store = Store::findOrFail($storeId);
        return redirect()->route('admin.themes.customizer', ['theme' => $theme->name, 'store_id' => $storeId]);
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

    public function thumbnail(string $theme)
    {
        $themeModel = Theme::where('name', $theme)->where('type', 'storefront')->firstOrFail();
        $file = $themeModel->thumbnail ?? 'screenshot.png';
        $file = basename($file);
        $path = base_path('themes') . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $themeModel->path) . '/' . $file;

        if (!File::exists($path) || !File::isFile($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                default => 'image/png',
            },
        ]);
    }
}
