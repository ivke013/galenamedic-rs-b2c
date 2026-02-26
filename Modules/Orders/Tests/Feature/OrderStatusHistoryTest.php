<?php

namespace Modules\Orders\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Orders\App\Models\OrderStatusHistory;
use Modules\Orders\App\Services\OrderService;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class OrderStatusHistoryTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    private OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );
        $this->order = Order::create([
            'store_id' => $store->id,
            'order_number' => 'ORD-HIST-001',
            'status' => Order::STATUS_PENDING,
            'customer' => ['email' => 'test@example.com'],
            'subtotal' => 5000,
            'total' => 5000,
            'currency' => 'RSD',
            'placed_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $this->order->id,
            'product_id' => 1,
            'product_name' => 'Product',
            'quantity' => 1,
            'qty_ordered' => 1,
            'qty_invoiced' => 0,
            'qty_shipped' => 0,
            'qty_refunded' => 0,
            'price' => 5000,
            'total' => 5000,
        ]);
        $this->orderService = app(OrderService::class);
    }

    public function test_status_change_records_history(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->orderService->updateStatus($this->order, Order::STATUS_PROCESSING, 'Moving to processing');

        $history = OrderStatusHistory::where('order_id', $this->order->id)->get();
        $this->assertCount(1, $history);
        $this->assertEquals('status_change', $history[0]->action);
        $this->assertEquals(Order::STATUS_PENDING, $history[0]->from_status);
        $this->assertEquals(Order::STATUS_PROCESSING, $history[0]->to_status);
        $this->assertEquals('Moving to processing', $history[0]->note);
        $this->assertEquals($user->id, $history[0]->actor_id);
    }

    public function test_cancel_records_history(): void
    {
        $this->orderService->cancel($this->order, 'Customer request');

        $history = OrderStatusHistory::where('order_id', $this->order->id)->get();
        $this->assertCount(1, $history);
        $this->assertEquals('cancelled', $history[0]->action);
        $this->assertEquals(Order::STATUS_PENDING, $history[0]->from_status);
        $this->assertEquals(Order::STATUS_CANCELLED, $history[0]->to_status);
        $this->assertEquals('Customer request', $history[0]->note);
    }
}
