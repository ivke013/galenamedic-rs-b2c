<?php

namespace Modules\Theme\App\Services;

use Illuminate\Support\Facades\File;
use Modules\Theme\App\Models\Theme;
use ZipArchive;

class ThemeExportService
{
    protected string $themesPath;

    public function __construct()
    {
        $this->themesPath = base_path('themes');
    }

    /**
     * Create ZIP of theme folder and return path to temp file.
     */
    public function exportToZip(Theme $theme): string
    {
        $sourcePath = $this->themesPath . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $theme->path);
        if (!File::isDirectory($sourcePath)) {
            throw new \RuntimeException(__('theme::theme.theme_folder_not_found'));
        }

        $zipPath = sys_get_temp_dir() . '/theme-export-' . $theme->name . '-' . uniqid() . '.zip';
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Cannot create ZIP file.');
        }

        $this->addDirectoryToZip($zip, $sourcePath, $theme->name);

        $zip->close();

        return $zipPath;
    }

    protected function addDirectoryToZip(ZipArchive $zip, string $sourcePath, string $baseName): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourcePath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($items as $item) {
            if (!$item->isDir()) {
                $filePath = $item->getRealPath();
                $relativePath = $baseName . '/' . substr($filePath, strlen($sourcePath) + 1);
                $relativePath = str_replace('\\', '/', $relativePath);
                $zip->addFile($filePath, $relativePath);
            }
        }
    }
}
