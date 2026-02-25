<?php

namespace Modules\Cart\Tests\Unit;

use Modules\Cart\App\Services\CartService;
use Tests\TestCase;

/**
 * Unit tests for CartService virtual product logic (cartHasOnlyVirtualItems, addItem with product_type).
 */
class CartServiceVirtualTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        session()->flush();
    }

    private function cartService(): CartService
    {
        return app(CartService::class);
    }

    public function test_cart_has_only_virtual_items_returns_true_when_all_items_virtual(): void
    {
        session()->put('cart', [
            ['product_id' => 1, 'quantity' => 1, 'price' => 1000, 'vat_rate' => 20, 'product_type' => 'virtual'],
            ['product_id' => 2, 'quantity' => 2, 'price' => 500, 'vat_rate' => 20, 'product_type' => 'virtual'],
        ]);

        $this->assertTrue($this->cartService()->cartHasOnlyVirtualItems());
    }

    public function test_cart_has_only_virtual_items_returns_false_when_one_item_is_simple(): void
    {
        session()->put('cart', [
            ['product_id' => 1, 'quantity' => 1, 'price' => 1000, 'vat_rate' => 20, 'product_type' => 'virtual'],
            ['product_id' => 2, 'quantity' => 1, 'price' => 500, 'vat_rate' => 20, 'product_type' => 'simple'],
        ]);

        $this->assertFalse($this->cartService()->cartHasOnlyVirtualItems());
    }

    public function test_cart_has_only_virtual_items_returns_false_when_item_has_no_product_type(): void
    {
        session()->put('cart', [
            ['product_id' => 1, 'quantity' => 1, 'price' => 1000, 'vat_rate' => 20],
        ]);

        $this->assertFalse($this->cartService()->cartHasOnlyVirtualItems());
    }

    public function test_cart_has_only_virtual_items_returns_false_for_empty_cart(): void
    {
        session()->put('cart', []);

        $this->assertFalse($this->cartService()->cartHasOnlyVirtualItems());
    }

    public function test_add_item_stores_product_type_when_provided(): void
    {
        $cart = $this->cartService()->addItem(101, 1, 1000, 20, null, 'virtual');

        $this->assertCount(1, $cart);
        $this->assertArrayHasKey('product_type', $cart[0]);
        $this->assertSame('virtual', $cart[0]['product_type']);
    }

    public function test_add_item_does_not_store_product_type_when_null(): void
    {
        $cart = $this->cartService()->addItem(102, 1, 1000, 20, null, null);

        $this->assertCount(1, $cart);
        $this->assertArrayNotHasKey('product_type', $cart[0]);
    }

    public function test_add_item_does_not_store_product_type_when_empty_string(): void
    {
        $cart = $this->cartService()->addItem(103, 1, 1000, 20, null, '');

        $this->assertCount(1, $cart);
        $this->assertArrayNotHasKey('product_type', $cart[0]);
    }
}
