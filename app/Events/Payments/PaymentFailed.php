<?php

namespace App\Events\Payments;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PaymentFailed Event
 * 
 * Emituje se kada plaćanje ne uspe
 * 
 * @package App\Events\Payments
 */
class PaymentFailed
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
     * Error message
     * 
     * @var string
     */
    public string $error;

    /**
     * Create a new event instance.
     * 
     * @param int $paymentId Payment ID
     * @param int $orderId Order ID
     * @param string $error Error message
     */
    public function __construct(int $paymentId, int $orderId, string $error)
    {
        $this->paymentId = $paymentId;
        $this->orderId = $orderId;
        $this->error = $error;
    }
}
