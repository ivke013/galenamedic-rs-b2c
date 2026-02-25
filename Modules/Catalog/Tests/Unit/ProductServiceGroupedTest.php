<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductService;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class ProductServiceGroupedTest extends TestCase
{
    use RefreshDatabase;

    private ProductService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(ProductService::class);
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'sku' => 'SKU-' . uniqid(),
            'name' => 'Test Product',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ], $overrides));
    }

    public function test_sync_grouped_products_syncs_with_id_and_qty(): void
    {
        $parent = $this->createProduct(['type' => Product::TYPE_GROUPED]);
        $child1 = $this->createProduct(['sku' => 'CHILD-1', 'name' => 'Child One']);
        $child2 = $this->createProduct(['sku' => 'CHILD-2', 'name' => 'Child Two']);

        $this->service->syncGroupedProducts($parent, [
            ['id' => $child1->id, 'qty' => 2],
            ['id' => $child2->id, 'qty' => 1],
        ]);

        $parent->load('groupedProducts');
        $this->assertCount(2, $parent->groupedProducts);
        $this->assertEquals($child1->id, $parent->groupedProducts[0]->id);
        $this->assertEquals(2, $parent->groupedProducts[0]->pivot->qty);
        $this->assertEquals(0, $parent->groupedProducts[0]->pivot->position);
        $this->assertEquals($child2->id, $parent->groupedProducts[1]->id);
        $this->assertEquals(1, $parent->groupedProducts[1]->pivot->qty);
        $this->assertEquals(1, $parent->groupedProducts[1]->pivot->position);
    }

    public function test_sync_grouped_products_ignores_self(): void
    {
        $parent = $this->createProduct(['type' => Product::TYPE_GROUPED]);
        $child = $this->createProduct(['sku' => 'CHILD-A']);

        $this->service->syncGroupedProducts($parent, [
            ['id' => $child->id, 'qty' => 1],
            ['id' => $parent->id, 'qty' => 5],
        ]);

        $parent->load('groupedProducts');
        $this->assertCount(1, $parent->groupedProducts);
        $this->assertEquals($child->id, $parent->groupedProducts->first()->id);
    }

    public function test_sync_grouped_products_accepts_scalar_ids_with_default_qty(): void
    {
        $parent = $this->createProduct(['type' => Product::TYPE_GROUPED]);
        $child = $this->createProduct(['sku' => 'CHILD-B']);

        $this->service->syncGroupedProducts($parent, [$child->id]);

        $parent->load('groupedProducts');
        $this->assertCount(1, $parent->groupedProducts);
        $this->assertEquals(1, $parent->groupedProducts->first()->pivot->qty);
    }

    public function test_sync_grouped_products_clears_when_empty_array(): void
    {
        $parent = $this->createProduct(['type' => Product::TYPE_GROUPED]);
        $child = $this->createProduct(['sku' => 'CHILD-C']);
        $parent->groupedProducts()->attach($child->id, ['position' => 0, 'qty' => 1]);

        $this->service->syncGroupedProducts($parent, []);

        $parent->load('groupedProducts');
        $this->assertCount(0, $parent->groupedProducts);
    }

    public function test_sync_grouped_products_uses_product_id_key(): void
    {
        $parent = $this->createProduct(['type' => Product::TYPE_GROUPED]);
        $child = $this->createProduct(['sku' => 'CHILD-D']);

        $this->service->syncGroupedProducts($parent, [
            ['product_id' => $child->id, 'qty' => 3],
        ]);

        $parent->load('groupedProducts');
        $this->assertCount(1, $parent->groupedProducts);
        $this->assertEquals(3, $parent->groupedProducts->first()->pivot->qty);
    }
}
