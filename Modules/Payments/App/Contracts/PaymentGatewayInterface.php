<?php

namespace Modules\Payments\App\Contracts;

/**
 * PaymentGatewayInterface - Interface za payment gateway-ove
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - PaymentGateway interface omogućava dodavanje novih gateway-ova
 * - Svi gateway-ovi moraju implementirati ovaj interface
 * 
 * @package Modules\Payments\App\Contracts
 */
interface PaymentGatewayInterface
{
    /**
     * Process payment
     * 
     * @param int $orderId Order ID
     * @param int $amount Amount in smallest unit
     * @param array $data Additional payment data
     * @return array Payment response
     */
    public function process(int $orderId, int $amount, array $data = []): array;

    /**
     * Verify payment
     * 
     * @param string $transactionId Transaction ID
     * @return array Payment verification response
     */
    public function verify(string $transactionId): array;

    /**
     * Refund payment
     * 
     * @param string $transactionId Transaction ID
     * @param int $amount Amount to refund in smallest unit (optional, full refund if null)
     * @return array Refund response
     */
    public function refund(string $transactionId, ?int $amount = null): array;

    /**
     * Get gateway name
     * 
     * @return string
     */
    public function getName(): string;
}
