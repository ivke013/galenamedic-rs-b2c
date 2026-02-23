<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Igaster\LaravelTheme\Facades\Theme;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVideo;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class ProductControllerVideoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Theme::set('admin-default');
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_video_oembed_requires_authentication(): void
    {
        $response = $this->getJson(route('catalog.products.video-oembed', ['url' => 'https://www.youtube.com/watch?v=abc']));
        $response->assertStatus(401);
    }

    public function test_video_oembed_returns_400_when_url_missing(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('catalog.products.video-oembed'));

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'message' => 'URL is required',
        ]);
    }

    public function test_video_oembed_returns_400_when_url_empty(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('catalog.products.video-oembed', ['url' => '   ']));

        $response->assertStatus(400);
        $response->assertJson(['success' => false]);
    }

    public function test_video_oembed_returns_400_for_unsupported_url(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('catalog.products.video-oembed', ['url' => 'https://example.com/video/123']));

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'message' => 'Unsupported video URL (YouTube or Vimeo only)',
        ]);
    }

    public function test_video_oembed_returns_success_for_youtube_url(): void
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([
                'title' => 'YouTube Video Title',
                'author_name' => 'Channel Name',
                'thumbnail_url' => 'https://i.ytimg.com/vi/abc/hqdefault.jpg',
                'html' => '<iframe src="https://www.youtube.com/embed/abc"></iframe>',
            ], 200),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('catalog.products.video-oembed', ['url' => 'https://www.youtube.com/watch?v=abc']));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'title' => 'YouTube Video Title',
            'author_name' => 'Channel Name',
            'thumbnail_url' => 'https://i.ytimg.com/vi/abc/hqdefault.jpg',
        ]);
        $this->assertArrayHasKey('html', $response->json());
        $this->assertArrayHasKey('embed_url', $response->json());
    }

    public function test_video_oembed_returns_success_for_youtube_short_url(): void
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([
                'title' => 'Short URL Video',
                'author_name' => 'Author',
                'thumbnail_url' => null,
                'html' => '<iframe src="https://www.youtube.com/embed/xyz"></iframe>',
            ], 200),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('catalog.products.video-oembed', ['url' => 'https://youtu.be/xyz']));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'title' => 'Short URL Video',
        ]);
    }

    public function test_video_oembed_returns_success_for_vimeo_url(): void
    {
        Http::fake([
            'https://vimeo.com/api/oembed.json*' => Http::response([
                'title' => 'Vimeo Video',
                'author_name' => 'Vimeo User',
                'thumbnail_url' => 'https://i.vimeocdn.com/video/thumb.jpg',
                'html' => '<iframe src="https://player.vimeo.com/video/123456"></iframe>',
            ], 200),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('catalog.products.video-oembed', ['url' => 'https://vimeo.com/123456']));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'title' => 'Vimeo Video',
        ]);
    }

    public function test_store_product_with_videos_creates_videos(): void
    {
        $store = \Modules\Store\App\Models\Store::first();
        $category = \Modules\Catalog\App\Models\Category::first();

        $response = $this->actingAs($this->admin)
            ->postJson(route('catalog.products.store'), [
                '_token' => csrf_token(),
                'type' => 'simple',
                'name' => 'Product With Videos',
                'sku' => 'VID-PROD-1',
                'price' => 1000,
                'vat_rate' => 20,
                'enabled' => 1,
                'stock_status' => 'in_stock',
                'visibility' => 'catalog_search',
                'store_ids' => [$store->id],
                'category_ids' => $category ? [$category->id] : [],
                'product_videos' => [
                    ['url' => 'https://www.youtube.com/watch?v=a', 'title' => 'Video A', 'description' => '', 'position' => 0],
                    ['url' => 'https://youtu.be/b', 'title' => 'Video B', 'description' => 'Desc B', 'position' => 1],
                ],
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $product = Product::where('sku', 'VID-PROD-1')->first();
        $this->assertNotNull($product);
        $this->assertCount(2, $product->videos);

        $titles = $product->videos->pluck('title')->sort()->values()->toArray();
        $this->assertEquals(['Video A', 'Video B'], $titles);
    }

    public function test_update_product_syncs_videos(): void
    {
        $product = Product::create([
            'sku' => 'UPDATE-VID',
            'name' => 'Update Video Test',
            'slug' => 'update-video-test',
            'type' => 'simple',
            'price' => 500,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/old',
            'title' => 'Old Video',
            'position' => 0,
        ]);

        $this->assertCount(1, $product->fresh()->videos);

        $store = \Modules\Store\App\Models\Store::first();
        $category = \Modules\Catalog\App\Models\Category::first();

        $this->actingAs($this->admin)
            ->putJson(route('catalog.products.update', $product), [
                '_token' => csrf_token(),
                '_method' => 'PUT',
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => $product->price,
                'vat_rate' => $product->vat_rate,
                'enabled' => 1,
                'stock_status' => 'in_stock',
                'visibility' => 'catalog_search',
                'store_ids' => $store ? [$store->id] : [],
                'category_ids' => $category ? [$category->id] : [],
                'product_videos' => [
                    ['url' => 'https://youtu.be/new1', 'title' => 'New Video 1', 'description' => '', 'position' => 0],
                    ['url' => 'https://youtu.be/new2', 'title' => 'New Video 2', 'description' => '', 'position' => 1],
                ],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $product->refresh();
        $this->assertCount(2, $product->videos);
        $this->assertCount(0, $product->videos->where('title', 'Old Video'));
        $titles = $product->videos->pluck('title')->sort()->values()->toArray();
        $this->assertEquals(['New Video 1', 'New Video 2'], $titles);
    }

    public function test_update_product_with_empty_videos_removes_all(): void
    {
        $product = Product::create([
            'sku' => 'EMPTY-VID',
            'name' => 'Empty Videos Test',
            'slug' => 'empty-videos-test',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        ProductVideo::create([
            'product_id' => $product->id,
            'url' => 'https://youtu.be/x',
            'title' => 'To Remove',
            'position' => 0,
        ]);

        $store = \Modules\Store\App\Models\Store::first();
        $category = \Modules\Catalog\App\Models\Category::first();

        $this->actingAs($this->admin)
            ->putJson(route('catalog.products.update', $product), [
                '_token' => csrf_token(),
                '_method' => 'PUT',
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => $product->price,
                'vat_rate' => $product->vat_rate,
                'enabled' => 1,
                'stock_status' => 'in_stock',
                'visibility' => 'catalog_search',
                'store_ids' => $store ? [$store->id] : [],
                'category_ids' => $category ? [$category->id] : [],
                'product_videos' => [],
            ])
            ->assertOk();

        $this->assertCount(0, $product->fresh()->videos);
    }

    public function test_videos_with_empty_url_are_filtered_out(): void
    {
        $store = \Modules\Store\App\Models\Store::first();
        $category = \Modules\Catalog\App\Models\Category::first();
        $sku = 'FILTER-VID-' . uniqid();

        $this->actingAs($this->admin)
            ->postJson(route('catalog.products.store'), [
                '_token' => csrf_token(),
                'type' => 'simple',
                'name' => 'Filter Videos',
                'sku' => $sku,
                'price' => 100,
                'vat_rate' => 20,
                'enabled' => 1,
                'stock_status' => 'in_stock',
                'visibility' => 'catalog_search',
                'store_ids' => $store ? [$store->id] : [],
                'category_ids' => $category ? [$category->id] : [],
                'product_videos' => [
                    ['url' => '', 'title' => 'No URL', 'position' => 0],
                    ['url' => 'https://youtu.be/valid', 'title' => 'Valid', 'position' => 1],
                ],
            ])
            ->assertOk();

        $product = Product::where('sku', $sku)->first();
        $this->assertNotNull($product, 'Product should be created');
        $this->assertCount(1, $product->videos, 'Should have 1 video (empty URL filtered out)');
        $this->assertEquals('Valid', $product->videos->first()->title);
    }

    public function test_edit_form_loads_with_video_section(): void
    {
        $product = Product::create([
            'sku' => 'VID-SECTION',
            'name' => 'Video Section Test',
            'slug' => 'video-section-test',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('catalog.products.edit', $product));

        $response->assertOk();
        $response->assertViewIs('catalog::products.form');
        $this->assertTrue(
            str_contains($response->getContent(), 'addVideoModal') || str_contains($response->getContent(), 'product-videos-list'),
            'Edit form should include video modal or video list section'
        );
    }
}
