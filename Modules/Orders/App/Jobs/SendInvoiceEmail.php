<?php

namespace Modules\Orders\App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\Orders\App\Mail\InvoiceSentMail;
use Modules\Orders\App\Models\Invoice;

class SendInvoiceEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Invoice $invoice
    ) {}

    public function handle(): void
    {
        $invoice = $this->invoice->fresh(['order']);
        if (!$invoice || !$invoice->order) {
            return;
        }
        $email = $invoice->order->getCustomerEmail();
        if (!$email) {
            return;
        }
        Mail::to($email)->queue(new InvoiceSentMail($invoice));
    }
}
