<?php

namespace Modules\Orders\App\Listeners;

use App\Events\Payments\PaymentPaid;
use Modules\Orders\App\Jobs\SendPaymentReceivedEmail;
use Modules\Orders\App\Models\Order;
use Modules\Payments\App\Models\Payment;

class SendPaymentReceivedEmailListener
{
    public function handle(PaymentPaid $event): void
    {
        if (!config('orders.emails.payment_received', false)) {
            return;
        }
        $order = Order::find($event->orderId);
        $payment = Payment::find($event->paymentId);
        if (!$order || !$payment) {
            return;
        }
        SendPaymentReceivedEmail::dispatch($order, $payment);
    }
}
