<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductImageService;
use Tests\TestCase;

class ProductImageServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductImageService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(ProductImageService::class);
    }

    private function createProduct(): Product
    {
        return Product::create([
            'sku' => 'SKU-'.uniqid(),
            'name' => 'Test Product',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
    }

    public function test_sync_images_deletes_orphans(): void
    {
        $product = $this->createProduct();

        $a = $product->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('images');
        $b = $product->addMedia(UploadedFile::fake()->image('b.jpg'))->toMediaCollection('images');

        $deleted = $this->service->syncImages($product, [$a->id]);

        $this->assertSame(1, $deleted);
        $product->refresh();
        $this->assertCount(1, $product->getMedia('images'));
        $this->assertSame($a->id, $product->getMedia('images')->first()->id);
    }

    public function test_has_duplicate_content_detects_existing_binary(): void
    {
        $product = $this->createProduct();
        $media = $product->addMedia(UploadedFile::fake()->image('same.jpg'))->toMediaCollection('images');
        $hash = $this->service->contentHash($media->getPath());

        $this->assertNotNull($hash);
        $this->assertTrue($this->service->hasDuplicateContent($product->fresh(), $hash));
    }

    public function test_set_primary_marks_one_image(): void
    {
        $product = $this->createProduct();
        $a = $product->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('images');
        $b = $product->addMedia(UploadedFile::fake()->image('b.jpg'))->toMediaCollection('images');

        $this->service->setPrimary($product, $b->id);

        $this->assertFalse($a->fresh()->getCustomProperty('is_primary'));
        $this->assertTrue($b->fresh()->getCustomProperty('is_primary'));
    }
}
