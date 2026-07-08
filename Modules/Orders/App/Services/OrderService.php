<?php

namespace Modules\Orders\App\Services;

use App\Events\Orders\OrderCancelled;
use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderStatusChanged;
use App\Services\Core\MoneyService;
use Illuminate\Support\Facades\Request;
use Modules\Customer\App\Services\CustomerService;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Orders\App\Models\OrderStatusHistory;

/**
 * OrderService - Order management i status transitions
 *
 * ARHITEKTONSKI PRINCIPI:
 * - Order management i status transitions
 * - Integracija sa MoneyService za totals
 * - Emituje evente: OrderPlaced, OrderStatusChanged, OrderCancelled
 */
class OrderService
{
    /**
     * MoneyService instance
     */
    protected MoneyService $moneyService;

    protected ?CustomerService $customerService;

    /**
     * OrderService constructor
     */
    public function __construct(MoneyService $moneyService, ?CustomerService $customerService = null)
    {
        $this->moneyService = $moneyService;
        $this->customerService = $customerService ?? (class_exists(CustomerService::class) ? app(CustomerService::class) : null);
    }

    /**
     * Create order from checkout data
     *
     * @param  array  $data  Order data (customer, addresses, items, totals)
     */
    public function create(array $data): Order
    {
        $customerId = null;
        if ($this->customerService && ! empty($data['customer']) && is_array($data['customer'])) {
            try {
                $customer = $this->customerService->findOrCreateFromCheckoutData(
                    $data['customer'],
                    $data['store_id'] ?? null
                );
                $customerId = $customer->id;
            } catch (\Throwable $e) {
                // Continue without customer_id if Customer module fails
            }
        }

        $order = Order::create([
            'store_id' => $data['store_id'] ?? null,
            'customer_id' => $customerId,
            'order_number' => $this->generateOrderNumber(),
            'status' => Order::STATUS_PENDING,
            'customer' => $data['customer'],
            'billing_address' => $data['billing_address'],
            'shipping_address' => $data['shipping_address'] ?? null,
            'subtotal' => $data['subtotal'],
            'total_vat' => $data['total_vat'],
            'total' => $data['total'],
            'shipping_cost' => $data['shipping_cost'] ?? 0,
            'currency' => $data['currency'] ?? 'RSD',
            'payment_method' => $data['payment_method'] ?? null,
            'payment_status' => 'pending',
            'shipment_status' => null,
            'placed_at' => now(),
            'paid_at' => null,
            'delivered_at' => null,
            'shipping_method' => $data['shipping_method'] ?? null,
            'source' => $data['source'] ?? 'web',
        ]);

        \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\ShareAdminPendingQuestionsCount::NEW_ORDERS_CACHE_KEY);

        foreach ($data['items'] as $item) {
            $qty = $item['quantity'] ?? 0;
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'product_variant_id' => $item['product_variant_id'] ?? null,
                'product_name' => $item['product_name'] ?? 'Product',
                'product_sku' => $item['product_sku'] ?? null,
                'quantity' => $qty,
                'qty_ordered' => $qty,
                'qty_invoiced' => 0,
                'qty_shipped' => 0,
                'qty_refunded' => 0,
                'price' => $item['price'],
                'vat_rate' => $item['vat_rate'] ?? 0,
                'vat_amount' => $this->moneyService->calculateVat(
                    $this->moneyService->multiply($item['price'], $qty),
                    $item['vat_rate'] ?? 0
                ),
                'total' => $this->moneyService->multiply($item['price'], $qty),
            ]);
        }

        event(new OrderPlaced($order->id));

        return $order;
    }

    /**
     * Add a note to order history (e.g. support comment). Public for use from controller.
     */
    public function addNoteToHistory(Order $order, string $note): void
    {
        $this->recordStatusHistory($order, 'note', null, null, $note);
    }

    /**
     * Record a custom action in order history (e.g. credit_memo_issued, rma_received, payment_refunded).
     */
    public function recordAction(Order $order, string $action, ?string $note = null, ?array $meta = null): void
    {
        $this->recordStatusHistory($order, $action, null, null, $note, $meta);
    }

    /**
     * Record status change in order_status_histories (audit log).
     */
    protected function recordStatusHistory(
        Order $order,
        string $action,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?string $note = null,
        ?array $meta = null
    ): void {
        $user = auth()->user();
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'actor_id' => $user?->getKey(),
            'actor_type' => $user ? get_class($user) : null,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'ip' => Request::ip(),
            'meta' => $meta,
        ]);
    }

    /**
     * Update order status (with audit log and optional paid_at/delivered_at).
     *
     * @param  Order  $order  Order instance
     * @param  string  $newStatus  New status
     * @param  string|null  $note  Optional note for history
     */
    public function updateStatus(Order $order, string $newStatus, ?string $note = null): Order
    {
        $oldStatus = $order->status;
        if ($oldStatus === $newStatus) {
            return $order;
        }

        $this->recordStatusHistory($order, 'status_change', $oldStatus, $newStatus, $note);

        $update = ['status' => $newStatus];
        if ($newStatus === Order::STATUS_DELIVERED && ! $order->delivered_at) {
            $update['delivered_at'] = now();
        }
        $order->update($update);

        \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\ShareAdminPendingQuestionsCount::NEW_ORDERS_CACHE_KEY);

        event(new OrderStatusChanged($order->id, $oldStatus, $newStatus, $note));

        return $order;
    }

    /**
     * Recalculate order totals from items and shipping cost.
     */
    public function recalculateTotals(Order $order): Order
    {
        $order->load('items');
        $subtotal = 0;
        $totalVat = 0;
        foreach ($order->items as $item) {
            $subtotal += $item->total;
            $totalVat += $item->vat_amount;
        }
        $shippingCost = $order->shipping_cost ?? 0;
        $order->update([
            'subtotal' => $subtotal,
            'total_vat' => $totalVat,
            'total' => $subtotal + $shippingCost,
        ]);

        return $order;
    }

    /**
     * Cancel order
     *
     * @param  Order  $order  Order instance
     * @param  string|null  $reason  Reason for cancellation
     */
    public function cancel(Order $order, ?string $reason = null): Order
    {
        if (! $order->canBeCancelled()) {
            throw new \Exception('Order cannot be cancelled');
        }

        $oldStatus = $order->status;
        $this->recordStatusHistory($order, 'cancelled', $oldStatus, Order::STATUS_CANCELLED, $reason);
        $order->update(['status' => Order::STATUS_CANCELLED]);

        \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\ShareAdminPendingQuestionsCount::NEW_ORDERS_CACHE_KEY);

        event(new OrderCancelled($order->id, $reason));

        return $order;
    }

    /**
     * Mark order as paid (e.g. COD received).
     * Also creates a Payment record if none exists (for Payment tab).
     */
    public function markAsPaid(Order $order, ?string $note = null): Order
    {
        $paidAt = $order->paid_at ?? now();
        $order->update([
            'payment_status' => 'paid',
            'paid_at' => $paidAt,
        ]);
        if ($note) {
            $this->addNoteToHistory($order, $note);
        }
        // Create Payment record if none exists (so Payment tab shows the transaction)
        if (class_exists(\Modules\Payments\App\Models\Payment::class) && $order->payments()->count() === 0) {
            \Modules\Payments\App\Models\Payment::create([
                'order_id' => $order->id,
                'gateway' => $order->payment_method ?: 'cash_on_delivery',
                'status' => \Modules\Payments\App\Models\Payment::STATUS_PAID,
                'amount' => (int) $order->total,
                'currency' => $order->currency ?? 'RSD',
                'transaction_id' => null,
                'paid_at' => $paidAt,
            ]);
        }

        return $order;
    }

    /**
     * Put order on hold.
     */
    public function hold(Order $order, ?string $note = null): Order
    {
        $order->update(['on_hold' => true]);
        if ($note) {
            $this->addNoteToHistory($order, $note);
        }

        return $order;
    }

    /**
     * Release order from hold.
     */
    public function unhold(Order $order, ?string $note = null): Order
    {
        $order->update(['on_hold' => false]);
        if ($note) {
            $this->addNoteToHistory($order, $note);
        }

        return $order;
    }

    /**
     * Move order to archive.
     */
    public function moveToArchive(Order $order, ?string $note = null): Order
    {
        $order->update(['archived_at' => now()]);
        if ($note) {
            $this->addNoteToHistory($order, $note);
        }

        return $order;
    }

    /**
     * Restore order from archive.
     */
    public function restoreFromArchive(Order $order): Order
    {
        $order->update(['archived_at' => null]);

        return $order;
    }

    /**
     * Generate unique order number (sequential: OR-00001, OR-00002, ...)
     */
    protected function generateOrderNumber(): string
    {
        $last = Order::query()->orderByDesc('id')->value('order_number');
        $seq = 1;
        if ($last && preg_match('/^OR-(\d+)$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return 'OR-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
