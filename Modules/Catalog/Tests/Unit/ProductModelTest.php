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

    public function test_grouped_products_relationship(): void
    {
        $parent = $this->createProduct(['type' => 'grouped']);
        $child1 = $this->createProduct(['sku' => 'GCHILD-1', 'name' => 'Group Child 1']);
        $child2 = $this->createProduct(['sku' => 'GCHILD-2', 'name' => 'Group Child 2']);

        $relation = $parent->groupedProducts();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsToMany::class, $relation);
        $this->assertEquals('product_grouped', $relation->getTable());
        $this->assertEquals('parent_id', $relation->getForeignPivotKeyName());
        $this->assertEquals('product_id', $relation->getRelatedPivotKeyName());

        $parent->groupedProducts()->attach($child1->id, ['position' => 0, 'qty' => 1]);
        $parent->groupedProducts()->attach($child2->id, ['position' => 1, 'qty' => 2]);

        $parent->load('groupedProducts');
        $this->assertCount(2, $parent->groupedProducts);
        $this->assertEquals('Group Child 1', $parent->groupedProducts[0]->name);
        $this->assertEquals(1, $parent->groupedProducts[0]->pivot->qty);
        $this->assertEquals('Group Child 2', $parent->groupedProducts[1]->name);
        $this->assertEquals(2, $parent->groupedProducts[1]->pivot->qty);
    }

    public function test_is_grouped_returns_true_for_grouped_type(): void
    {
        $product = $this->createProduct(['type' => 'grouped']);
        $this->assertTrue($product->isGrouped());
    }

    public function test_is_grouped_returns_false_for_simple_type(): void
    {
        $product = $this->createProduct(['type' => 'simple']);
        $this->assertFalse($product->isGrouped());
    }

    public function test_is_virtual_returns_true_for_virtual_type(): void
    {
        $product = $this->createProduct(['type' => Product::TYPE_VIRTUAL]);
        $this->assertTrue($product->isVirtual());
    }

    public function test_is_virtual_returns_false_for_simple_type(): void
    {
        $product = $this->createProduct(['type' => 'simple']);
        $this->assertFalse($product->isVirtual());
    }

    public function test_is_virtual_returns_false_for_configurable_type(): void
    {
        $product = $this->createProduct(['type' => Product::TYPE_CONFIGURABLE]);
        $this->assertFalse($product->isVirtual());
    }

    public function test_get_available_types_includes_virtual(): void
    {
        $types = Product::getAvailableTypes();
        $this->assertArrayHasKey(Product::TYPE_VIRTUAL, $types);
        $this->assertSame('Virtual Product', $types[Product::TYPE_VIRTUAL]);
    }

    public function test_type_virtual_constant(): void
    {
        $this->assertSame('virtual', Product::TYPE_VIRTUAL);
    }
}
