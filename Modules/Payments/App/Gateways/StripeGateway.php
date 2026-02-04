<?php

namespace Modules\Payments\App\Gateways;

use Modules\Payments\App\Contracts\PaymentGatewayInterface;

/**
 * StripeGateway - Stripe payment gateway implementation
 * 
 * @package Modules\Payments\App\Gateways
 */
class StripeGateway implements PaymentGatewayInterface
{
    /**
     * Stripe API key
     * 
     * @var string
     */
    protected string $apiKey;

    /**
     * StripeGateway constructor
     * 
     * @param string $apiKey Stripe API key
     */
    public function __construct(string $apiKey)
    {
        $this->apiKey = $apiKey;
    }

    /**
     * Process payment
     * 
     * @param int $orderId Order ID
     * @param int $amount Amount in smallest unit
     * @param array $data Additional payment data (payment_method_id, etc.)
     * @return array Payment response
     */
    public function process(int $orderId, int $amount, array $data = []): array
    {
        // TODO: Implement Stripe payment processing
        // This is a skeleton - no concrete implementation
        return [
            'success' => false,
            'message' => 'Stripe payment processing not implemented',
        ];
    }

    /**
     * Verify payment
     * 
     * @param string $transactionId Transaction ID (Stripe payment intent ID)
     * @return array Payment verification response
     */
    public function verify(string $transactionId): array
    {
        // TODO: Implement Stripe payment verification
        // This is a skeleton - no concrete implementation
        return [
            'success' => false,
            'message' => 'Stripe payment verification not implemented',
        ];
    }

    /**
     * Refund payment
     * 
     * @param string $transactionId Transaction ID (Stripe payment intent ID)
     * @param int|null $amount Amount to refund in smallest unit (optional, full refund if null)
     * @return array Refund response
     */
    public function refund(string $transactionId, ?int $amount = null): array
    {
        // TODO: Implement Stripe refund
        // This is a skeleton - no concrete implementation
        return [
            'success' => false,
            'message' => 'Stripe refund not implemented',
        ];
    }

    /**
     * Get gateway name
     * 
     * @return string
     */
    public function getName(): string
    {
        return 'stripe';
    }
}
