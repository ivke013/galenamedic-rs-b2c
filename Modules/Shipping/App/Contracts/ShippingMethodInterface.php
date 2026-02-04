<?php

namespace Modules\Shipping\App\Contracts;

/**
 * ShippingMethodInterface - Interface za shipping metode
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - ShippingMethod interface omogućava dodavanje novih metoda
 * - Svi shipping metodi moraju implementirati ovaj interface
 * 
 * @package Modules\Shipping\App\Contracts
 */
interface ShippingMethodInterface
{
    /**
     * Calculate shipping cost
     * 
     * @param array $cartItems Cart items
     * @param array $address Shipping address
     * @return int Shipping cost in smallest unit
     */
    public function calculate(array $cartItems, array $address): int;

    /**
     * Get estimated delivery time (in days)
     * 
     * @param array $address Shipping address
     * @return int Estimated delivery time in days
     */
    public function getEstimatedDeliveryTime(array $address): int;

    /**
     * Get method name
     * 
     * @return string
     */
    public function getName(): string;

    /**
     * Get method display name
     * 
     * @return string
     */
    public function getDisplayName(): string;

    /**
     * Check if method is available for address
     * 
     * @param array $address Shipping address
     * @return bool
     */
    public function isAvailable(array $address): bool;
}
