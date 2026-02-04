<?php

namespace App\Events\Payments;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PaymentRefunded Event
 * 
 * Emituje se kada se plaćanje refundira
 * 
 * @package App\Events\Payments
 */
class PaymentRefunded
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
     * Refund amount
     * 
     * @var int Amount in smallest unit
     */
    public int $amount;

    /**
     * Create a new event instance.
     * 
     * @param int $paymentId Payment ID
     * @param int $orderId Order ID
     * @param int $amount Refund amount in smallest unit
     */
    public function __construct(int $paymentId, int $orderId, int $amount)
    {
        $this->paymentId = $paymentId;
        $this->orderId = $orderId;
        $this->amount = $amount;
    }
}
