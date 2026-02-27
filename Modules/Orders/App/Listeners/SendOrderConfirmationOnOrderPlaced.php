<?php

namespace Modules\Orders\App\Listeners;

use App\Events\Orders\OrderPlaced;
use Modules\Orders\App\Jobs\SendOrderConfirmationEmail;
use Modules\Orders\App\Models\Order;

class SendOrderConfirmationOnOrderPlaced
{
    public function handle(OrderPlaced $event): void
    {
        if (!config('orders.emails.order_confirmation', true)) {
            return;
        }
        $order = Order::find($event->orderId);
        if (!$order) {
            return;
        }
        SendOrderConfirmationEmail::dispatch($order);
    }
}
