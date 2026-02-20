<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
    }

    private function createProduct(array $overrides = []): Product
    {
        $defaults = [
            'sku' => 'SKU-' . uniqid(),
            'name' => 'Test Product',
            'slug' => 'test-product-' . uniqid(),
            'type' => 'simple',
            'price' => 10000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ];

        return Product::create(array_merge($defaults, $overrides));
    }

    public function test_stores_relationship_is_belongsto_many(): void
    {
        $product = $this->createProduct();

        $relation = $product->stores();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsToMany::class, $relation);
        $this->assertEquals('product_store', $relation->getTable());
        $this->assertEquals(Store::class, $relation->getRelated()::class);
    }

    public function test_product_can_attach_and_detach_stores(): void
    {
        $storeA = Store::create([
            'name' => 'Store A',
            'domain' => 'storea.test',
            'code' => 'STORE_A',
            'currency' => 'RSD',
            'is_active' => true,
            'is_default' => false,
        ]);
        $storeB = Store::create([
            'name' => 'Store B',
            'domain' => 'storeb.test',
            'code' => 'STORE_B',
            'currency' => 'RSD',
            'is_active' => true,
            'is_default' => false,
        ]);

        $product = $this->createProduct();

        $this->assertCount(0, $product->stores);

        $product->stores()->attach($storeA->id);
        $product->load('stores');
        $this->assertCount(1, $product->stores);
        $this->assertEquals('Store A', $product->stores->first()->name);

        $product->stores()->attach($storeB->id);
        $product->load('stores');
        $this->assertCount(2, $product->stores);

        $product->stores()->detach($storeA->id);
        $product->load('stores');
        $this->assertCount(1, $product->stores);
        $this->assertEquals('Store B', $product->stores->first()->name);
    }

    public function test_product_stores_sync(): void
    {
        $storeA = Store::create([
            'name' => 'Store A',
            'domain' => 'a.test',
            'code' => 'A',
            'currency' => 'RSD',
            'is_active' => true,
            'is_default' => false,
        ]);
        $storeB = Store::create([
            'name' => 'Store B',
            'domain' => 'b.test',
            'code' => 'B',
            'currency' => 'RSD',
            'is_active' => true,
            'is_default' => false,
        ]);

        $product = $this->createProduct();
        $product->stores()->sync([$storeA->id, $storeB->id]);

        $product->load('stores');
        $this->assertCount(2, $product->stores);

        $product->stores()->sync([$storeB->id]);
        $product->load('stores');
        $this->assertCount(1, $product->stores);
        $this->assertEquals($storeB->id, $product->stores->first()->id);
    }
}
