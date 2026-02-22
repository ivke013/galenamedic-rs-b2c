<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\Catalog\App\Http\Resources\CategoryProductResource;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CategoryProductResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_to_array_returns_expected_structure(): void
    {
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'SKU-001',
            'type' => 'simple',
            'price' => 9999,
            'enabled' => true,
        ]);

        $resource = new CategoryProductResource($product, null);
        $array = $resource->toArray(Request::create('/test'));

        $this->assertSame($product->id, $array['id']);
        $this->assertSame('Test Product', $array['name']);
        $this->assertSame('SKU-001', $array['sku']);
        $this->assertSame('simple', $array['type']);
        $this->assertSame('99,99', $array['price']);
        $this->assertSame(0, $array['position']);
        $this->assertArrayHasKey('edit_url', $array);
        $this->assertArrayHasKey('storefront_url', $array);
    }

    public function test_to_array_includes_pivot_position_when_in_category(): void
    {
        $category = Category::where('is_default', true)->first();
        $store = Store::first();
        $product = Product::create([
            'name' => 'Pivot Product',
            'sku' => 'PIVOT',
            'type' => 'simple',
            'price' => 500,
            'enabled' => true,
        ]);
        $category->products()->attach($product->id, ['position' => 5]);

        $productWithPivot = $category->products()->where('products.id', $product->id)->first();
        $resource = new CategoryProductResource($productWithPivot, $store->id);
        $array = $resource->toArray(Request::create('/test'));

        $this->assertSame(5, $array['position']);
    }

    public function test_to_array_formats_null_price_as_dash(): void
    {
        $product = Product::create([
            'name' => 'No Price',
            'sku' => 'NOPRICE',
            'type' => 'simple',
            'price' => null,
            'enabled' => true,
        ]);

        $resource = new CategoryProductResource($product, null);
        $array = $resource->toArray(Request::create('/test'));

        $this->assertSame('—', $array['price']);
    }
}
