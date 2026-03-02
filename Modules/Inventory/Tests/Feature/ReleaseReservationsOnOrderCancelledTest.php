<?php

namespace Modules\Inventory\Tests\Feature;

use App\Events\Orders\OrderCancelled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Inventory\App\Models\InventoryReservation;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Store\App\Models\Store;
use Modules\Inventory\App\Services\InventoryService;
use Tests\TestCase;

class ReleaseReservationsOnOrderCancelledTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--database' => 'testing']);
    }

    public function test_release_reservations_on_order_cancelled(): void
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
            'sku' => 'SKU-002',
            'type' => 'simple',
            'name' => 'Test Product 2',
            'price' => 1000,
            'enabled' => true,
        ]);

        $stock = InventoryStock::create([
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'sku' => 'SKU-002',
            'on_hand' => 100,
            'reserved' => 3,
            'incoming' => 0,
            'min_qty' => 0,
            'reorder_point' => 0,
        ]);

        $order = Order::create([
            'store_id' => $store->id,
            'order_number' => 'ORD-002',
            'status' => Order::STATUS_CANCELLED,
            'customer' => ['email' => 'test@example.com'],
            'subtotal' => 3000,
            'total_vat' => 600,
            'total' => 3600,
            'currency' => 'RSD',
            'placed_at' => now(),
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'product_name' => 'Test Product 2',
            'product_sku' => 'SKU-002',
            'quantity' => 3,
            'qty_ordered' => 3,
            'qty_invoiced' => 0,
            'qty_shipped' => 0,
            'qty_refunded' => 0,
            'price' => 1000,
            'vat_rate' => 20,
            'vat_amount' => 300,
            'total' => 3000,
        ]);

        InventoryReservation::create([
            'inventory_stock_id' => $stock->id,
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'qty' => 3,
            'status' => InventoryReservation::STATUS_PENDING,
        ]);

        event(new OrderCancelled($order->id, 'Customer request'));

        $stock->refresh();
        $this->assertEquals(0, $stock->reserved);

        $reservation = InventoryReservation::where('order_id', $order->id)->first();
        $this->assertEquals('released', $reservation->status);
    }
}
