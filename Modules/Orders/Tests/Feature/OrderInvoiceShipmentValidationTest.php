<?php

namespace Modules\Orders\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Orders\App\Services\InvoiceService;
use Modules\Orders\App\Services\ShipmentService;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class OrderInvoiceShipmentValidationTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    private OrderItem $orderItem;

    protected function setUp(): void
    {
        parent::setUp();
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );
        $this->order = Order::create([
            'store_id' => $store->id,
            'order_number' => 'ORD-TEST-001',
            'status' => Order::STATUS_PENDING,
            'customer' => ['email' => 'test@example.com'],
            'subtotal' => 10000,
            'total_vat' => 2000,
            'total' => 12000,
            'currency' => 'RSD',
            'placed_at' => now(),
        ]);
        $this->orderItem = OrderItem::create([
            'order_id' => $this->order->id,
            'product_id' => 1,
            'product_name' => 'Test Product',
            'product_sku' => 'SKU-1',
            'quantity' => 2,
            'qty_ordered' => 2,
            'qty_invoiced' => 0,
            'qty_shipped' => 0,
            'qty_refunded' => 0,
            'price' => 5000,
            'vat_rate' => 20,
            'vat_amount' => 1000,
            'total' => 10000,
        ]);
    }

    public function test_cannot_invoice_more_than_ordered(): void
    {
        $invoiceService = app(InvoiceService::class);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot invoice');
        $invoiceService->createInvoice($this->order, [$this->orderItem->id => 3]);
    }

    public function test_can_invoice_up_to_ordered(): void
    {
        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->createInvoice($this->order, [$this->orderItem->id => 2]);
        $this->assertNotNull($invoice->id);
        $this->orderItem->refresh();
        $this->assertEquals(2, $this->orderItem->qty_invoiced);
    }

    public function test_cannot_ship_more_than_ordered(): void
    {
        $shipmentService = app(ShipmentService::class);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot ship');
        $shipmentService->createShipment($this->order, [$this->orderItem->id => 3]);
    }

    public function test_can_ship_up_to_ordered(): void
    {
        $shipmentService = app(ShipmentService::class);
        $shipment = $shipmentService->createShipment($this->order, [$this->orderItem->id => 2]);
        $this->assertNotNull($shipment->id);
        $this->orderItem->refresh();
        $this->assertEquals(2, $this->orderItem->qty_shipped);
    }
}
