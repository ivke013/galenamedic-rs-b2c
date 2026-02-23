<?php

namespace Modules\Orders\App\Services;

use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use App\Services\Core\MoneyService;
use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderStatusChanged;
use App\Events\Orders\OrderCancelled;

/**
 * OrderService - Order management i status transitions
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Order management i status transitions
 * - Integracija sa MoneyService za totals
 * - Emituje evente: OrderPlaced, OrderStatusChanged, OrderCancelled
 * 
 * @package Modules\Orders\App\Services
 */
class OrderService
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * OrderService constructor
     * 
     * @param MoneyService $moneyService
     */
    public function __construct(MoneyService $moneyService)
    {
        $this->moneyService = $moneyService;
    }

    /**
     * Create order from checkout data
     * 
     * @param array $data Order data (customer, addresses, items, totals)
     * @return Order
     */
    public function create(array $data): Order
    {
        $order = Order::create([
            'order_number' => $this->generateOrderNumber(),
            'status' => Order::STATUS_PENDING,
            'customer' => $data['customer'],
            'billing_address' => $data['billing_address'],
            'shipping_address' => $data['shipping_address'] ?? null,
            'subtotal' => $data['subtotal'],
            'total_vat' => $data['total_vat'],
            'total' => $data['total'],
            'shipping_cost' => $data['shipping_cost'] ?? 0,
            'payment_method' => $data['payment_method'] ?? null,
            'payment_status' => 'pending',
            'shipping_method' => $data['shipping_method'] ?? null,
        ]);

        // Create order items (snapshots)
        foreach ($data['items'] as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'product_variant_id' => $item['product_variant_id'] ?? null,
                'product_name' => $item['product_name'] ?? 'Product',
                'product_sku' => $item['product_sku'] ?? null,
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'vat_rate' => $item['vat_rate'] ?? 0,
                'vat_amount' => $this->moneyService->calculateVat(
                    $this->moneyService->multiply($item['price'], $item['quantity']),
                    $item['vat_rate'] ?? 0
                ),
                'total' => $this->moneyService->multiply($item['price'], $item['quantity']),
            ]);
        }

        event(new OrderPlaced($order->id));

        return $order;
    }

    /**
     * Update order status
     * 
     * @param Order $order Order instance
     * @param string $newStatus New status
     * @return Order
     */
    public function updateStatus(Order $order, string $newStatus): Order
    {
        $oldStatus = $order->status;
        $order->update(['status' => $newStatus]);

        event(new OrderStatusChanged($order->id, $oldStatus, $newStatus));

        return $order;
    }

    /**
     * Cancel order
     * 
     * @param Order $order Order instance
     * @param string|null $reason Reason for cancellation
     * @return Order
     */
    public function cancel(Order $order, ?string $reason = null): Order
    {
        if (!$order->canBeCancelled()) {
            throw new \Exception('Order cannot be cancelled');
        }

        $order->update(['status' => Order::STATUS_CANCELLED]);

        event(new OrderCancelled($order->id, $reason));

        return $order;
    }

    /**
     * Generate unique order number
     * 
     * @return string
     */
    protected function generateOrderNumber(): string
    {
        // TODO: Implement order number generation
        return 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}
