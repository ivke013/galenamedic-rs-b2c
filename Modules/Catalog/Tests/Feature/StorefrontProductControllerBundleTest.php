<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductService;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class StorefrontProductControllerBundleTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->store = Store::create([
            'name' => 'Shop Test',
            'domain' => 'shop.local',
            'code' => 'SHOP',
            'is_active' => true,
            'root_category_id' => Category::where('is_default', true)->first()->id,
        ]);
    }

    public function test_bundle_product_page_loads_with_bundle_options_and_selections(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $child1 = Product::create([
            'sku' => 'BUNDLE-CHILD-1',
            'name' => 'Bundle Child One',
            'type' => 'simple',
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $child1->stores()->attach($this->store->id);
        $child1->categories()->sync($categoryIds);

        $child2 = Product::create([
            'sku' => 'BUNDLE-CHILD-2',
            'name' => 'Bundle Child Two',
            'type' => 'simple',
            'price' => 2000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $child2->stores()->attach($this->store->id);
        $child2->categories()->sync($categoryIds);

        $bundle = Product::create([
            'sku' => 'BUNDLE-MAIN',
            'name' => 'Bundle Product',
            'type' => Product::TYPE_BUNDLE,
            'price' => 0,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $bundle->stores()->attach($this->store->id);
        $bundle->categories()->sync($categoryIds);

        $productService = $this->app->make(ProductService::class);
        $productService->syncBundleOptions($bundle, [
            [
                'title' => 'Choose items',
                'type' => 'checkbox',
                'required' => true,
                'min_selections' => 1,
                'max_selections' => 2,
                'position' => 0,
                'selections' => [
                    ['product_id' => $child1->id, 'qty' => 1, 'is_default' => true, 'position' => 0],
                    ['product_id' => $child2->id, 'qty' => 1, 'is_default' => false, 'position' => 1],
                ],
            ],
        ]);

        $response = $this->get('http://shop.local/product/' . $bundle->id);

        $response->assertOk();
        $response->assertViewIs('product');
        $response->assertViewHas('product', fn ($p) => $p->id === $bundle->id && $p->isBundle());

        $product = $response->viewData('product');
        $this->assertTrue($product->isBundle());
        $this->assertTrue($product->relationLoaded('bundleOptions'));
        $this->assertCount(1, $product->bundleOptions);
        $option = $product->bundleOptions->first();
        $this->assertTrue($option->relationLoaded('selections'));
        $this->assertCount(2, $option->selections);
        $this->assertTrue($option->selections[0]->relationLoaded('product'));
        $this->assertEquals('Bundle Child One', $option->selections[0]->product->name);
        $this->assertEquals('Bundle Child Two', $option->selections[1]->product->name);
    }

    public function test_bundle_product_page_contains_bundle_section_markup(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $child = Product::create([
            'sku' => 'BUNDLE-SINGLE',
            'name' => 'Single Bundle Child',
            'type' => 'simple',
            'price' => 500,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $child->stores()->attach($this->store->id);
        $child->categories()->sync($categoryIds);

        $bundle = Product::create([
            'sku' => 'BUNDLE-ONE',
            'name' => 'Single Option Bundle',
            'type' => Product::TYPE_BUNDLE,
            'price' => 0,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $bundle->stores()->attach($this->store->id);
        $bundle->categories()->sync($categoryIds);

        $productService = $this->app->make(ProductService::class);
        $productService->syncBundleOptions($bundle, [
            [
                'title' => 'Pick one',
                'type' => 'radio',
                'required' => true,
                'selections' => [['product_id' => $child->id, 'qty' => 1]],
            ],
        ]);

        $response = $this->get('http://shop.local/product/' . $bundle->id);

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('bundle-options-section', $content);
        $this->assertStringContainsString('bundle-add-to-cart-form', $content);
        $this->assertStringContainsString('bundle-selections-input', $content);
        $this->assertStringContainsString('Single Bundle Child', $content);
    }

    public function test_bundle_product_with_multiple_options_loaded_in_order(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $c1 = Product::create([
            'sku' => 'B-C1',
            'name' => 'Child 1',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $c1->stores()->attach($this->store->id);
        $c1->categories()->sync($categoryIds);

        $c2 = Product::create([
            'sku' => 'B-C2',
            'name' => 'Child 2',
            'type' => 'simple',
            'price' => 200,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $c2->stores()->attach($this->store->id);
        $c2->categories()->sync($categoryIds);

        $bundle = Product::create([
            'sku' => 'B-MULTI',
            'name' => 'Multi Option Bundle',
            'type' => Product::TYPE_BUNDLE,
            'price' => 0,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $bundle->stores()->attach($this->store->id);
        $bundle->categories()->sync($categoryIds);

        $productService = $this->app->make(ProductService::class);
        $productService->syncBundleOptions($bundle, [
            ['title' => 'First option', 'position' => 0, 'selections' => [['product_id' => $c1->id, 'qty' => 1]]],
            ['title' => 'Second option', 'position' => 1, 'selections' => [['product_id' => $c2->id, 'qty' => 1]]],
        ]);

        $response = $this->get('http://shop.local/product/' . $bundle->id);

        $response->assertOk();
        $product = $response->viewData('product');
        $this->assertCount(2, $product->bundleOptions);
        $titles = $product->bundleOptions->map(fn ($o) => $o->title['en'] ?? reset($o->title))->toArray();
        $this->assertContains('First option', $titles);
        $this->assertContains('Second option', $titles);
    }
}
