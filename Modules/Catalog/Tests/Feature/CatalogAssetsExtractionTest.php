<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

/**
 * Tests for Catalog module CSS/JS extraction.
 * Verifies that products and categories use external asset files instead of inline styles/scripts.
 */
class CatalogAssetsExtractionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Theme::set('admin-default');
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_products_index_includes_external_css_link(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('modules/catalog/css/products-index.css', $content);
        $this->assertStringContainsString('rel="stylesheet"', $content);
    }

    public function test_products_index_includes_external_js_script(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('modules/catalog/js/products-index.js', $content);
        $this->assertStringContainsString('products-index.js', $content);
    }

    public function test_products_index_includes_config_object_for_js(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('__PRODUCTS_INDEX_CONFIG__', $content);
        $this->assertStringContainsString(route('catalog.products.index'), $content);
    }

    public function test_products_index_extracted_styles_not_inline(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $content = $response->getContent();
        // Products-index specific styles were extracted to CSS file - old inline block marker should be gone
        $this->assertStringNotContainsString('/* Magento-style Products Admin - Smaller fonts */', $content);
    }

    public function test_products_index_has_minimal_inline_script_only_for_config(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $content = $response->getContent();
        // Config script is acceptable (small, Blade-dependent)
        $this->assertStringContainsString('<script>', $content);
        // Should NOT contain the old inline functions (toggleFilters, massAction, etc. - now in external JS)
        $this->assertStringNotContainsString('function toggleFilters()', $content);
        $this->assertStringNotContainsString('function massAction(action)', $content);
    }

    public function test_categories_index_includes_external_css_link(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('modules/catalog/css/categories-index.css', $content);
    }

    public function test_categories_index_includes_external_js_script(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('modules/catalog/js/categories-index.js', $content);
    }

    public function test_categories_index_includes_config_for_js(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('id="categories-index-config"', $content);
    }

    public function test_categories_index_extracted_styles_not_inline(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringNotContainsString('#category-content-wrapper { position: relative; min-height: 200px; }', $content);
    }

    public function test_categories_index_extracted_js_not_inline(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringNotContainsString('function initDescriptionEditors()', $content);
        $this->assertStringNotContainsString('function slugify(s)', $content);
    }
}
