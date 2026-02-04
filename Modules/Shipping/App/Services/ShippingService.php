<?php

namespace Modules\Shipping\App\Services;

use Modules\Shipping\App\Contracts\ShippingMethodInterface;
use Modules\Shipping\App\Methods\FlatRate;
use Modules\Shipping\App\Methods\FreeShipping;
use Modules\Shipping\App\Methods\CourierApi;
use App\Services\Core\MoneyService;
use App\Events\Shipping\ShippingMethodSelected;
use App\Events\Shipping\ShippingCalculated;

/**
 * ShippingService - Shipping calculation i method selection
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Shipping method management (više metoda: FlatRate, FreeShipping, Courier API)
 * - Shipping calculation (cena, vreme dostave)
 * - ShippingMethod koncept - ekstenzibilan za nove metode
 * - Integracija sa MoneyService
 * - Emituje evente: ShippingMethodSelected, ShippingCalculated
 * 
 * @package Modules\Shipping\App\Services
 */
class ShippingService
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * Available shipping methods
     * 
     * @var array
     */
    protected array $methods = [];

    /**
     * ShippingService constructor
     * 
     * @param MoneyService $moneyService
     */
    public function __construct(MoneyService $moneyService)
    {
        $this->moneyService = $moneyService;
        $this->registerDefaultMethods();
    }

    /**
     * Register default shipping methods
     * 
     * @return void
     */
    protected function registerDefaultMethods(): void
    {
        $this->registerMethod(new FlatRate());
        $this->registerMethod(new FreeShipping());
        // TODO: Register CourierApi when configured
        // $this->registerMethod(new CourierApi(config('shipping.courier_api.endpoint'), config('shipping.courier_api.key')));
    }

    /**
     * Register shipping method
     * 
     * @param ShippingMethodInterface $method
     * @return void
     */
    public function registerMethod(ShippingMethodInterface $method): void
    {
        $this->methods[$method->getName()] = $method;
    }

    /**
     * Get available shipping methods for address
     * 
     * @param array $cartItems Cart items
     * @param array $address Shipping address
     * @return array Available methods with prices
     */
    public function getAvailableMethods(array $cartItems, array $address): array
    {
        $available = [];

        foreach ($this->methods as $method) {
            if ($method->isAvailable($address)) {
                $cost = $method->calculate($cartItems, $address);
                $estimatedDays = $method->getEstimatedDeliveryTime($address);

                $available[] = [
                    'name' => $method->getName(),
                    'display_name' => $method->getDisplayName(),
                    'cost' => $cost,
                    'formatted_cost' => $this->moneyService->format($cost),
                    'estimated_days' => $estimatedDays,
                ];
            }
        }

        return $available;
    }

    /**
     * Calculate shipping cost for method
     * 
     * @param string $methodName Method name
     * @param array $cartItems Cart items
     * @param array $address Shipping address
     * @return array Shipping calculation result
     */
    public function calculate(string $methodName, array $cartItems, array $address): array
    {
        if (!isset($this->methods[$methodName])) {
            throw new \Exception("Shipping method {$methodName} not found");
        }

        $method = $this->methods[$methodName];
        $cost = $method->calculate($cartItems, $address);
        $estimatedDays = $method->getEstimatedDeliveryTime($address);

        $result = [
            'method' => $methodName,
            'cost' => $cost,
            'formatted_cost' => $this->moneyService->format($cost),
            'estimated_days' => $estimatedDays,
        ];

        event(new ShippingCalculated($methodName, $cost, $address));

        return $result;
    }

    /**
     * Select shipping method
     * 
     * @param string $methodName Method name
     * @param array $cartItems Cart items
     * @param array $address Shipping address
     * @return array Selected method with calculation
     */
    public function selectMethod(string $methodName, array $cartItems, array $address): array
    {
        $calculation = $this->calculate($methodName, $cartItems, $address);

        event(new ShippingMethodSelected($methodName, $calculation['cost'], $address));

        return $calculation;
    }
}
