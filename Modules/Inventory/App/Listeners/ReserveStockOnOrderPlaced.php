<?php

namespace Modules\Inventory\App\Listeners;

use App\Events\Orders\OrderPlaced;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Orders\App\Models\Order;

class ReserveStockOnOrderPlaced
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function handle(OrderPlaced $event): void
    {
        $order = Order::find($event->orderId);
        if (!$order) {
            return;
        }
        $this->inventoryService->reserveStock($order);
    }
}
