<?php

namespace App\Events\Shipping;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ShippingMethodSelected Event
 * 
 * @package App\Events\Shipping
 */
class ShippingMethodSelected
{
    use Dispatchable, SerializesModels;

    /**
     * Method name
     * 
     * @var string
     */
    public string $methodName;

    /**
     * Shipping cost in smallest unit
     * 
     * @var int
     */
    public int $cost;

    /**
     * Shipping address
     * 
     * @var array
     */
    public array $address;

    /**
     * Create a new event instance.
     * 
     * @param string $methodName Method name
     * @param int $cost Shipping cost in smallest unit
     * @param array $address Shipping address
     */
    public function __construct(string $methodName, int $cost, array $address)
    {
        $this->methodName = $methodName;
        $this->cost = $cost;
        $this->address = $address;
    }
}
