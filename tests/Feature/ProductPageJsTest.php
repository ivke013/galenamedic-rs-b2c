<?php

namespace Tests\Feature;

use Database\Seeders\RolesAndPermissionsSeeder;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

/**
 * Product page JS refactoring: product.js + PRODUCT_PAGE_CONFIG
 */
class ProductPageJsTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->store = Store::create([
            'name' => 'Shop Test',
            'domain' => 'shop.local',
            'code' => 'SHOP',
            'is_active' => true,
            'storefront_theme' => 'storefront-galena-medic',
            'root_category_id' => Category::where('is_default', true)->first()?->id,
        ]);

        Theme::set('storefront-galena-medic');
    }

    public function test_product_page_loads_with_product_js_and_config(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $product = Product::create([
            'sku' => 'PROD-JS-TEST',
            'name' => 'Test Product for JS',
            'type' => Product::TYPE_SIMPLE,
            'price' => 199,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $product->stores()->attach($this->store->id);
        $product->categories()->sync($categoryIds);

        $response = $this->get('http://shop.local/product/'.$product->id);

        $response->assertOk();
        $response->assertViewIs('product');
        $content = $response->getContent();

        $this->assertStringContainsString('PRODUCT_PAGE_CONFIG', $content, 'PRODUCT_PAGE_CONFIG must be in response');
        $this->assertStringContainsString('product.js', $content, 'product.js script must be loaded');
        $this->assertStringContainsString('add-to-cart-form', $content, 'Add to cart form must exist');
        $this->assertStringContainsString('buy-now-btn', $content, 'Buy Now button must exist');
        $this->assertStringContainsString('cartStore', $content, 'Config should include cartStore route');
        $this->assertStringContainsString('cartIndex', $content, 'Config should include cartIndex route');
    }

    public function test_product_page_has_no_inline_add_to_cart_logic(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $product = Product::create([
            'sku' => 'PROD-CLEAN',
            'name' => 'Simple Product',
            'type' => Product::TYPE_SIMPLE,
            'price' => 50,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $product->stores()->attach($this->store->id);
        $product->categories()->sync($categoryIds);

        $response = $this->get('http://shop.local/product/'.$product->id);
        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringNotContainsString('buyNowBtnEl.addEventListener', $content, 'No inline buy-now handler');
        $this->assertStringContainsString('product.js', $content, 'product.js must be loaded');
    }
}
