<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\ProductImageService;
use Modules\Catalog\App\Services\ProductService;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Store\App\Models\Store;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class ProductDeleteTest extends TestCase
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

    protected function skipIfNoUrlRewrite(): void
    {
        if (! Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }
    }

    private function createProduct(array $overrides = []): Product
    {
        $product = Product::create(array_merge([
            'sku' => 'SKU-DEL-'.uniqid(),
            'name' => 'Delete Test Product',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ], $overrides));
        $storeIds = Store::where('is_active', true)->pluck('id')->all();
        if ($storeIds !== []) {
            $product->stores()->sync($storeIds);
        }

        return $product;
    }

    public function test_delete_removes_url_rewrites_and_redirects_to_product(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProduct();
        $store = Store::where('is_active', true)->first();
        $this->assertNotNull($store);

        $this->service->syncProductSlugToUrlRewrite($product, 'delete-me-product');
        $oldPath = 'product/old-delete-me';
        $newPath = 'product/delete-me-product';
        $this->app->make(UrlRewriteService::class)->createRedirect($oldPath, $newPath, $store->id);

        $productId = $product->id;
        $this->assertTrue($this->service->delete($product));

        $this->assertSame(0, UrlRewrite::where('entity_type', UrlRewrite::ENTITY_PRODUCT)->where('entity_id', $productId)->count());
        $this->assertSame(0, UrlRewrite::where('request_path', $oldPath)->count());
        $this->assertSame(0, UrlRewrite::where('target_path', $newPath)->whereIn('redirect_type', UrlRewrite::REDIRECT_TYPES_WITH_TARGET)->count());
        $this->assertNull(Product::find($productId));
    }

    public function test_delete_removes_media_files(): void
    {
        if (! Schema::hasTable('media')) {
            $this->markTestSkipped('media table not migrated');
        }

        Storage::fake('public');
        $product = $this->createProduct();
        $imageService = $this->app->make(ProductImageService::class);

        $path = Storage::disk('public')->path('product-delete-test.jpg');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, 'fake-image');

        $product->addMedia($path)->toMediaCollection(ProductImageService::COLLECTION);
        $mediaId = $product->getMedia(ProductImageService::COLLECTION)->first()?->id;
        $this->assertNotNull($mediaId);

        $productId = $product->id;
        $this->service->delete($product);

        $this->assertSame(0, Media::where('model_type', Product::class)->where('model_id', $productId)->count());
    }

    public function test_delete_configurable_parent_deletes_children(): void
    {
        $this->skipIfNoUrlRewrite();
        $parent = $this->createProduct(['type' => Product::TYPE_CONFIGURABLE, 'sku' => 'SKU-PARENT-'.uniqid()]);
        $child = $this->createProduct(['sku' => 'SKU-CHILD-'.uniqid(), 'parent_id' => $parent->id]);
        $parent->configurableChildren()->attach($child->id, ['position' => 0]);

        $parentId = $parent->id;
        $childId = $child->id;

        $this->service->delete($parent);

        $this->assertNull(Product::find($parentId));
        $this->assertNull(Product::find($childId));
    }
}
