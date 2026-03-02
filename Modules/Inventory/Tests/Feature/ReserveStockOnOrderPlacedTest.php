<?php

namespace Modules\Inventory\Tests\Feature;

use App\Events\Orders\OrderPlaced;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Inventory\App\Models\InventoryReservation;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class ReserveStockOnOrderPlacedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--database' => 'testing']);
    }

    public function test_reserve_stock_on_order_placed(): void
    {
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );

        $warehouse = Warehouse::create([
            'store_id' => $store->id,
            'code' => 'WH1',
            'name' => 'Main Warehouse',
            'is_active' => true,
            'default_for_store' => true,
        ]);

        $store->update(['default_warehouse_id' => $warehouse->id]);

        $product = Product::create([
            'sku' => 'SKU-001',
            'type' => 'simple',
            'name' => 'Test Product',
            'price' => 1000,
            'enabled' => true,
        ]);

        $stock = InventoryStock::create([
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'sku' => 'SKU-001',
            'on_hand' => 100,
            'reserved' => 0,
            'incoming' => 0,
            'min_qty' => 5,
            'reorder_point' => 10,
        ]);

        $order = Order::create([
            'store_id' => $store->id,
            'order_number' => 'ORD-001',
            'status' => Order::STATUS_PENDING,
            'customer' => ['email' => 'test@example.com'],
            'subtotal' => 2000,
            'total_vat' => 400,
            'total' => 2400,
            'currency' => 'RSD',
            'placed_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'product_name' => 'Test Product',
            'product_sku' => 'SKU-001',
            'quantity' => 2,
            'qty_ordered' => 2,
            'qty_invoiced' => 0,
            'qty_shipped' => 0,
            'qty_refunded' => 0,
            'price' => 1000,
            'vat_rate' => 20,
            'vat_amount' => 200,
            'total' => 2000,
        ]);

        event(new OrderPlaced($order->id));

        $stock->refresh();
        $this->assertEquals(2, $stock->reserved);

        $reservations = InventoryReservation::where('order_id', $order->id)->get();
        $this->assertCount(1, $reservations);
        $this->assertEquals(2, $reservations->first()->qty);
        $this->assertEquals('pending', $reservations->first()->status);
    }
}
