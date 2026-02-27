<?php

namespace Modules\Checkout\App\Services;

use Modules\Checkout\App\Models\Customer;
use Modules\Checkout\App\Models\Address;
use Modules\Cart\App\Services\CartService;
use Modules\Orders\App\Services\OrderService;
use Modules\Orders\App\Models\Order;
use Modules\Catalog\App\Models\Product;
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
     * OrderService instance
     * 
     * @var OrderService
     */
    protected OrderService $orderService;

    /**
     * CheckoutService constructor
     * 
     * @param CartService $cartService
     * @param OrderService $orderService
     */
    public function __construct(CartService $cartService, OrderService $orderService)
    {
        $this->cartService = $cartService;
        $this->orderService = $orderService;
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
     * @return Order Created order
     */
    public function process(Customer $customer, Address $billingAddress, ?Address $shippingAddress = null): Order
    {
        try {
            $store = function_exists('currentStore') ? currentStore() : null;
            $storeId = $store?->id;

            $customerData = $customer->toArray();
            $name = $customerData['name'] ?? '';
            $firstName = $customerData['first_name'] ?? '';
            $lastName = $customerData['last_name'] ?? '';
            if (empty($firstName) && empty($lastName) && $name) {
                $parts = preg_split('/\s+/', trim($name), 2);
                $firstName = $parts[0] ?? '';
                $lastName = $parts[1] ?? '';
            }
            $customerSnapshot = [
                'email' => $customerData['email'] ?? '',
                'name' => $name ?: trim($firstName . ' ' . $lastName),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone' => $customerData['phone'] ?? '',
            ];
            if (!empty($customerData['user_id'])) {
                $customerSnapshot['user_id'] = $customerData['user_id'];
            }

            $billingData = $this->normalizeAddress($billingAddress->data);
            $shippingData = $shippingAddress ? $this->normalizeAddress($shippingAddress->data) : null;

            $cart = $this->cartService->getCart();
            $items = [];
            foreach ($cart as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $product = $productId ? Product::find($productId) : null;
                $qty = (int) ($item['quantity'] ?? 1);
                $price = (int) ($item['price'] ?? 0);
                $vatRate = (int) ($item['vat_rate'] ?? 0);
                $items[] = [
                    'product_id' => $productId,
                    'product_variant_id' => isset($item['product_variant_id']) ? (int) $item['product_variant_id'] : null,
                    'product_name' => $product ? ($product->getName() ?? $product->name ?? 'Product') : ('#' . $productId),
                    'product_sku' => $product?->sku,
                    'quantity' => $qty,
                    'price' => $price,
                    'vat_rate' => $vatRate,
                ];
            }

            $subtotal = $this->cartService->getSubtotal();
            $totalVat = $this->cartService->getTotalVat();
            $shippingCost = 0;

            $order = $this->orderService->create([
                'store_id' => $storeId,
                'customer' => $customerSnapshot,
                'billing_address' => $billingData,
                'shipping_address' => $shippingData,
                'items' => $items,
                'subtotal' => $subtotal,
                'total_vat' => $totalVat,
                'total' => $subtotal + $shippingCost,
                'shipping_cost' => $shippingCost,
                'currency' => $store?->currency ?? 'RSD',
                'payment_method' => null,
                'shipping_method' => null,
                'source' => 'web',
            ]);

            event(new CheckoutCompleted($order->id));

            $this->cartService->clear();

            return $order;
        } catch (\Exception $e) {
            event(new CheckoutFailed($e->getMessage(), $this->cartService->getCart()));
            throw $e;
        }
    }

    /**
     * Normalize address data to Order format.
     */
    protected function normalizeAddress(array $data): array
    {
        $street = trim((string) ($data['street'] ?? $data['address'] ?? ''));
        return [
            'name_prefix' => (string) ($data['name_prefix'] ?? ''),
            'first_name' => (string) ($data['first_name'] ?? ''),
            'middle_name' => (string) ($data['middle_name'] ?? ''),
            'last_name' => (string) ($data['last_name'] ?? ''),
            'name_suffix' => (string) ($data['name_suffix'] ?? ''),
            'company' => (string) ($data['company'] ?? ''),
            'street' => $street,
            'address' => $street,
            'city' => (string) ($data['city'] ?? ''),
            'postcode' => (string) ($data['zip'] ?? $data['postcode'] ?? ''),
            'zip' => (string) ($data['zip'] ?? $data['postcode'] ?? ''),
            'country' => (string) ($data['country'] ?? ''),
            'state' => (string) ($data['state'] ?? ''),
            'phone' => (string) ($data['phone'] ?? ''),
            'fax' => (string) ($data['fax'] ?? ''),
            'vat_number' => (string) ($data['vat_number'] ?? ''),
        ];
    }
}
