<?php

namespace App\Events\Orders;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * InvoiceSent Event
 *
 * Emitted when admin sends invoice to customer.
 */
class InvoiceSent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $invoiceId
    ) {}
}
