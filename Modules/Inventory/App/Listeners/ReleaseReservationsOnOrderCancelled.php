<?php

namespace Modules\Inventory\App\Listeners;

use App\Events\Orders\OrderCancelled;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Orders\App\Models\Order;

class ReleaseReservationsOnOrderCancelled
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function handle(OrderCancelled $event): void
    {
        $order = Order::find($event->orderId);
        if (!$order) {
            return;
        }
        $this->inventoryService->releaseReservations($order);
    }
}
