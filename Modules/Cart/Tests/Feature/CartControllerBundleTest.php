<?php

namespace Modules\Cart\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Cart\App\Services\CartService;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

/**
 * Feature tests: POST to cart.store with bundle_selections and verify cart contents.
 */
class CartControllerBundleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        session()->flush();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
    }

    private function createProduct(array $overrides = []): Product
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
        $store = Store::first();
        if ($store) {
            $product->stores()->attach($store->id);
        }
        return $product;
    }

    public function test_store_accepts_bundle_selections_json_and_adds_to_cart(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE, 'price' => 500]);
        $selections = [
            ['option_id' => 1, 'product_id' => 10, 'qty' => 1],
            ['option_id' => 2, 'product_id' => 20, 'qty' => 2, 'product_variant_id' => 101],
        ];

        $response = $this->post(route('cart.store'), [
            'product_id' => $bundle->id,
            'quantity' => 1,
            'price' => 5.00,
            'vat_rate' => 20,
            'bundle_selections' => json_encode($selections),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $cart = app(CartService::class)->getCart();
        $this->assertCount(1, $cart);
        $this->assertEquals($bundle->id, $cart[0]['product_id']);
        $this->assertArrayHasKey('bundle_selections', $cart[0]);
        $this->assertSame($selections, $cart[0]['bundle_selections']);
    }

    public function test_store_without_bundle_selections_adds_simple_item(): void
    {
        $product = $this->createProduct(['type' => Product::TYPE_SIMPLE, 'price' => 1000]);

        $response = $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 10.00,
            'vat_rate' => 20,
        ]);

        $response->assertRedirect();
        $cart = app(CartService::class)->getCart();
        $this->assertCount(1, $cart);
        $this->assertEquals($product->id, $cart[0]['product_id']);
        $this->assertArrayNotHasKey('bundle_selections', $cart[0]);
    }

    public function test_store_ignores_invalid_bundle_selections_json(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);

        $response = $this->post(route('cart.store'), [
            'product_id' => $bundle->id,
            'quantity' => 1,
            'price' => 5.00,
            'vat_rate' => 20,
            'bundle_selections' => 'not-valid-json',
        ]);

        $response->assertRedirect();
        $cart = app(CartService::class)->getCart();
        $this->assertCount(1, $cart);
        $this->assertArrayNotHasKey('bundle_selections', $cart[0]);
    }
}
