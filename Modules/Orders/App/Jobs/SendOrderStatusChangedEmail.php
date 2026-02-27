<?php

namespace Modules\Orders\App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\Orders\App\Mail\OrderStatusChangedMail;
use Modules\Orders\App\Models\Order;

class SendOrderStatusChangedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $oldStatus,
        public string $newStatus,
        public ?string $note = null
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
        Mail::to($email)->queue(new OrderStatusChangedMail($order, $this->oldStatus, $this->newStatus, $this->note));
    }
}
