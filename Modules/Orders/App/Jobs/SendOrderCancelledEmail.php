<?php

namespace Modules\Orders\App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Orders\App\Mail\OrderCancelledMail;
use Modules\Orders\App\Models\Order;

class SendOrderCancelledEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public ?string $reason = null
    ) {}

    public function handle(): void
    {
        $order = $this->order->fresh();
        if (!$order) {
            return;
        }
        $email = $order->getCustomerEmail();
        if (!$email) {
            return;
        }
        try {
            Mail::to($email)->send(new OrderCancelledMail($order, $this->reason));
        } catch (\Throwable $e) {
            Log::warning('Order cancelled email could not be sent.', [
                'order_id' => $order->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
