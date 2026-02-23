<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVideo;
use Tests\TestCase;

class ProductVideoModelTest extends TestCase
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

    public function test_product_videos_relationship_is_has_many(): void
    {
        $product = $this->createProduct();

        $relation = $product->videos();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $relation);
        $this->assertEquals(ProductVideo::class, $relation->getRelated()::class);
        $this->assertEquals('product_id', $relation->getForeignKeyName());
    }

    public function test_product_can_have_videos(): void
    {
        $product = $this->createProduct();

        $this->assertCount(0, $product->videos);

        ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'title' => 'Test Video',
            'position' => 0,
        ]);

        $product->load('videos');
        $this->assertCount(1, $product->videos);
        $this->assertEquals('Test Video', $product->videos->first()->title);
        $this->assertEquals('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $product->videos->first()->url);
    }

    public function test_videos_are_ordered_by_position(): void
    {
        $product = $this->createProduct();

        ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/third',
            'title' => 'Third',
            'position' => 2,
        ]);
        ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/first',
            'title' => 'First',
            'position' => 0,
        ]);
        ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/second',
            'title' => 'Second',
            'position' => 1,
        ]);

        $product->load('videos');
        $titles = $product->videos->pluck('title')->toArray();
        $this->assertEquals(['First', 'Second', 'Third'], $titles);
    }

    public function test_product_video_belongs_to_product(): void
    {
        $product = $this->createProduct();
        $video = ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://vimeo.com/123456',
            'title' => 'Vimeo Video',
            'position' => 0,
        ]);

        $this->assertInstanceOf(Product::class, $video->product);
        $this->assertEquals($product->id, $video->product->id);
    }

    public function test_preview_url_returns_null_when_preview_path_empty(): void
    {
        $product = $this->createProduct();
        $video = ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/abc',
            'title' => 'No Preview',
            'preview_path' => null,
            'position' => 0,
        ]);

        $this->assertNull($video->preview_url);
    }

    public function test_preview_url_returns_http_url_when_preview_path_is_full_url(): void
    {
        $product = $this->createProduct();
        $thumbUrl = 'https://i.ytimg.com/vi/abc/default.jpg';
        $video = ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/abc',
            'title' => 'With Preview',
            'preview_path' => $thumbUrl,
            'position' => 0,
        ]);

        $this->assertEquals($thumbUrl, $video->preview_url);
    }

    public function test_preview_url_prepends_storage_for_relative_path(): void
    {
        $product = $this->createProduct();
        $video = ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/abc',
            'title' => 'Local Preview',
            'preview_path' => 'media/videos/preview.jpg',
            'position' => 0,
        ]);

        $url = $video->preview_url;
        $this->assertStringContainsString('storage/media/videos/preview.jpg', $url);
    }

    public function test_product_video_fillable_attributes(): void
    {
        $product = $this->createProduct();
        $video = ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/xyz',
            'title' => 'Title',
            'description' => 'Description here',
            'preview_path' => null,
            'position' => 5,
        ]);

        $this->assertEquals($product->id, $video->product_id);
        $this->assertEquals('https://youtu.be/xyz', $video->url);
        $this->assertEquals('Title', $video->title);
        $this->assertEquals('Description here', $video->description);
        $this->assertEquals(5, $video->position);
    }

    public function test_videos_are_deleted_with_product(): void
    {
        $product = $this->createProduct();
        ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/x',
            'title' => 'Video',
            'position' => 0,
        ]);

        $this->assertCount(1, ProductVideo::where('product_id', $product->id)->get());

        $product->delete();

        $this->assertCount(0, ProductVideo::where('product_id', $product->id)->get());
    }
}
