<?php

namespace App\Events\Payments;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PaymentInitiated Event
 * 
 * Emituje se kada se plaćanje inicira
 * 
 * @package App\Events\Payments
 */
class PaymentInitiated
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
     * Payment gateway
     * 
     * @var string
     */
    public string $gateway;

    /**
     * Create a new event instance.
     * 
     * @param int $paymentId Payment ID
     * @param int $orderId Order ID
     * @param string $gateway Payment gateway
     */
    public function __construct(int $paymentId, int $orderId, string $gateway)
    {
        $this->paymentId = $paymentId;
        $this->orderId = $orderId;
        $this->gateway = $gateway;
    }
}
