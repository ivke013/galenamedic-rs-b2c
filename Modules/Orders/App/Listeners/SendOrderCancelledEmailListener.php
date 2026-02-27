<?php

namespace Modules\Orders\App\Listeners;

use App\Events\Orders\OrderCancelled;
use Modules\Orders\App\Jobs\SendOrderCancelledEmail;
use Modules\Orders\App\Models\Order;

class SendOrderCancelledEmailListener
{
    public function handle(OrderCancelled $event): void
    {
        if (!config('orders.emails.order_cancelled', true)) {
            return;
        }
        $order = Order::find($event->orderId);
        if (!$order) {
            return;
        }
        SendOrderCancelledEmail::dispatch($order, $event->reason);
    }
}
