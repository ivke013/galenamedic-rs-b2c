<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\ProductService;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class ProductServiceSlugTest extends TestCase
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
        if (!Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }
    }

    private function createProductWithStores(array $overrides = []): Product
    {
        $product = Product::create(array_merge([
            'sku' => 'SKU-' . uniqid(),
            'name' => 'Test Product',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ], $overrides));
        $storeIds = Store::where('is_active', true)->pluck('id')->all();
        if (!empty($storeIds)) {
            $product->stores()->sync($storeIds);
        }
        return $product;
    }

    public function test_is_slug_available_returns_true_when_free(): void
    {
        $this->skipIfNoUrlRewrite();
        $store = Store::where('is_active', true)->first();
        $this->assertNotNull($store);
        $available = $this->service->isSlugAvailable('unique-product-slug-xyz', null, $store->id);
        $this->assertTrue($available);
    }

    public function test_is_slug_available_returns_false_when_taken(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'taken-product-slug');
        $store = Store::where('is_active', true)->first();
        $available = $this->service->isSlugAvailable('taken-product-slug', null, $store->id);
        $this->assertFalse($available);
    }

    public function test_is_slug_available_normalizes_product_prefix(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'my-product');
        $store = Store::where('is_active', true)->first();
        $this->assertFalse($this->service->isSlugAvailable('my-product', null, $store->id));
        $this->assertFalse($this->service->isSlugAvailable('product/my-product', null, $store->id));
    }

    public function test_is_slug_available_returns_true_when_excluded_product(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'my-own-slug');
        $store = Store::where('is_active', true)->first();
        $available = $this->service->isSlugAvailable('my-own-slug', $product->id, $store->id);
        $this->assertTrue($available);
    }

    public function test_sync_product_slug_to_url_rewrite_creates_rewrite(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'new-product-slug');
        $store = Store::where('is_active', true)->first();
        $rewrite = UrlRewrite::where('store_id', $store->id)
            ->where('entity_type', UrlRewrite::ENTITY_PRODUCT)
            ->where('entity_id', $product->id)
            ->where('redirect_type', UrlRewrite::REDIRECT_NONE)
            ->first();
        $this->assertNotNull($rewrite);
        $this->assertSame('product/new-product-slug', $rewrite->request_path);
    }

    public function test_sync_product_slug_with_full_path_normalizes(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'product/n889-mider-za-struk');
        $store = Store::where('is_active', true)->first();
        $rewrite = UrlRewrite::where('store_id', $store->id)
            ->where('entity_type', UrlRewrite::ENTITY_PRODUCT)
            ->where('entity_id', $product->id)
            ->first();
        $this->assertNotNull($rewrite);
        $this->assertSame('product/n889-mider-za-struk', $rewrite->request_path);
    }

    public function test_sync_product_slug_with_old_slug_creates_301_redirect(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'old-slug');
        $result = $this->service->syncProductSlugToUrlRewrite($product, 'new-slug', 'old-slug', true);
        $this->assertNotNull($result);
        $this->assertTrue($result['redirect_created']);
        $this->assertSame('product/old-slug', $result['redirect_from']);
        $this->assertSame('product/new-slug', $result['redirect_to']);
        $store = Store::where('is_active', true)->first();
        $redirect = UrlRewrite::where('store_id', $store->id)
            ->where('request_path', 'product/old-slug')
            ->first();
        $this->assertNotNull($redirect);
        $this->assertSame(UrlRewrite::REDIRECT_301, $redirect->redirect_type);
        $this->assertSame('product/new-slug', $redirect->target_path);
    }

    public function test_sync_product_slug_with_old_slug_no_redirect_when_create_redirect_false(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'old-slug');
        $result = $this->service->syncProductSlugToUrlRewrite($product, 'new-slug', 'old-slug', false);
        $this->assertNull($result);
        $store = Store::where('is_active', true)->first();
        $redirect = UrlRewrite::where('store_id', $store->id)
            ->where('request_path', 'product/old-slug')
            ->where('redirect_type', UrlRewrite::REDIRECT_301)
            ->first();
        $this->assertNull($redirect);
    }

    public function test_ensure_unique_slug_for_suggestion_returns_slug_when_available(): void
    {
        $this->skipIfNoUrlRewrite();
        $store = Store::where('is_active', true)->first();
        $slug = $this->service->ensureUniqueSlugForSuggestion('electronics', $store->id);
        $this->assertSame('electronics', $slug);
    }

    public function test_ensure_unique_slug_for_suggestion_appends_suffix_when_taken(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'electronics');
        $store = Store::where('is_active', true)->first();
        $slug = $this->service->ensureUniqueSlugForSuggestion('electronics', $store->id);
        $this->assertSame('electronics-1', $slug);
    }

    public function test_product_get_slug_returns_slug_from_url_rewrite(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'my-product-path');
        $product->refresh();
        $this->assertSame('my-product-path', $product->getSlug());
    }

    public function test_product_get_slug_returns_null_when_no_rewrite(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->assertNull($product->getSlug());
    }

    public function test_delete_product_removes_url_rewrites(): void
    {
        $this->skipIfNoUrlRewrite();
        $product = $this->createProductWithStores();
        $this->service->syncProductSlugToUrlRewrite($product, 'to-delete-product');
        $productId = $product->id;
        $this->service->delete($product);
        $count = UrlRewrite::where('entity_type', UrlRewrite::ENTITY_PRODUCT)->where('entity_id', $productId)->count();
        $this->assertSame(0, $count);
    }
}
