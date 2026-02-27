<?php

namespace Modules\Orders\App\Listeners;

use App\Events\Orders\InvoiceSent;
use Modules\Orders\App\Jobs\SendInvoiceEmail;
use Modules\Orders\App\Models\Invoice;

class SendInvoiceEmailListener
{
    public function handle(InvoiceSent $event): void
    {
        if (!config('orders.emails.invoice_sent', true)) {
            return;
        }
        $invoice = Invoice::find($event->invoiceId);
        if (!$invoice) {
            return;
        }
        SendInvoiceEmail::dispatch($invoice);
    }
}
