<?php

namespace Modules\Payments\App\Gateways;

use Modules\Payments\App\Contracts\PaymentGatewayInterface;

/**
 * CashOnDelivery Gateway - COD payment implementation
 * 
 * @package Modules\Payments\App\Gateways
 */
class CashOnDelivery implements PaymentGatewayInterface
{
    /**
     * Process payment
     * 
     * @param int $orderId Order ID
     * @param int $amount Amount in smallest unit
     * @param array $data Additional payment data
     * @return array Payment response
     */
    public function process(int $orderId, int $amount, array $data = []): array
    {
        // COD payment is always successful (payment on delivery)
        return [
            'success' => true,
            'transaction_id' => 'COD-' . $orderId . '-' . time(),
            'status' => 'pending', // Will be marked as paid on delivery
            'message' => 'Payment will be collected on delivery',
        ];
    }

    /**
     * Verify payment
     * 
     * @param string $transactionId Transaction ID
     * @return array Payment verification response
     */
    public function verify(string $transactionId): array
    {
        // TODO: Implement verification
        return [
            'success' => true,
            'status' => 'pending',
        ];
    }

    /**
     * Refund payment
     * 
     * @param string $transactionId Transaction ID
     * @param int|null $amount Amount to refund in smallest unit (optional, full refund if null)
     * @return array Refund response
     */
    public function refund(string $transactionId, ?int $amount = null): array
    {
        // COD refunds are handled manually
        return [
            'success' => true,
            'message' => 'Refund will be processed manually',
        ];
    }

    /**
     * Get gateway name
     * 
     * @return string
     */
    public function getName(): string
    {
        return 'cash_on_delivery';
    }
}
