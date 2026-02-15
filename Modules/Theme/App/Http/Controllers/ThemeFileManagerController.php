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
        $themeModel = Theme::where('name', $theme)->firstOrFail();
        $themePath = $this->resolveThemePath($theme);

        return view('theme::files.index', [
            'theme' => $themeModel,
            'themePath' => $themePath,
            'files' => $this->listDirectory($themePath, ''),
        ]);
    }

    public function listFiles(string $theme, Request $request): JsonResponse
    {
        Theme::where('name', $theme)->firstOrFail();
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
        Theme::where('name', $theme)->firstOrFail();
        $themePath = $this->resolveThemePath($theme);
        $relativePath = $request->get('path', '');

        $fullPath = $this->resolvePath($themePath, $relativePath);
        if (!$fullPath || !File::isFile($fullPath)) {
            return response()->json(['error' => 'File not found'], 404);
        }

        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'];

        if (in_array($extension, $imageExtensions)) {
            $content = base64_encode(File::get($fullPath));
            $mime = match ($extension) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
                'ico' => 'image/x-icon',
                default => 'application/octet-stream',
            };
            return response()->json([
                'path' => $relativePath,
                'content' => $content,
                'extension' => $extension,
                'isImage' => true,
                'mime' => $mime,
            ]);
        }

        return response()->json([
            'path' => $relativePath,
            'content' => File::get($fullPath),
            'extension' => $extension,
        ]);
    }

    public function saveFile(string $theme, Request $request): JsonResponse
    {
        Theme::where('name', $theme)->firstOrFail();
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

    public function uploadFile(string $theme, Request $request): JsonResponse
    {
        Theme::where('name', $theme)->firstOrFail();
        $themePath = $this->resolveThemePath($theme);
        $relativePath = trim($request->input('path', ''), '/');
        $uploadedFiles = $request->file('file');
        $files = is_array($uploadedFiles) ? $uploadedFiles : ($uploadedFiles ? [$uploadedFiles] : []);

        if (empty($files)) {
            return response()->json(['error' => 'No valid file uploaded'], 400);
        }

        $targetDir = $relativePath
            ? $this->resolvePath($themePath, $relativePath)
            : $themePath;
        if (!$targetDir) {
            return response()->json(['error' => 'Invalid folder path'], 400);
        }
        if (!File::isDirectory($targetDir)) {
            File::ensureDirectoryExists($targetDir);
        }

        $uploaded = [];
        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $filename = $file->getClientOriginalName();
            $fullPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
            if (File::exists($fullPath)) {
                continue;
            }
            $file->move($targetDir, $filename);
            $uploaded[] = $relativePath ? $relativePath . '/' . $filename : $filename;
        }

        if (empty($uploaded)) {
            return response()->json(['error' => 'No files were uploaded (file may already exist)'], 400);
        }

        return response()->json(['success' => true, 'paths' => $uploaded]);
    }

    public function createFile(string $theme, Request $request): JsonResponse
    {
        Theme::where('name', $theme)->firstOrFail();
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
        Theme::where('name', $theme)->firstOrFail();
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

    protected function resolveThemePath(string $theme): string
    {
        $model = Theme::where('name', $theme)->first();
        $relativePath = $model ? $model->path : preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $theme);
        $path = $this->themesPath . '/' . $relativePath;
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
