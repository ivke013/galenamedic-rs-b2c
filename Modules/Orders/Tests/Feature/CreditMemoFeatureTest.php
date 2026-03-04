<?php

namespace Modules\Orders\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Orders\App\Models\CreditMemo;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Orders\App\Services\CreditMemoService;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class CreditMemoFeatureTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    private OrderItem $orderItem;

    private CreditMemoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );
        $this->order = Order::create([
            'store_id' => $store->id,
            'order_number' => 'ORD-CM-001',
            'status' => Order::STATUS_SHIPPED,
            'customer' => ['email' => 'test@example.com'],
            'subtotal' => 10000,
            'total_vat' => 0,
            'total' => 10000,
            'currency' => 'RSD',
            'placed_at' => now(),
        ]);
        $this->orderItem = OrderItem::create([
            'order_id' => $this->order->id,
            'product_id' => 1,
            'product_name' => 'Test Product',
            'product_sku' => 'SKU-1',
            'quantity' => 3,
            'qty_ordered' => 3,
            'qty_invoiced' => 3,
            'qty_shipped' => 2,
            'qty_refunded' => 0,
            'qty_credited' => 0,
            'price' => 5000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total' => 10000,
        ]);
        $this->service = app(CreditMemoService::class);
    }

    public function test_create_limit_return_to_stock(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot credit');
        $this->service->createCreditMemo(
            $this->order,
            [$this->orderItem->id => 3],
            true,
            null,
            0,
            0
        );
    }

    public function test_create_limit_no_return_to_stock(): void
    {
        $cm = $this->service->createCreditMemo(
            $this->order,
            [$this->orderItem->id => 3],
            false,
            null,
            0,
            0
        );
        $this->assertNotNull($cm->id);
        $this->assertEquals(CreditMemo::STATUS_DRAFT, $cm->status);
    }

    public function test_issue_without_return_to_stock_increments_qty_credited(): void
    {
        $cm = $this->service->createCreditMemo(
            $this->order,
            [$this->orderItem->id => 1],
            false,
            null,
            0,
            0
        );
        $this->service->issue($cm);
        $this->orderItem->refresh();
        $this->assertEquals(1, $this->orderItem->qty_credited);
        $cm->refresh();
        $this->assertEquals(CreditMemo::STATUS_ISSUED, $cm->status);
    }

    public function test_void_reverts_qty_credited(): void
    {
        $cm = $this->service->createCreditMemo(
            $this->order,
            [$this->orderItem->id => 1],
            false,
            null,
            0,
            0
        );
        $this->service->issue($cm);
        $this->orderItem->refresh();
        $this->assertEquals(1, $this->orderItem->qty_credited);
        $this->service->void($cm);
        $this->orderItem->refresh();
        $this->assertEquals(0, $this->orderItem->qty_credited);
        $cm->refresh();
        $this->assertEquals(CreditMemo::STATUS_VOIDED, $cm->status);
    }

    public function test_issue_idempotency(): void
    {
        $cm = $this->service->createCreditMemo(
            $this->order,
            [$this->orderItem->id => 1],
            false,
            null,
            0,
            0
        );
        $this->service->issue($cm);
        $this->orderItem->refresh();
        $qtyAfterFirst = $this->orderItem->qty_credited;
        $this->service->issue($cm);
        $this->orderItem->refresh();
        $this->assertEquals($qtyAfterFirst, $this->orderItem->qty_credited);
    }
}
