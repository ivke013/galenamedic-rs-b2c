<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Cart\App\Services\CartService;
use Modules\Catalog\App\Models\Product;
use Modules\Checkout\App\Services\CheckoutService;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

/**
 * Virtual product: cart only virtual → no shipping; cart virtual + simple → shipping required.
 */
class VirtualProductCartCheckoutTest extends TestCase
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

    private function createProduct(string $type, array $overrides = []): Product
    {
        $defaults = [
            'sku' => 'SKU-' . $type . '-' . uniqid(),
            'name' => 'Test ' . $type,
            'type' => $type,
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ];
        $product = Product::create(array_merge($defaults, $overrides));
        $store = Store::first();
        if ($store) {
            $product->stores()->attach($store->id);
        }
        return $product;
    }

    public function test_cart_only_virtual_items_requires_no_shipping(): void
    {
        $virtual = $this->createProduct(Product::TYPE_VIRTUAL);
        $cartService = app(CartService::class);

        $cartService->addItem(
            $virtual->id,
            2,
            1000,
            20,
            null,
            'virtual'
        );

        $this->assertTrue($cartService->cartHasOnlyVirtualItems());

        $checkoutService = app(CheckoutService::class);
        $data = $checkoutService->start(1);

        $this->assertArrayHasKey('requires_shipping', $data);
        $this->assertFalse($data['requires_shipping']);
    }

    public function test_cart_virtual_and_simple_requires_shipping(): void
    {
        $virtual = $this->createProduct(Product::TYPE_VIRTUAL);
        $simple = $this->createProduct(Product::TYPE_SIMPLE);
        $cartService = app(CartService::class);

        $cartService->addItem($virtual->id, 1, 1000, 20, null, 'virtual');
        $cartService->addItem($simple->id, 1, 500, 20, null, 'simple');

        $this->assertFalse($cartService->cartHasOnlyVirtualItems());

        $checkoutService = app(CheckoutService::class);
        $data = $checkoutService->start(1);

        $this->assertArrayHasKey('requires_shipping', $data);
        $this->assertTrue($data['requires_shipping']);
    }

    public function test_cart_has_only_virtual_items_empty_cart_returns_false(): void
    {
        $cartService = app(CartService::class);
        $this->assertFalse($cartService->cartHasOnlyVirtualItems());
    }

    public function test_cart_items_without_product_type_treated_as_requiring_shipping(): void
    {
        $product = $this->createProduct(Product::TYPE_SIMPLE);
        $cartService = app(CartService::class);
        $cart = $cartService->getCart();
        $cart[] = [
            'product_id' => $product->id,
            'product_variant_id' => null,
            'quantity' => 1,
            'price' => 1000,
            'vat_rate' => 20,
        ];
        session()->put('cart', $cart);

        $this->assertFalse($cartService->cartHasOnlyVirtualItems());
    }
}
