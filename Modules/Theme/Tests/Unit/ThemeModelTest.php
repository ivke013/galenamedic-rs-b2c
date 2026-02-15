<?php

namespace Modules\Theme\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Theme\App\Models\Theme;
use Tests\TestCase;

class ThemeModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_fillable_attributes(): void
    {
        $theme = new Theme;
        $expected = ['name', 'title', 'version', 'author', 'description', 'path', 'thumbnail', 'type'];
        $this->assertEquals($expected, $theme->getFillable());
    }

    public function test_is_storefront_returns_true_for_storefront_type(): void
    {
        $theme = Theme::create([
            'name' => 'storefront-test',
            'title' => 'Test',
            'path' => 'storefront/storefront-test',
            'type' => 'storefront',
        ]);
        $this->assertTrue($theme->isStorefront());
        $this->assertFalse($theme->isAdmin());
    }

    public function test_is_admin_returns_true_for_admin_type(): void
    {
        $theme = Theme::create([
            'name' => 'admin-test',
            'title' => 'Admin Test',
            'path' => 'admin/admin-test',
            'type' => 'admin',
        ]);
        $this->assertTrue($theme->isAdmin());
        $this->assertFalse($theme->isStorefront());
    }

    public function test_is_default_storefront_for_default_slug(): void
    {
        $theme = Theme::firstOrCreate(
            ['name' => Theme::DEFAULT_STOREFRONT_SLUG],
            ['title' => 'Default', 'path' => 'storefront/storefront-clasic', 'type' => 'storefront']
        );
        $this->assertTrue($theme->isDefaultStorefront());
    }

    public function test_is_default_storefront_returns_false_for_non_default(): void
    {
        $theme = Theme::create([
            'name' => 'storefront-other',
            'title' => 'Other',
            'path' => 'storefront/storefront-other',
            'type' => 'storefront',
        ]);
        $this->assertFalse($theme->isDefaultStorefront());
    }

    public function test_is_default_admin_for_default_slug(): void
    {
        $theme = Theme::firstOrCreate(
            ['name' => Theme::DEFAULT_ADMIN_SLUG],
            ['title' => 'Admin Default', 'path' => 'admin/admin-default', 'type' => 'admin']
        );
        $this->assertTrue($theme->isDefaultAdmin());
    }

    public function test_get_default_storefront_slug_returns_constant(): void
    {
        $this->assertSame(Theme::DEFAULT_STOREFRONT_SLUG, Theme::getDefaultStorefrontSlug());
    }

    public function test_get_full_path_attribute_returns_base_path_plus_path(): void
    {
        $theme = Theme::create([
            'name' => 'test-theme',
            'title' => 'Test',
            'path' => 'storefront/test-theme',
            'type' => 'storefront',
        ]);
        $expected = base_path('themes') . '/' . 'storefront/test-theme';
        $this->assertSame($expected, $theme->full_path);
    }
}
