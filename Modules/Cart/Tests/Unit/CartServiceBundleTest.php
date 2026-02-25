<?php

namespace Modules\Cart\Tests\Unit;

use Modules\Cart\App\Services\CartService;
use Tests\TestCase;

/**
 * Unit tests for CartService bundle product logic (bundle_selections in addItem, findItemKey, updateQuantity, removeItem).
 */
class CartServiceBundleTest extends TestCase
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

    public function test_add_item_stores_bundle_selections(): void
    {
        $selections = [
            ['option_id' => 1, 'product_id' => 10, 'qty' => 1],
            ['option_id' => 2, 'product_id' => 20, 'qty' => 2, 'product_variant_id' => 101],
        ];
        $cart = $this->cartService()->addItem(1, 1, 1000, 20, null, 'bundle', $selections);

        $this->assertCount(1, $cart);
        $this->assertArrayHasKey('bundle_selections', $cart[0]);
        $this->assertSame($selections, $cart[0]['bundle_selections']);
    }

    public function test_add_item_without_bundle_selections_does_not_store_key(): void
    {
        $cart = $this->cartService()->addItem(2, 1, 500, 20, null, null, null);

        $this->assertCount(1, $cart);
        $this->assertArrayNotHasKey('bundle_selections', $cart[0]);
    }

    public function test_add_item_with_empty_bundle_selections_does_not_store_key(): void
    {
        $cart = $this->cartService()->addItem(3, 1, 500, 20, null, null, []);

        $this->assertCount(1, $cart);
        $this->assertArrayNotHasKey('bundle_selections', $cart[0]);
    }

    public function test_same_product_different_bundle_selections_creates_separate_lines(): void
    {
        $cart = $this->cartService()->addItem(100, 1, 1000, 20, null, 'bundle', [
            ['option_id' => 1, 'product_id' => 10, 'qty' => 1],
        ]);
        $this->assertCount(1, $cart);

        $cart = $this->cartService()->addItem(100, 1, 1000, 20, null, 'bundle', [
            ['option_id' => 1, 'product_id' => 20, 'qty' => 1],
        ]);
        $this->assertCount(2, $cart);
        $this->assertNotEquals(json_encode($cart[0]['bundle_selections'] ?? null), json_encode($cart[1]['bundle_selections'] ?? null));
    }

    public function test_same_product_same_bundle_selections_increments_quantity(): void
    {
        $selections = [['option_id' => 1, 'product_id' => 10, 'qty' => 1]];
        $cart = $this->cartService()->addItem(100, 1, 1000, 20, null, 'bundle', $selections);
        $cart = $this->cartService()->addItem(100, 2, 1000, 20, null, 'bundle', $selections);

        $this->assertCount(1, $cart);
        $this->assertEquals(3, $cart[0]['quantity']);
    }

    public function test_update_quantity_with_bundle_selections(): void
    {
        $selections = [['option_id' => 1, 'product_id' => 10, 'qty' => 1]];
        $this->cartService()->addItem(1, 1, 1000, 20, null, 'bundle', $selections);
        $cart = $this->cartService()->updateQuantity(1, 5, null, $selections);

        $this->assertCount(1, $cart);
        $this->assertEquals(5, $cart[0]['quantity']);
    }

    public function test_remove_item_with_bundle_selections(): void
    {
        $selections = [['option_id' => 1, 'product_id' => 10, 'qty' => 1]];
        $this->cartService()->addItem(1, 1, 1000, 20, null, 'bundle', $selections);
        $cart = $this->cartService()->removeItem(1, null, $selections);

        $this->assertCount(0, $cart);
    }

    public function test_remove_item_without_bundle_selections_does_not_remove_bundle_line(): void
    {
        $selections = [['option_id' => 1, 'product_id' => 10, 'qty' => 1]];
        $this->cartService()->addItem(1, 1, 1000, 20, null, 'bundle', $selections);
        $cart = $this->cartService()->removeItem(1, null, null);

        $this->assertCount(1, $cart);
    }

    public function test_bundle_selections_with_product_variant_id_stored_and_matched(): void
    {
        $selections = [
            ['option_id' => 1, 'product_id' => 10, 'qty' => 1, 'product_variant_id' => 99],
        ];
        $this->cartService()->addItem(1, 1, 1000, 20, null, 'bundle', $selections);
        $cart = $this->cartService()->getCart();
        $this->assertSame($selections, $cart[0]['bundle_selections']);
    }
}
