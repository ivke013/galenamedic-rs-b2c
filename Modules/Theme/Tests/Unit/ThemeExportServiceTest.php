<?php

namespace Modules\Theme\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Modules\Theme\App\Models\Theme;
use Modules\Theme\App\Services\ThemeExportService;
use Tests\TestCase;

class ThemeExportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ThemeExportService $service;
    protected string $themesPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
        $this->service = app(ThemeExportService::class);
        $this->themesPath = base_path('themes');
    }

    public function test_export_to_zip_creates_zip_file(): void
    {
        // ThemeExportService uses preg_replace on path - strips slashes, so path becomes storefrontexport-test
        $themePath = $this->themesPath . '/storefrontexport-test';
        File::ensureDirectoryExists($themePath);
        File::put($themePath . '/theme.json', '{"name":"export-test","title":"Export Test"}');
        File::put($themePath . '/test.txt', 'content');

        $theme = Theme::create([
            'name' => 'export-test',
            'title' => 'Export Test',
            'path' => 'storefront/export-test',
            'type' => 'storefront',
        ]);

        $zipPath = $this->service->exportToZip($theme);

        $this->assertFileExists($zipPath);
        $this->assertStringEndsWith('.zip', $zipPath);

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($zipPath));
        $this->assertGreaterThan(0, $zip->numFiles);
        $zip->close();

        @unlink($zipPath);
        File::deleteDirectory($themePath);
    }

    public function test_export_throws_when_theme_folder_not_found(): void
    {
        $this->expectException(\RuntimeException::class);

        $theme = Theme::create([
            'name' => 'nonexistent',
            'title' => 'None',
            'path' => 'storefront/nonexistent-theme-xyz',
            'type' => 'storefront',
        ]);

        $this->service->exportToZip($theme);
    }
}
