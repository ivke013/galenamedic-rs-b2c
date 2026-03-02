<?php

namespace Modules\Orders\App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Orders\App\Mail\PaymentReceivedMail;
use Modules\Orders\App\Models\Order;
use Modules\Payments\App\Models\Payment;

class SendPaymentReceivedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public Payment $payment
    ) {}

    public function handle(): void
    {
        if (!config('orders.emails.payment_received', false)) {
            return;
        }
        $order = $this->order->fresh();
        $payment = $this->payment->fresh(['order']);
        if (!$order || !$payment || !$payment->order) {
            return;
        }
        $email = $order->getCustomerEmail();
        if (!$email) {
            return;
        }
        try {
            Mail::to($email)->send(new PaymentReceivedMail($order, $payment));
        } catch (\Throwable $e) {
            Log::warning('Payment received email could not be sent.', [
                'order_id' => $order->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
