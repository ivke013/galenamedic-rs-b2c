<?php

namespace Modules\Shipping\App\Methods;

use Modules\Shipping\App\Contracts\ShippingMethodInterface;

/**
 * CourierApi - Courier API integration (skeleton)
 * 
 * @package Modules\Shipping\App\Methods
 */
class CourierApi implements ShippingMethodInterface
{
    /**
     * API endpoint
     * 
     * @var string
     */
    protected string $apiEndpoint;

    /**
     * API key
     * 
     * @var string
     */
    protected string $apiKey;

    /**
     * CourierApi constructor
     * 
     * @param string $apiEndpoint API endpoint
     * @param string $apiKey API key
     */
    public function __construct(string $apiEndpoint = '', string $apiKey = '')
    {
        $this->apiEndpoint = $apiEndpoint;
        $this->apiKey = $apiKey;
    }

    /**
     * Calculate shipping cost
     * 
     * @param array $cartItems Cart items
     * @param array $address Shipping address
     * @return int Shipping cost in smallest unit
     */
    public function calculate(array $cartItems, array $address): int
    {
        // TODO: Implement Courier API integration
        // This is a skeleton - no concrete implementation
        return 0;
    }

    /**
     * Get estimated delivery time (in days)
     * 
     * @param array $address Shipping address
     * @return int Estimated delivery time in days
     */
    public function getEstimatedDeliveryTime(array $address): int
    {
        // TODO: Implement Courier API integration
        // This is a skeleton - no concrete implementation
        return 0;
    }

    /**
     * Get method name
     * 
     * @return string
     */
    public function getName(): string
    {
        return 'courier_api';
    }

    /**
     * Get method display name
     * 
     * @return string
     */
    public function getDisplayName(): string
    {
        return 'Courier Delivery';
    }

    /**
     * Check if method is available for address
     * 
     * @param array $address Shipping address
     * @return bool
     */
    public function isAvailable(array $address): bool
    {
        // TODO: Implement Courier API integration
        // This is a skeleton - no concrete implementation
        return true;
    }
}
