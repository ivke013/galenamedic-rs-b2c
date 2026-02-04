<?php

namespace App\Events\Payments;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PaymentPaid Event
 * 
 * Emituje se kada se plaćanje uspešno izvrši
 * 
 * @package App\Events\Payments
 */
class PaymentPaid
{
    use Dispatchable, SerializesModels;

    /**
     * Payment ID
     * 
     * @var int
     */
    public int $paymentId;

    /**
     * Order ID
     * 
     * @var int
     */
    public int $orderId;

    /**
     * Create a new event instance.
     * 
     * @param int $paymentId Payment ID
     * @param int $orderId Order ID
     */
    public function __construct(int $paymentId, int $orderId)
    {
        $this->paymentId = $paymentId;
        $this->orderId = $orderId;
    }
}
