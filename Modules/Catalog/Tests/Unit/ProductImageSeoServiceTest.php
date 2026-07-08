<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductImageSeoService;
use Tests\TestCase;

class ProductImageSeoServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductImageSeoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(ProductImageSeoService::class);
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'sku' => 'SKU-'.uniqid(),
            'name' => 'Test Product SEO',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ], $overrides));
    }

    public function test_audit_flags_missing_gallery_alt(): void
    {
        $product = $this->createProduct();
        $product->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('images');

        $audit = $this->service->audit($product);

        $this->assertSame(1, $audit['total']);
        $this->assertSame(0, $audit['ok_count']);
        $this->assertNotEmpty($audit['issues']);
        $this->assertSame('missing_alt', $audit['issues'][0]['code']);
    }

    public function test_apply_updates_gallery_alt_and_content_image(): void
    {
        $product = $this->createProduct([
            'description' => '<p>Text</p><img src="/storage/media/test.png" alt="">',
        ]);
        $media = $product->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('images');

        $audit = $this->service->apply($product, [
            'gallery' => [
                ['media_id' => $media->id, 'alt' => 'Descriptive alt for product', 'title' => 'Product title'],
            ],
            'content' => [
                ['field' => 'description', 'src' => '/storage/media/test.png', 'alt' => 'Inline image alt', 'title' => 'Inline title'],
            ],
        ]);

        $media->refresh();
        $product->refresh();

        $this->assertSame('Descriptive alt for product', $media->getCustomProperty('alt'));
        $this->assertStringContainsString('alt="Inline image alt"', (string) $product->description);
        $this->assertGreaterThanOrEqual(50, $audit['score']);
    }
}
