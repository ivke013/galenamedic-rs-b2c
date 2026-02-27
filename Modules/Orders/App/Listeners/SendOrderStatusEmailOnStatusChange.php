<?php

namespace Modules\Orders\App\Listeners;

use App\Events\Orders\OrderStatusChanged;
use Modules\Orders\App\Jobs\SendOrderStatusChangedEmail;
use Modules\Orders\App\Models\Order;

class SendOrderStatusEmailOnStatusChange
{
    public function handle(OrderStatusChanged $event): void
    {
        if (!config('orders.emails.order_status_change', true)) {
            return;
        }
        $statuses = config('orders.emails.order_status_change_statuses', ['processing', 'shipped', 'delivered']);
        if (!in_array($event->newStatus, $statuses, true)) {
            return;
        }
        $order = Order::find($event->orderId);
        if (!$order) {
            return;
        }
        SendOrderStatusChangedEmail::dispatch($order, $event->oldStatus, $event->newStatus, $event->note);
    }
}
