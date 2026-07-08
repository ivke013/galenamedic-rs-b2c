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

    public function test_edit_form_includes_save_and_new_per_product_type(): void
    {
        $product = Product::create([
            'sku' => 'TEST-SAVE-NEW',
            'name' => 'Test Save New',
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
        $content = $response->getContent();
        $this->assertStringContainsString('save-and-stay-btn', $content);
        $this->assertStringContainsString("ProductForm.saveAndNew('configurable')", $content);
        $this->assertStringContainsString("ProductForm.saveAndNew('bundle')", $content);
        $this->assertStringContainsString('id="new_product_type"', $content);
    }

    public function test_edit_virtual_uses_unified_form_view(): void
    {
        $product = Product::create([
            'sku' => 'TEST-VIRTUAL',
            'name' => 'Test Virtual',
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
        $this->assertStringContainsString('attributes-section', $content);
        $this->assertStringContainsString('configurable-attributes-panel', $content);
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

    public function test_edit_grouped_shows_grouped_section(): void
    {
        $product = Product::create([
            'sku' => 'TEST-GROUPED',
            'name' => 'Test Grouped',
            'type' => 'grouped',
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
        $response->assertViewHas('type', 'grouped');
        $content = $response->getContent();
        $this->assertStringContainsString('groupedSection', $content);
        $this->assertStringContainsString('grouped_product_ids', $content);
        $this->assertStringContainsString('add-grouped-products-btn', $content);
    }

    public function test_update_grouped_product_syncs_grouped_children(): void
    {
        $storeIds = \Modules\Store\App\Models\Store::where('is_active', true)->pluck('id')->toArray();
        $categoryIds = \Modules\Catalog\App\Models\Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds) || empty($storeIds)) {
            $this->markTestSkipped('Store or category required');
        }

        $child1 = Product::create([
            'sku' => 'GROUP-CHILD-1',
            'name' => 'Group Child 1',
            'type' => 'simple',
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $child1->stores()->sync($storeIds);
        $child1->categories()->sync($categoryIds);

        $child2 = Product::create([
            'sku' => 'GROUP-CHILD-2',
            'name' => 'Group Child 2',
            'type' => 'simple',
            'price' => 2000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $child2->stores()->sync($storeIds);
        $child2->categories()->sync($categoryIds);

        $grouped = Product::create([
            'sku' => 'GROUPED-MAIN',
            'name' => 'Grouped Main',
            'type' => 'grouped',
            'price' => 0,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $grouped->stores()->sync($storeIds);
        $grouped->categories()->sync($categoryIds);

        $response = $this->actingAs($this->admin)
            ->put(route('catalog.products.update', $grouped), [
                '_token' => csrf_token(),
                '_method' => 'PUT',
                'name' => 'Grouped Main',
                'sku' => 'GROUPED-MAIN',
                'type' => 'grouped',
                'enabled' => 1,
                'category_ids' => json_encode($categoryIds),
                'store_ids' => $storeIds,
                'grouped_product_ids' => json_encode([
                    ['id' => $child1->id, 'qty' => 2],
                    ['id' => $child2->id, 'qty' => 1],
                ]),
            ]);

        $response->assertRedirect();
        $grouped->load('groupedProducts');
        $this->assertCount(2, $grouped->groupedProducts);
        $ordered = $grouped->groupedProducts->sortBy('pivot.position')->values();
        $this->assertEquals($child1->id, $ordered[0]->id);
        $this->assertEquals(2, $ordered[0]->pivot->qty);
        $this->assertEquals($child2->id, $ordered[1]->id);
        $this->assertEquals(1, $ordered[1]->pivot->qty);
    }
}
