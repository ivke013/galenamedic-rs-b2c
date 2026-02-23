<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\Supplier;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_get_name_returns_name(): void
    {
        $brand = Brand::create([
            'name' => 'Acme Corp',
            'slug' => 'acme-corp',
            'status' => 'active',
        ]);

        $this->assertSame('Acme Corp', $brand->getName());
    }

    public function test_get_slug_returns_slug(): void
    {
        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'my-brand-slug',
            'status' => 'active',
        ]);

        $this->assertSame('my-brand-slug', $brand->getSlug());
    }

    public function test_get_description_returns_description(): void
    {
        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'description' => 'Brand description',
            'status' => 'active',
        ]);

        $this->assertSame('Brand description', $brand->getDescription());
    }

    public function test_get_meta_title_returns_meta_title_when_set(): void
    {
        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'meta_title' => 'Custom Meta Title',
            'status' => 'active',
        ]);

        $this->assertSame('Custom Meta Title', $brand->getMetaTitle());
    }

    public function test_get_meta_title_falls_back_to_name_when_empty(): void
    {
        $brand = Brand::create([
            'name' => 'Fallback Name',
            'slug' => 'test',
            'status' => 'active',
        ]);

        $this->assertSame('Fallback Name', $brand->getMetaTitle());
    }

    public function test_get_meta_description_returns_meta_description_when_set(): void
    {
        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'meta_description' => 'Custom meta description',
            'status' => 'active',
        ]);

        $this->assertSame('Custom meta description', $brand->getMetaDescription());
    }

    public function test_get_meta_description_falls_back_to_description_when_empty(): void
    {
        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'description' => 'Brand description',
            'status' => 'active',
        ]);

        $this->assertSame('Brand description', $brand->getMetaDescription());
    }

    public function test_get_seo_data_returns_array_with_meta_title_and_meta_description(): void
    {
        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'meta_title' => 'SEO Title',
            'meta_description' => 'SEO Desc',
            'status' => 'active',
        ]);

        $data = $brand->getSeoData();

        $this->assertIsArray($data);
        $this->assertArrayHasKey('meta_title', $data);
        $this->assertArrayHasKey('meta_description', $data);
        $this->assertSame('SEO Title', $data['meta_title']);
        $this->assertSame('SEO Desc', $data['meta_description']);
    }

    public function test_products_relationship_returns_has_many(): void
    {
        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'status' => 'active',
        ]);

        $relation = $brand->products();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $relation);
        $this->assertSame(Product::class, $relation->getRelated()::class);
    }

    public function test_products_relationship_returns_brand_products(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('products')) {
            $this->markTestSkipped('products table not available');
        }

        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'status' => 'active',
        ]);

        $product = Product::create([
            'sku' => 'SKU-TEST-' . uniqid(),
            'name' => 'Product',
            'slug' => 'product-' . uniqid(),
            'type' => 'simple',
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
            'brand_id' => $brand->id,
        ]);

        $this->assertCount(1, $brand->fresh()->products);
        $this->assertSame($product->id, $brand->fresh()->products->first()->id);
    }

    public function test_supplier_relationship_returns_belongs_to(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('brands', 'supplier_id')) {
            $this->markTestSkipped('supplier_id column not in brands table');
        }

        $supplier = Supplier::create(['name' => 'Supplier A', 'code' => 'SUP01']);
        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'status' => 'active',
            'supplier_id' => $supplier->id,
        ]);

        $relation = $brand->supplier();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $relation);
        $this->assertSame(Supplier::class, $relation->getRelated()::class);
        $this->assertNotNull($brand->supplier);
        $this->assertSame('Supplier A', $brand->supplier->name);
    }

    public function test_supplier_relationship_returns_null_when_no_supplier(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('brands', 'supplier_id')) {
            $this->markTestSkipped('supplier_id column not in brands table');
        }

        $brand = Brand::create([
            'name' => 'Test',
            'slug' => 'test',
            'status' => 'active',
        ]);

        $this->assertNull($brand->supplier);
    }
}
