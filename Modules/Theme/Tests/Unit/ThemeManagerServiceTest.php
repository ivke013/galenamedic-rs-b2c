<?php

namespace Modules\Theme\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Store\App\Models\Store;
use Modules\Theme\App\Models\StoreThemeSetting;
use Modules\Theme\App\Models\Theme;
use Modules\Theme\App\Services\ThemeManagerService;
use Tests\TestCase;

class ThemeManagerServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ThemeManagerService $service;
    protected string $themesPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
        $this->service = app(ThemeManagerService::class);
        $this->themesPath = base_path('themes');
        File::ensureDirectoryExists($this->themesPath);
    }

    protected function tearDown(): void
    {
        $testThemePath = $this->themesPath . '/storefront/storefront-unit-test';
        if (File::isDirectory($testThemePath)) {
            File::deleteDirectory($testThemePath);
        }
        $testAdminPath = $this->themesPath . '/admin/admin-unit-test';
        if (File::isDirectory($testAdminPath)) {
            File::deleteDirectory($testAdminPath);
        }
        parent::tearDown();
    }

    public function test_activate_for_store_sets_storefront_theme(): void
    {
        $store = Store::create([
            'name' => 'Test',
            'domain' => 'test.local',
            'code' => 'T',
            'is_active' => true,
        ]);

        $theme = Theme::create([
            'name' => 'storefront-test',
            'title' => 'Test',
            'path' => 'storefront/storefront-test',
            'type' => 'storefront',
        ]);

        $this->service->activateForStore($theme, $store);

        $store->refresh();
        $this->assertSame('storefront-test', $store->storefront_theme);
    }

    public function test_activate_for_store_throws_for_admin_theme(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $store = Store::create([
            'name' => 'Test',
            'domain' => 'test.local',
            'code' => 'T',
            'is_active' => true,
        ]);

        $theme = Theme::create([
            'name' => 'admin-test',
            'title' => 'Admin',
            'path' => 'admin/admin-test',
            'type' => 'admin',
        ]);

        $this->service->activateForStore($theme, $store);
    }

    public function test_deactivate_from_store_clears_theme(): void
    {
        $store = Store::create([
            'name' => 'Test',
            'domain' => 'test.local',
            'code' => 'T',
            'is_active' => true,
            'storefront_theme' => 'storefront-test',
        ]);

        $this->service->deactivateFromStore($store);

        $store->refresh();
        $this->assertNull($store->storefront_theme);
    }

    public function test_default_customizer_settings_returns_keys(): void
    {
        $defaults = $this->service->defaultCustomizerSettings();
        $this->assertArrayHasKey('custom_css', $defaults);
        $this->assertArrayHasKey('custom_js', $defaults);
        $this->assertSame('', $defaults['custom_css']);
        $this->assertSame('', $defaults['custom_js']);
    }

    public function test_get_customizer_settings_returns_defaults_when_none_saved(): void
    {
        $store = Store::create([
            'name' => 'Test',
            'domain' => 'test.local',
            'code' => 'T',
            'is_active' => true,
        ]);

        $settings = $this->service->getCustomizerSettings($store->id, 'storefront-clasic');
        $this->assertArrayHasKey('custom_css', $settings);
        $this->assertArrayHasKey('custom_js', $settings);
    }

    public function test_save_and_get_customizer_settings(): void
    {
        $store = Store::create([
            'name' => 'Test',
            'domain' => 'test.local',
            'code' => 'T',
            'is_active' => true,
        ]);

        $this->service->saveCustomizerSettings($store->id, 'storefront-clasic', [
            'custom_css' => 'body { color: red; }',
            'custom_js' => 'alert(1);',
        ]);

        $settings = $this->service->getCustomizerSettings($store->id, 'storefront-clasic');
        $this->assertSame('body { color: red; }', $settings['custom_css']);
        $this->assertSame('alert(1);', $settings['custom_js']);
    }

    public function test_create_blank_theme_creates_directory_structure(): void
    {
        $theme = $this->service->createBlankTheme('unit-test', 'Unit Test Theme');

        $this->assertInstanceOf(Theme::class, $theme);
        $this->assertSame('storefront-unit-test', $theme->name);
        $this->assertSame('storefront', $theme->type);
        $this->assertTrue(File::isDirectory($theme->full_path));
        $this->assertTrue(File::exists($theme->full_path . '/theme.json'));
        $this->assertTrue(File::exists($theme->full_path . '/views/layouts/app.blade.php'));
        $this->assertTrue(File::exists($theme->full_path . '/assets/css/app.css'));

        File::deleteDirectory($theme->full_path);
    }

    public function test_create_blank_theme_throws_for_empty_slug(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->createBlankTheme('', 'Title');
    }

    public function test_create_blank_theme_throws_for_skeleton_reserved(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->createBlankTheme(ThemeManagerService::SKELETON_SLUG, 'Title');
    }

    public function test_set_and_get_admin_theme(): void
    {
        $this->service->setAdminTheme('admin-custom');
        $current = $this->service->getAdminTheme();
        $this->assertSame('admin-custom', $current);
    }

    public function test_set_and_get_admin_theme_settings(): void
    {
        $settings = ['logo' => '/logo.png', 'primary_color' => '#FF0000'];
        $this->service->setAdminThemeSettings($settings);
        $retrieved = $this->service->getAdminThemeSettings();
        $this->assertSame('/logo.png', $retrieved['logo'] ?? null);
        $this->assertSame('#FF0000', $retrieved['primary_color'] ?? null);
    }

    public function test_get_custom_css_for_store_returns_empty_for_null_store(): void
    {
        $this->assertSame('', $this->service->getCustomCssForStore(null));
    }

    public function test_get_custom_js_for_store_returns_empty_for_null_store(): void
    {
        $this->assertSame('', $this->service->getCustomJsForStore(null));
    }
}
