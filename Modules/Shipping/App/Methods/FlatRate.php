<?php

namespace Modules\Shipping\App\Methods;

use Modules\Shipping\App\Contracts\ShippingMethodInterface;

/**
 * FlatRate - Flat rate shipping method
 * 
 * @package Modules\Shipping\App\Methods
 */
class FlatRate implements ShippingMethodInterface
{
    /**
     * Flat rate cost in smallest unit
     * 
     * @var int
     */
    protected int $rate;

    /**
     * Estimated delivery time in days
     * 
     * @var int
     */
    protected int $estimatedDays;

    /**
     * FlatRate constructor
     * 
     * @param int $rate Flat rate cost in smallest unit
     * @param int $estimatedDays Estimated delivery time in days
     */
    public function __construct(int $rate = 50000, int $estimatedDays = 3)
    {
        $this->rate = $rate;
        $this->estimatedDays = $estimatedDays;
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
        return $this->rate;
    }

    /**
     * Get estimated delivery time (in days)
     * 
     * @param array $address Shipping address
     * @return int Estimated delivery time in days
     */
    public function getEstimatedDeliveryTime(array $address): int
    {
        return $this->estimatedDays;
    }

    /**
     * Get method name
     * 
     * @return string
     */
    public function getName(): string
    {
        return 'flat_rate';
    }

    /**
     * Get method display name
     * 
     * @return string
     */
    public function getDisplayName(): string
    {
        return 'Flat Rate Shipping';
    }

    /**
     * Check if method is available for address
     * 
     * @param array $address Shipping address
     * @return bool
     */
    public function isAvailable(array $address): bool
    {
        return true; // Flat rate is available everywhere
    }
}
