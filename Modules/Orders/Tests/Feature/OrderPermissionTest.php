<?php

namespace Modules\Orders\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderPermissionTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['orders.view', 'orders.manage', 'orders.add_note'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );
        $this->order = Order::create([
            'store_id' => $store->id,
            'order_number' => 'ORD-PERM-001',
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
    }

    public function test_admin_can_view_and_update_order(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('orders.view', 'orders.manage');
        $this->actingAs($admin);

        $this->get(route('orders.admin.show', $this->order))->assertOk();
        $this->post(route('orders.admin.update-status', $this->order), [
            'status' => 'processing',
            '_token' => csrf_token(),
        ])->assertRedirect();
    }

    public function test_support_can_view_but_cannot_update_status(): void
    {
        $support = User::factory()->create();
        $support->givePermissionTo('orders.view', 'orders.add_note');
        $this->actingAs($support);

        $this->get(route('orders.admin.show', $this->order))->assertOk();
        $this->post(route('orders.admin.update-status', $this->order), [
            'status' => 'processing',
            '_token' => csrf_token(),
        ])->assertForbidden();
    }

    public function test_support_can_add_note(): void
    {
        $support = User::factory()->create();
        $support->givePermissionTo('orders.view', 'orders.add_note');
        $this->actingAs($support);

        $response = $this->post(route('orders.admin.add-note', $this->order), [
            'note' => 'Customer called about delivery.',
            '_token' => csrf_token(),
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $this->order->id,
            'action' => 'note',
            'note' => 'Customer called about delivery.',
        ]);
    }
}
