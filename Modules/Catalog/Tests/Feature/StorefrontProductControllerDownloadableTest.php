<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class StorefrontProductControllerDownloadableTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
        $this->store = Store::create([
            'name' => 'Shop Test',
            'domain' => 'shop.local',
            'code' => 'SHOP',
            'is_active' => true,
            'root_category_id' => Category::where('is_default', true)->first()->id,
        ]);
    }

    public function test_downloadable_product_page_shows_badge_and_message(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $product = Product::create([
            'sku' => 'DL-FRONT',
            'name' => 'Digital E-book',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 999,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $product->stores()->attach($this->store->id);
        $product->categories()->sync($categoryIds);

        $response = $this->get('http://shop.local/product/' . $product->id);

        $response->assertOk();
        $response->assertViewIs('product');
        $response->assertViewHas('product', fn ($p) => $p->id === $product->id && $p->isDownloadable());
        $response->assertSee('Digital E-book', false);
        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'Digitalni proizvod') || str_contains($content, 'Digital product'),
            'Expected badge text (Digitalni proizvod or Digital product) in response'
        );
        $this->assertTrue(
            str_contains($content, 'Preuzimanje dostupno') || str_contains($content, 'Download available'),
            'Expected download message (Preuzimanje dostupno or Download available) in response'
        );
    }

    public function test_downloadable_product_page_has_add_to_cart_form(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $product = Product::create([
            'sku' => 'DL-CART',
            'name' => 'Downloadable Item',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 500,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $product->stores()->attach($this->store->id);
        $product->categories()->sync($categoryIds);

        $response = $this->get('http://shop.local/product/' . $product->id);

        $response->assertOk();
        $response->assertSee('add-to-cart-form', false);
        $response->assertSee('form-product-id', false);
    }
}
