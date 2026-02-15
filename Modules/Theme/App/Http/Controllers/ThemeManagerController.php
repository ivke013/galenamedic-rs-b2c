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
use Modules\Theme\App\Services\ThemeExportService;
use Modules\Theme\App\Services\ThemeManagerService;
use Modules\Theme\App\Services\ThemeUploadService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ThemeManagerController extends Controller
{
    public function __construct(
        protected ThemeManagerService $manager,
        protected ThemeUploadService $uploader,
        protected ThemeExportService $exporter
    ) {}

    public function create(): View
    {
        return view('theme::manager.create');
    }

    public function createFromSkeletonForm(): View
    {
        return view('theme::manager.create-from-skeleton');
    }

    public function createBlankForm(): View
    {
        return view('theme::manager.create-blank');
    }

    public function storeBlank(Request $request): RedirectResponse
    {
        $request->validate([
            'slug' => 'required|string|max:100',
            'title' => 'required|string|max:255',
        ]);

        $theme = $this->manager->createBlankTheme(
            $request->input('slug'),
            $request->input('title')
        );

        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.theme_created_from_skeleton', ['name' => $theme->title, 'slug' => $theme->name]));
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

    public function createFromAdminSkeletonForm(): View
    {
        return view('theme::manager.create-from-admin-skeleton');
    }

    public function createBlankAdminForm(): View
    {
        return view('theme::manager.create-blank-admin');
    }

    public function storeFromAdminSkeleton(Request $request): RedirectResponse
    {
        $request->validate([
            'slug' => 'required|string|max:100',
            'title' => 'required|string|max:255',
        ]);

        $theme = $this->manager->createFromAdminSkeleton(
            $request->input('slug'),
            $request->input('title')
        );

        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.theme_created_from_skeleton', ['name' => $theme->title, 'slug' => $theme->name]));
    }

    public function storeBlankAdmin(Request $request): RedirectResponse
    {
        $request->validate([
            'slug' => 'required|string|max:100',
            'title' => 'required|string|max:255',
        ]);

        $theme = $this->manager->createBlankAdminTheme(
            $request->input('slug'),
            $request->input('title')
        );

        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.theme_created_from_skeleton', ['name' => $theme->title, 'slug' => $theme->name]));
    }

    public function duplicateForm(int $id): View
    {
        $source = Theme::findOrFail($id);
        return view('theme::manager.duplicate', ['source' => $source]);
    }

    public function storeDuplicate(int $id, Request $request): RedirectResponse
    {
        $source = Theme::findOrFail($id);
        $request->validate([
            'slug' => 'required|string|max:100',
            'title' => 'required|string|max:255',
        ]);

        $theme = $this->manager->duplicateTheme(
            $source,
            $request->input('slug'),
            $request->input('title')
        );

        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.theme_duplicated', ['name' => $theme->title]));
    }

    public function index(Request $request): View
    {
        $storefrontThemes = Theme::where('type', 'storefront')->orderBy('title')->get();
        $adminThemes = Theme::where('type', 'admin')->orderBy('title')->get();
        $currentAdminTheme = $this->manager->getAdminTheme();
        $stores = Store::active()->orderBy('name')->get();
        $defaultStoreId = Store::active()->default()->value('id') ?? $stores->first()?->id ?? 0;
        $currentStoreId = (int) $request->get('store_id', $defaultStoreId);

        return view('theme::manager.index', [
            'storefrontThemes' => $storefrontThemes,
            'adminThemes' => $adminThemes,
            'currentAdminTheme' => $currentAdminTheme,
            'stores' => $stores,
            'currentStoreId' => $currentStoreId,
        ]);
    }

    public function activate(int $id, Request $request): RedirectResponse
    {
        $theme = Theme::findOrFail($id);
        if ($theme->isAdmin()) {
            $this->manager->activateAdminTheme($theme);
            return redirect()->route('admin.themes.index')
                ->with('success', __('theme::theme.admin_theme_activated'));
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
        if ($theme->isAdmin()) {
            return redirect()->route('admin.themes.admin-customizer', $theme->name);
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
            'theme_type' => 'nullable|in:storefront,admin',
        ]);

        $themeType = $request->input('theme_type', 'storefront');
        $theme = $this->uploader->upload($request->file('theme_zip'), $themeType);
        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.uploaded', ['name' => $theme->title]));
    }

    public function uploadScreenshotForm(int $id): View
    {
        $theme = Theme::findOrFail($id);
        return view('theme::manager.upload-screenshot', ['theme' => $theme]);
    }

    public function uploadScreenshot(int $id, Request $request): RedirectResponse
    {
        $theme = Theme::findOrFail($id);

        $request->validate([
            'screenshot' => 'required|image|mimes:png,jpg,jpeg|max:4096',
        ]);

        $themePath = base_path('themes') . '/' . $theme->path;
        File::ensureDirectoryExists($themePath);

        foreach (['screenshot.png', 'screenshot.jpg'] as $old) {
            $oldPath = $themePath . '/' . $old;
            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
        }

        $file = $request->file('screenshot');
        $ext = strtolower($file->getClientOriginalExtension());
        $filename = in_array($ext, ['jpg', 'jpeg']) ? 'screenshot.jpg' : 'screenshot.png';
        $file->move($themePath, $filename);

        $theme->update(['thumbnail' => $filename]);

        return redirect()->route('admin.themes.index')
            ->with('success', __('theme::theme.screenshot_uploaded'));
    }

    public function export(int $id): BinaryFileResponse
    {
        $theme = Theme::findOrFail($id);
        $zipPath = $this->exporter->exportToZip($theme);
        $filename = $theme->name . '.zip';

        return response()->download($zipPath, $filename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    private const THUMBNAIL_MAX_WIDTH = 400;
    private const THUMBNAIL_MAX_HEIGHT = 300;

    public function thumbnail(string $theme)
    {
        $themeModel = Theme::where('name', $theme)->firstOrFail();
        $file = $themeModel->thumbnail ?? 'screenshot.png';
        $file = basename($file);
        $sourcePath = base_path('themes') . '/' . $themeModel->path . '/' . $file;

        if (!File::exists($sourcePath) || !File::isFile($sourcePath)) {
            abort(404);
        }

        $cacheDir = storage_path('app/theme-thumbnails');
        $cacheKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $themeModel->name) . '_' . filemtime($sourcePath) . '.jpg';
        $cachePath = $cacheDir . '/' . $cacheKey;

        if (File::exists($cachePath)) {
            return response()->file($cachePath, ['Content-Type' => 'image/jpeg']);
        }

        $resized = $this->resizeThumbnail($sourcePath);
        if ($resized !== null) {
            File::ensureDirectoryExists($cacheDir);
            imagejpeg($resized, $cachePath, 85);
            imagedestroy($resized);
            return response()->file($cachePath, ['Content-Type' => 'image/jpeg']);
        }

        return response()->file($sourcePath, [
            'Content-Type' => match (strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION))) {
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                default => 'image/png',
            },
        ]);
    }

    private function resizeThumbnail(string $sourcePath): ?\GdImage
    {
        $info = @getimagesize($sourcePath);
        if (!$info || !isset($info[0], $info[1])) {
            return null;
        }
        [$width, $height] = [$info[0], $info[1]];

        $src = match ($info[2] ?? 0) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_GIF => @imagecreatefromgif($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : null,
            default => null,
        };
        if (!$src) {
            return null;
        }

        if ($width <= self::THUMBNAIL_MAX_WIDTH && $height <= self::THUMBNAIL_MAX_HEIGHT) {
            return $src;
        }

        $ratio = min(self::THUMBNAIL_MAX_WIDTH / $width, self::THUMBNAIL_MAX_HEIGHT / $height);
        $newWidth = (int) round($width * $ratio);
        $newHeight = (int) round($height * $ratio);

        $dst = imagecreatetruecolor($newWidth, $newHeight);
        if (!$dst) {
            imagedestroy($src);
            return null;
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($src);
        return $dst;
    }
}
