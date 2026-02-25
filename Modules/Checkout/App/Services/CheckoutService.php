<?php

namespace Modules\Checkout\App\Services;

use Modules\Checkout\App\Models\Customer;
use Modules\Checkout\App\Models\Address;
use Modules\Cart\App\Services\CartService;
use App\Events\Checkout\CheckoutStarted;
use App\Events\Checkout\CheckoutCompleted;
use App\Events\Checkout\CheckoutFailed;

/**
 * CheckoutService - Checkout proces orchestration
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Orchestration checkout procesa
 * - Customer i Address snapshot koncept
 * - Integracija sa Cart, Payments, Shipping modulima
 * - Emituje evente: CheckoutStarted, CheckoutCompleted, CheckoutFailed
 * 
 * @package Modules\Checkout\App\Services
 */
class CheckoutService
{
    /**
     * CartService instance
     * 
     * @var CartService
     */
    protected CartService $cartService;

    /**
     * CheckoutService constructor
     * 
     * @param CartService $cartService
     */
    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    /**
     * Start checkout process
     * 
     * @param int|null $userId User ID (null for guest)
     * @return array Checkout data
     */
    public function start(?int $userId = null): array
    {
        $cart = $this->cartService->getCart();

        if (empty($cart)) {
            throw new \Exception('Cart is empty');
        }

        event(new CheckoutStarted($cart, $userId));

        return [
            'cart' => $cart,
            'subtotal' => $this->cartService->getSubtotal(),
            'total_vat' => $this->cartService->getTotalVat(),
            'total' => $this->cartService->getTotal(),
            'requires_shipping' => !$this->cartService->cartHasOnlyVirtualItems(),
        ];
    }

    /**
     * Process checkout
     * 
     * @param Customer $customer Customer data (snapshot)
     * @param Address $billingAddress Billing address (snapshot)
     * @param Address|null $shippingAddress Shipping address (snapshot, optional)
     * @return int Order ID
     */
    public function process(Customer $customer, Address $billingAddress, ?Address $shippingAddress = null): int
    {
        try {
            // TODO: Create order via Orders module
            // $order = OrderService::create([
            //     'customer' => $customer->toArray(),
            //     'billing_address' => $billingAddress->toArray(),
            //     'shipping_address' => $shippingAddress ? $shippingAddress->toArray() : null,
            //     'items' => $this->cartService->getCart(),
            //     'subtotal' => $this->cartService->getSubtotal(),
            //     'total_vat' => $this->cartService->getTotalVat(),
            //     'total' => $this->cartService->getTotal(),
            // ]);

            // Placeholder order ID
            $orderId = 1;

            event(new CheckoutCompleted($orderId));

            // Clear cart after successful checkout
            $this->cartService->clear();

            return $orderId;
        } catch (\Exception $e) {
            event(new CheckoutFailed($e->getMessage(), $this->cartService->getCart()));
            throw $e;
        }
    }
}
