<?php

namespace Modules\Shipping\App\Methods;

use Modules\Shipping\App\Contracts\ShippingMethodInterface;

/**
 * FreeShipping - Free shipping method
 * 
 * @package Modules\Shipping\App\Methods
 */
class FreeShipping implements ShippingMethodInterface
{
    /**
     * Minimum order amount for free shipping (in smallest unit)
     * 
     * @var int
     */
    protected int $minimumAmount;

    /**
     * Estimated delivery time in days
     * 
     * @var int
     */
    protected int $estimatedDays;

    /**
     * FreeShipping constructor
     * 
     * @param int $minimumAmount Minimum order amount for free shipping
     * @param int $estimatedDays Estimated delivery time in days
     */
    public function __construct(int $minimumAmount = 100000, int $estimatedDays = 5)
    {
        $this->minimumAmount = $minimumAmount;
        $this->estimatedDays = $estimatedDays;
    }

    /**
     * Calculate shipping cost
     * 
     * @param array $cartItems Cart items
     * @param array $address Shipping address
     * @return int Shipping cost in smallest unit (always 0 for free shipping)
     */
    public function calculate(array $cartItems, array $address): int
    {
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
        return $this->estimatedDays;
    }

    /**
     * Get method name
     * 
     * @return string
     */
    public function getName(): string
    {
        return 'free_shipping';
    }

    /**
     * Get method display name
     * 
     * @return string
     */
    public function getDisplayName(): string
    {
        return 'Free Shipping';
    }

    /**
     * Check if method is available for address
     * 
     * @param array $address Shipping address
     * @return bool
     */
    public function isAvailable(array $address): bool
    {
        // TODO: Check if cart total meets minimum amount requirement
        return true;
    }
}
