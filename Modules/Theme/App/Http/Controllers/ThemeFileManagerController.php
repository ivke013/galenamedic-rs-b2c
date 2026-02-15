<?php

namespace Modules\Theme\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Modules\Theme\App\Models\Theme;

class ThemeFileManagerController extends Controller
{
    protected string $themesPath;

    public function __construct()
    {
        $this->themesPath = base_path('themes');
    }

    public function index(string $theme): View|JsonResponse
    {
        $themeModel = Theme::where('name', $theme)->where('type', 'storefront')->firstOrFail();
        $themePath = $this->resolveThemePath($theme);

        return view('theme::files.index', [
            'theme' => $themeModel,
            'themePath' => $themePath,
            'files' => $this->listDirectory($themePath, ''),
        ]);
    }

    public function listFiles(string $theme, Request $request): JsonResponse
    {
        $this->ensureStorefrontTheme($theme);
        $themePath = $this->resolveThemePath($theme);
        $relativePath = $request->get('path', '');

        $fullPath = $this->resolvePath($themePath, $relativePath);
        if (!$fullPath) {
            return response()->json(['error' => 'Invalid path'], 400);
        }

        return response()->json([
            'files' => $this->listDirectory($fullPath, $relativePath),
        ]);
    }

    public function getFile(string $theme, Request $request): JsonResponse
    {
        $this->ensureStorefrontTheme($theme);
        $themePath = $this->resolveThemePath($theme);
        $relativePath = $request->get('path', '');

        $fullPath = $this->resolvePath($themePath, $relativePath);
        if (!$fullPath || !File::isFile($fullPath)) {
            return response()->json(['error' => 'File not found'], 404);
        }

        $content = File::get($fullPath);
        $extension = pathinfo($fullPath, PATHINFO_EXTENSION);

        return response()->json([
            'path' => $relativePath,
            'content' => $content,
            'extension' => $extension,
        ]);
    }

    public function saveFile(string $theme, Request $request): JsonResponse
    {
        $this->ensureStorefrontTheme($theme);
        $themePath = $this->resolveThemePath($theme);
        $relativePath = $request->input('path', '');
        $content = $request->input('content', '');

        $fullPath = $this->resolvePath($themePath, $relativePath);
        if (!$fullPath || !File::isFile($fullPath)) {
            return response()->json(['error' => 'File not found'], 404);
        }

        File::put($fullPath, $content);

        return response()->json(['success' => true]);
    }

    public function createFile(string $theme, Request $request): JsonResponse
    {
        $this->ensureStorefrontTheme($theme);
        $themePath = $this->resolveThemePath($theme);
        $relativePath = trim($request->input('path', ''), '/');
        $isDirectory = (bool) $request->input('is_directory', false);
        $content = $request->input('content', '');

        if (empty($relativePath)) {
            return response()->json(['error' => 'Path is required'], 400);
        }

        $fullPath = $this->resolvePath($themePath, $relativePath);
        if (!$fullPath) {
            return response()->json(['error' => 'Invalid path'], 400);
        }

        if (File::exists($fullPath)) {
            return response()->json(['error' => 'File or folder already exists'], 400);
        }

        if ($isDirectory) {
            File::ensureDirectoryExists($fullPath);
        } else {
            File::ensureDirectoryExists(dirname($fullPath));
            File::put($fullPath, $content);
        }

        return response()->json(['success' => true, 'path' => $relativePath]);
    }

    public function deleteFile(string $theme, Request $request): JsonResponse
    {
        $this->ensureStorefrontTheme($theme);
        $themePath = $this->resolveThemePath($theme);
        $relativePath = $request->input('path', '');

        $fullPath = $this->resolvePath($themePath, $relativePath);
        if (!$fullPath) {
            return response()->json(['error' => 'Invalid path'], 400);
        }

        if ($fullPath === $themePath) {
            return response()->json(['error' => 'Cannot delete theme root'], 400);
        }

        if (!File::exists($fullPath)) {
            return response()->json(['error' => 'Not found'], 404);
        }

        File::isDirectory($fullPath)
            ? File::deleteDirectory($fullPath)
            : File::delete($fullPath);

        return response()->json(['success' => true]);
    }

    protected function ensureStorefrontTheme(string $theme): void
    {
        Theme::where('name', $theme)->where('type', 'storefront')->firstOrFail();
    }

    protected function resolveThemePath(string $theme): string
    {
        $path = $this->themesPath . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);
        return realpath($path) ?: $path;
    }

    protected function resolvePath(string $themePath, string $relativePath): ?string
    {
        $relativePath = preg_replace('/\.\./', '', trim($relativePath, '/'));
        $fullPath = $relativePath
            ? rtrim($themePath, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath)
            : rtrim($themePath, '/\\');
        $themeNorm = rtrim(str_replace('\\', '/', realpath($themePath) ?: $themePath), '/') . '/';
        $fullNorm = str_replace('\\', '/', $fullPath);
        return str_starts_with($fullNorm, $themeNorm) || $fullNorm === rtrim($themeNorm, '/') ? $fullPath : null;
    }

    protected function listDirectory(string $path, string $relativePrefix): array
    {
        if (!File::isDirectory($path)) {
            return [];
        }

        $items = [];
        foreach (File::directories($path) as $dir) {
            $name = basename($dir);
            if ($name === 'node_modules' || $name === '.git') {
                continue;
            }
            $rel = $relativePrefix ? $relativePrefix . '/' . $name : $name;
            $items[] = ['name' => $name, 'path' => $rel, 'type' => 'dir'];
        }
        foreach (File::files($path) as $file) {
            $name = $file->getFilename();
            $rel = $relativePrefix ? $relativePrefix . '/' . $name : $name;
            $items[] = ['name' => $name, 'path' => $rel, 'type' => 'file'];
        }
        usort($items, fn ($a, $b) => strcmp(
            ($a['type'] === 'dir' ? '0' : '1') . $a['name'],
            ($b['type'] === 'dir' ? '0' : '1') . $b['name']
        ));
        return $items;
    }
}
