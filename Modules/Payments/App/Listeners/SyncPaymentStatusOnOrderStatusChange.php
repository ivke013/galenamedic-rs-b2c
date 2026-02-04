<?php

namespace Modules\Payments\App\Listeners;

use App\Events\Orders\OrderStatusChanged;
use Modules\Payments\App\Models\Payment;

/**
 * SyncPaymentStatusOnOrderStatusChange Listener
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Order ↔ Payment relationship + status sync via events
 * - Automatska sinhronizacija payment statusa kada se order status promeni
 * - Payment status se ažurira na osnovu order statusa
 * 
 * @package Modules\Payments\App\Listeners
 */
class SyncPaymentStatusOnOrderStatusChange
{
    /**
     * Handle the event.
     * 
     * @param OrderStatusChanged $event
     * @return void
     */
    public function handle(OrderStatusChanged $event): void
    {
        $order = \Modules\Orders\App\Models\Order::find($event->orderId);
        
        if (!$order) {
            return;
        }

        // Get the latest payment for the order
        $payment = $order->latestPayment;
        
        if (!$payment) {
            return;
        }

        // Sync payment status based on order status
        // This is a skeleton - actual mapping logic to be implemented
        switch ($event->newStatus) {
            case \Modules\Orders\App\Models\Order::STATUS_CANCELLED:
                if ($payment->isPending()) {
                    $payment->updateStatus(Payment::STATUS_CANCELLED);
                }
                break;
            
            // Additional status mappings can be added here
            // For example: if order is delivered and payment is paid, keep it as paid
        }
    }
}
