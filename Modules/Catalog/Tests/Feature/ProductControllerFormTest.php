<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class ProductControllerFormTest extends TestCase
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

    public function test_create_simple_uses_unified_form_view(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.create', ['type' => 'simple']));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('type', 'simple');
        $response->assertViewHas('isEdit', false);
        $response->assertViewHas('product');
    }

    public function test_create_virtual_uses_unified_form_view(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.create', ['type' => 'virtual']));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('type', 'virtual');
    }

    public function test_create_grouped_uses_unified_form_view(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.create', ['type' => 'grouped']));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('type', 'grouped');
    }

    public function test_create_bundle_uses_unified_form_view(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.create', ['type' => 'bundle']));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('type', 'bundle');
    }

    public function test_create_downloadable_uses_unified_form_view(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.create', ['type' => 'downloadable']));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('type', 'downloadable');
    }

    public function test_create_configurable_uses_unified_form_view(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.create', ['type' => 'configurable']));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('type', 'configurable');
        $content = $response->getContent();
        $this->assertStringContainsString('productAccordion', $content);
        $this->assertStringContainsString('contentSection', $content);
    }

    public function test_edit_simple_uses_unified_form_view(): void
    {
        $product = Product::create([
            'sku' => 'TEST-SIMPLE',
            'name' => 'Test Simple',
            'slug' => 'test-simple',
            'type' => 'simple',
            'price' => 10000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.edit', $product));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('product');
        $response->assertViewHas('type', 'simple');
        $response->assertViewHas('isEdit', true);
    }

    public function test_edit_virtual_uses_unified_form_view(): void
    {
        $product = Product::create([
            'sku' => 'TEST-VIRTUAL',
            'name' => 'Test Virtual',
            'slug' => 'test-virtual',
            'type' => 'virtual',
            'price' => 5000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.edit', $product));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('type', 'virtual');
    }

    public function test_edit_configurable_uses_unified_form_view(): void
    {
        $product = Product::create([
            'sku' => 'TEST-CONFIG',
            'name' => 'Test Configurable',
            'slug' => 'test-configurable',
            'type' => 'configurable',
            'price' => 0,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.edit', $product));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $response->assertViewHas('type', 'configurable');
        $content = $response->getContent();
        $this->assertStringContainsString('attributesSection', $content);
        $this->assertStringContainsString('configurable-attributes', $content);
    }

    public function test_unified_form_contains_expected_sections(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.create', ['type' => 'simple']));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('product-form', $content);
        $this->assertStringContainsString('contentSection', $content);
        $this->assertStringContainsString('imagesSection', $content);
        $this->assertStringContainsString('seoSection', $content);
        $this->assertStringContainsString('relatedSection', $content);
        $this->assertStringContainsString('websitesSection', $content);
        $this->assertStringContainsString('name="name"', $content);
        $this->assertStringContainsString('name="sku"', $content);
    }

    public function test_create_requires_authentication(): void
    {
        $response = $this->get(route('catalog.products.create', ['type' => 'simple']));
        $response->assertRedirect();
    }

    public function test_edit_requires_authentication(): void
    {
        $product = Product::create([
            'sku' => 'AUTH-TEST',
            'name' => 'Auth Test',
            'slug' => 'auth-test',
            'type' => 'simple',
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $response = $this->get(route('catalog.products.edit', $product));
        $response->assertRedirect();
    }
}
