<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\Supplier;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Modules\Media\App\Services\MediaService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    private const MINIMAL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    private function createFakeImage(string $name = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::MINIMAL_PNG));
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

    public function test_add_brand_logo_from_file_creates_media_record(): void
    {
        Storage::fake('public');

        $brand = Brand::create([
            'name' => 'Logo Brand',
            'slug' => 'logo-brand',
            'status' => 'active',
        ]);

        $file = $this->createFakeImage('brand-logo.png');
        $mediaService = $this->app->make(MediaService::class);
        $media = $mediaService->addBrandLogoFromFile($brand, $file);

        $this->assertInstanceOf(Media::class, $media);
        $this->assertSame(Brand::class, $media->model_type);
        $this->assertSame((string) $brand->id, (string) $media->model_id);
        $this->assertSame('logo', $media->collection_name);
        $this->assertNotEmpty($media->file_name);
        $this->assertStringContainsString('.png', $media->file_name);

        $brand->refresh();
        $this->assertCount(1, $brand->getMedia('logo'));
        $this->assertSame($media->id, $brand->getFirstMedia('logo')->id);
    }

    public function test_add_brand_logo_from_file_stores_file_under_brendovi_path(): void
    {
        Storage::fake('public');

        $brand = Brand::create([
            'name' => 'Path Brand',
            'slug' => 'path-brand',
            'status' => 'active',
        ]);

        $file = $this->createFakeImage('image.png');
        $mediaService = $this->app->make(MediaService::class);
        $media = $mediaService->addBrandLogoFromFile($brand, $file);

        $relativePath = 'brendovi/' . $media->id . '/' . $media->file_name;
        $this->assertTrue(
            Storage::disk('public')->exists($relativePath),
            "Expected file to exist at: {$relativePath}"
        );
    }

    public function test_brand_get_first_media_url_returns_url_when_logo_exists(): void
    {
        Storage::fake('public');

        $brand = Brand::create([
            'name' => 'Url Brand',
            'slug' => 'url-brand',
            'status' => 'active',
        ]);

        $file = $this->createFakeImage('logo.jpg');
        $this->app->make(MediaService::class)->addBrandLogoFromFile($brand, $file);

        $url = $brand->fresh()->getFirstMediaUrl('logo');
        $this->assertNotEmpty($url);
        $this->assertStringContainsString('brendovi', $url);
    }

    public function test_clear_media_collection_removes_logo(): void
    {
        Storage::fake('public');

        $brand = Brand::create([
            'name' => 'Clear Brand',
            'slug' => 'clear-brand',
            'status' => 'active',
        ]);

        $file = $this->createFakeImage('to-remove.png');
        $this->app->make(MediaService::class)->addBrandLogoFromFile($brand, $file);
        $this->assertCount(1, $brand->fresh()->getMedia('logo'));

        $brand->clearMediaCollection('logo');
        $this->assertCount(0, $brand->fresh()->getMedia('logo'));
        $this->assertEmpty($brand->fresh()->getFirstMediaUrl('logo'));
    }
}
