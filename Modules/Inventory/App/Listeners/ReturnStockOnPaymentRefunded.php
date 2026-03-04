<?php

namespace Modules\Inventory\App\Listeners;

use App\Events\Payments\PaymentRefunded;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Orders\App\Models\Order;

class ReturnStockOnPaymentRefunded
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function handle(PaymentRefunded $event): void
    {
        $order = Order::with(['items.product', 'store'])->find($event->orderId);
        if (!$order) {
            return;
        }

        // Only process full refunds - partial refunds have no item-level breakdown
        if ($event->amount < $order->total) {
            return;
        }

        $this->inventoryService->returnStockForRefundedOrder(
            $order,
            \Modules\Payments\App\Models\Payment::class,
            $event->paymentId,
            null
        );
    }
}
