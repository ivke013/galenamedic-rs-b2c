<?php

namespace Modules\Theme\App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\Theme\App\Models\Theme;
use ZipArchive;

class ThemeUploadService
{
    protected string $themesBasePath;

    public function __construct()
    {
        $this->themesBasePath = base_path('themes');
    }

    public function upload(UploadedFile $file): Theme
    {
        $tempPath = $file->getRealPath();

        $zip = new ZipArchive;
        if ($zip->open($tempPath) !== true) {
            throw new \InvalidArgumentException(__('theme::theme.invalid_zip'));
        }

        $themeSlug = $this->extractThemeSlugFromZip($zip);
        if (!$themeSlug) {
            $themeSlug = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        }
        $slug = Str::slug($themeSlug);
        $extractPath = $this->themesBasePath . '/' . $slug;

        if (File::isDirectory($extractPath)) {
            File::deleteDirectory($extractPath);
        }
        File::ensureDirectoryExists($this->themesBasePath);

        $tempPath = sys_get_temp_dir() . '/theme-upload-' . uniqid();
        File::ensureDirectoryExists($tempPath);
        $zip->extractTo($tempPath);
        $zip->close();

        $extractedRoot = $this->findThemeRootInExtracted($tempPath);
        if (!$extractedRoot) {
            File::deleteDirectory($tempPath);
            throw new \InvalidArgumentException(__('theme::theme.missing_required_file', [
                'file' => 'theme.json',
                'label' => __('theme::theme.required_theme_json'),
            ]));
        }

        if (!$this->moveOrCopyDirectory($extractedRoot, $extractPath)) {
            File::deleteDirectory($tempPath);
            throw new \RuntimeException('Failed to move theme files to destination.');
        }
        File::deleteDirectory($tempPath);

        $this->validateRequiredFiles($extractPath);

        $meta = $this->readThemeMeta($extractPath);

        $theme = Theme::updateOrCreate(
            ['name' => $meta['name'] ?? $slug],
            [
                'title' => $meta['title'] ?? Str::title(str_replace('-', ' ', $slug)),
                'version' => $meta['version'] ?? '1.0.0',
                'author' => $meta['author'] ?? null,
                'description' => $meta['description'] ?? null,
                'path' => $slug,
                'thumbnail' => $this->findThumbnail($extractPath),
                'type' => 'storefront',
            ]
        );

        return $theme;
    }

    /**
     * Find the directory that contains theme.json (or yaml/yml) within extracted zip.
     * Handles: root-level files, single wrapper folder, or nested structure (e.g. __MACOSX + theme folder).
     */
    protected function findThemeRootInExtracted(string $tempPath): ?string
    {
        foreach (['theme.json', 'theme.yaml', 'theme.yml'] as $metaFile) {
            $path = $tempPath . '/' . $metaFile;
            if (File::exists($path) && File::isFile($path)) {
                return $tempPath;
            }
        }

        $entries = array_filter(scandir($tempPath), fn ($e) => $e !== '.' && $e !== '..');
        foreach ($entries as $entry) {
            $subPath = $tempPath . '/' . $entry;
            if (!is_dir($subPath)) {
                continue;
            }
            foreach (['theme.json', 'theme.yaml', 'theme.yml'] as $metaFile) {
                $fp = $subPath . '/' . $metaFile;
                if (File::exists($fp) && File::isFile($fp)) {
                    return $subPath;
                }
            }
        }

        return null;
    }

    /**
     * Move directory; use copy+delete when rename fails (e.g. cross-drive on Windows).
     */
    protected function moveOrCopyDirectory(string $from, string $to): bool
    {
        if (@rename($from, $to) === true) {
            return true;
        }
        if (File::copyDirectory($from, $to)) {
            return File::deleteDirectory($from);
        }
        return false;
    }

    protected function extractThemeSlugFromZip(ZipArchive $zip): ?string
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^[^/]+/theme\.(json|yaml|yml)$#', $name)) {
                return preg_replace('#/theme\.(json|yaml|yml)$#', '', $name);
            }
            if (basename($name) === 'theme.json' || basename($name) === 'theme.yaml' || basename($name) === 'theme.yml') {
                $dir = dirname($name);
                return $dir === '.' ? null : $dir;
            }
        }
        return null;
    }

    protected function readThemeMeta(string $extractPath): array
    {
        $jsonPath = $extractPath . '/theme.json';
        $yamlPath = $extractPath . '/theme.yaml';
        $ymlPath = $extractPath . '/theme.yml';

        if (File::exists($jsonPath)) {
            $content = File::get($jsonPath);
            $data = json_decode($content, true);
            return is_array($data) ? $data : [];
        }

        if (File::exists($yamlPath) || File::exists($ymlPath)) {
            $path = File::exists($yamlPath) ? $yamlPath : $ymlPath;
            if (class_exists(\Symfony\Component\Yaml\Yaml::class)) {
                return \Symfony\Component\Yaml\Yaml::parseFile($path) ?? [];
            }
        }

        return [];
    }

    protected function validateRequiredFiles(string $extractPath): void
    {
        $required = [
            'theme.json' => __('theme::theme.required_theme_json'),
            'assets/css/app.css' => __('theme::theme.required_app_css'),
            'assets/js/functions.js' => __('theme::theme.required_functions_js'),
            'screenshot.png' => __('theme::theme.required_screenshot'),
        ];

        foreach ($required as $file => $label) {
            if ($file === 'theme.json') {
                $found = File::exists($extractPath . '/theme.json')
                    || File::exists($extractPath . '/theme.yaml')
                    || File::exists($extractPath . '/theme.yml');
            } else {
                $found = File::exists($extractPath . '/' . $file);
            }
            if (!$found) {
                throw new \InvalidArgumentException(__('theme::theme.missing_required_file', ['file' => $file, 'label' => $label]));
            }
        }
    }

    protected function findThumbnail(string $extractPath): string
    {
        if (File::exists($extractPath . '/screenshot.png')) {
            return 'screenshot.png';
        }
        $fallbacks = ['screenshot.jpg', 'thumbnail.png', 'thumbnail.jpg', 'preview.png'];
        foreach ($fallbacks as $file) {
            if (File::exists($extractPath . '/' . $file)) {
                return $file;
            }
        }
        return 'screenshot.png';
    }
}
