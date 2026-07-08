<?php

namespace Modules\Orders\App\Services;

use Illuminate\Support\Facades\DB;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Orders\App\Jobs\SendCreditMemoRefundEmail;
use Modules\Orders\App\Models\CreditMemo;
use Modules\Orders\App\Models\CreditMemoItem;
use Modules\Orders\App\Models\Invoice;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;

class CreditMemoService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected OrderService $orderService
    ) {}

    /**
     * Create credit memo (draft) for order with given items.
     * Magento-style: max = qty_invoiced - qty_credited. When return_to_stock, also limit by qty_shipped.
     * Formula: grand_total = subtotal - discount_total + shipping_refund + adjustment_refund - adjustment_fee
     *
     * @param  array<int, int>  $items  [order_item_id => qty]
     * @param  bool  $returnToStock  Whether to return stock to warehouse on issue
     * @param  int|null  $warehouseId  Required when return_to_stock=true
     * @param  int  $discountTotal  Default 0
     * @param  int  $shippingRefund  Default 0
     * @param  int  $adjustmentRefund  Default 0
     * @param  int  $adjustmentFee  Default 0
     * @param  string|null  $comment  Optional comment
     * @param  string|null  $refundMethod  online|offline|store_credit
     * @param  bool  $sendEmail  Whether to send notification on issue
     * @param  int|null  $rmaReturnId  Optional RMA this credit memo is created from
     *
     * @throws \InvalidArgumentException when validation fails
     */
    public function createCreditMemo(
        Order $order,
        array $items,
        bool $returnToStock = true,
        ?int $warehouseId = null,
        int $discountTotal = 0,
        int $shippingRefund = 0,
        int $adjustmentRefund = 0,
        int $adjustmentFee = 0,
        ?string $comment = null,
        ?string $refundMethod = null,
        bool $sendEmail = false,
        ?int $rmaReturnId = null
    ): CreditMemo {
        $order->load('items');

        // Refund (credit memo) can only exist after invoice: Order → Invoice → Credit Memo
        $hasIssuedInvoice = $order->invoices()->where('status', Invoice::STATUS_ISSUED)->exists();
        if (! $hasIssuedInvoice) {
            throw new \InvalidArgumentException(
                __('orders::orders.credit_memo_requires_invoice')
            );
        }

        foreach ($items as $orderItemId => $qty) {
            if ($qty <= 0) {
                continue;
            }
            $item = $order->items->firstWhere('id', $orderItemId);
            if (! $item) {
                throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
            }
            $qtyInvoiced = $item->qty_invoiced ?? 0;
            $qtyCredited = $item->qty_credited ?? 0;
            $qtyShipped = $item->qty_shipped ?? 0;
            $baseMax = max(0, $qtyInvoiced - $qtyCredited);
            $maxAllowed = $returnToStock
                ? min($baseMax, $qtyShipped)
                : $baseMax;
            if ($qty > $maxAllowed) {
                throw new \InvalidArgumentException(
                    "Cannot credit {$qty} for item {$orderItemId}: max allowed is {$maxAllowed}."
                );
            }
        }

        // shipping_refund ≤ (shipping_paid - shipping_refunded)
        $shippingPaid = (int) ($order->shipping_cost ?? 0);
        $shippingRefunded = (int) $order->creditMemos()
            ->where('status', CreditMemo::STATUS_ISSUED)
            ->sum('shipping_refund');
        $maxShippingRefund = max(0, $shippingPaid - $shippingRefunded);
        if ($shippingRefund > $maxShippingRefund) {
            throw new \InvalidArgumentException(
                __('orders::orders.shipping_refund_exceeds', [
                    'max' => number_format($maxShippingRefund / 100, 2, ',', ''),
                    'currency' => $order->currency ?? 'RSD',
                ], 'Refund isporuke ne može preći '.number_format($maxShippingRefund / 100, 2).'.')
            );
        }

        return DB::transaction(function () use ($order, $items, $returnToStock, $warehouseId, $discountTotal, $shippingRefund, $adjustmentRefund, $adjustmentFee, $comment, $refundMethod, $sendEmail, $rmaReturnId) {
            $number = $this->generateCreditMemoNumber($order);
            $currency = $order->currency ?? $order->store?->currency ?? 'RSD';

            $creditMemo = CreditMemo::create([
                'order_id' => $order->id,
                'rma_return_id' => $rmaReturnId,
                'number' => $number,
                'status' => CreditMemo::STATUS_DRAFT,
                'subtotal' => 0,
                'total_vat' => 0,
                'discount_total' => $discountTotal,
                'shipping_refund' => $shippingRefund,
                'adjustment_refund' => $adjustmentRefund,
                'adjustment_fee' => $adjustmentFee,
                'comment' => $comment,
                'refund_method' => $refundMethod,
                'send_email' => $sendEmail,
                'total' => 0,
                'currency' => $currency,
                'return_to_stock' => $returnToStock,
                'warehouse_id' => $warehouseId,
            ]);

            $subtotal = 0;
            foreach ($items as $orderItemId => $qty) {
                if ($qty <= 0) {
                    continue;
                }
                $orderItem = OrderItem::findOrFail($orderItemId);
                if ($orderItem->order_id !== $order->id) {
                    throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
                }
                $price = $orderItem->price;
                $lineTotal = $price * $qty;

                CreditMemoItem::create([
                    'credit_memo_id' => $creditMemo->id,
                    'order_item_id' => $orderItem->id,
                    'qty' => $qty,
                    'price' => $price,
                    'vat_amount' => 0,
                    'total' => $lineTotal,
                ]);

                $subtotal += $lineTotal;
            }

            $grandTotal = max(0, $subtotal - $discountTotal + $shippingRefund + $adjustmentRefund - $adjustmentFee);

            // grand_refund ≤ (order_total - order_refunded_total)
            $orderTotal = (int) ($order->total ?? 0);
            $orderRefunded = (int) $order->creditMemos()
                ->where('status', CreditMemo::STATUS_ISSUED)
                ->sum('total');
            $paymentRefunded = (int) $order->payments()
                ->where('status', \Modules\Payments\App\Models\Payment::STATUS_REFUNDED)
                ->sum('amount');
            $maxRefundable = max(0, $orderTotal - $orderRefunded - $paymentRefunded);
            if ($grandTotal > $maxRefundable) {
                throw new \InvalidArgumentException(
                    __('orders::orders.refund_exceeds_paid', [
                        'max' => number_format($maxRefundable / 100, 2, ',', ''),
                        'currency' => $order->currency ?? 'RSD',
                    ], 'Ukupan refund ne može preći plaćeni iznos. Maks: '.number_format($maxRefundable / 100, 2).'.')
                );
            }

            $creditMemo->update([
                'subtotal' => $subtotal,
                'total_vat' => 0,
                'total' => $grandTotal,
            ]);

            return $creditMemo->fresh(['items']);
        });
    }

    /**
     * Issue credit memo: optionally return stock, update qty_credited.
     */
    public function issue(CreditMemo $creditMemo): CreditMemo
    {
        if ($creditMemo->status === CreditMemo::STATUS_ISSUED) {
            return $creditMemo;
        }

        $creditMemo->load(['items.orderItem', 'order', 'warehouse']);

        $items = [];
        foreach ($creditMemo->items as $cmItem) {
            $items[$cmItem->order_item_id] = $cmItem->qty;
        }

        if ($creditMemo->return_to_stock && ! empty($items)) {
            $warehouseId = $creditMemo->warehouse_id ?? $creditMemo->order->store?->default_warehouse_id;
            if ($warehouseId) {
                $this->inventoryService->returnStockForOrderItems(
                    $creditMemo->order,
                    $items,
                    CreditMemo::class,
                    $creditMemo->id,
                    auth()->id(),
                    $warehouseId
                );
            }
            foreach ($creditMemo->items as $cmItem) {
                $orderItem = $cmItem->orderItem;
                if ($orderItem) {
                    $orderItem->increment('qty_credited', $cmItem->qty);
                    $orderItem->increment('qty_refunded', $cmItem->qty);
                }
            }
        } else {
            foreach ($creditMemo->items as $cmItem) {
                $orderItem = $cmItem->orderItem;
                if ($orderItem) {
                    $orderItem->increment('qty_credited', $cmItem->qty);
                    $orderItem->increment('qty_refunded', $cmItem->qty);
                }
            }
        }

        $creditMemo->update([
            'status' => CreditMemo::STATUS_ISSUED,
            'issued_at' => now(),
        ]);

        if ($creditMemo->rma_return_id) {
            \Modules\Rma\App\Models\RmaReturn::where('id', $creditMemo->rma_return_id)->update([
                'credit_memo_id' => $creditMemo->id,
                'status' => \Modules\Rma\App\Models\RmaReturn::STATUS_CLOSED,
            ]);
        }

        if ($creditMemo->refund_method === CreditMemo::REFUND_METHOD_STORE_CREDIT && $creditMemo->order->customer_id) {
            $customer = \Modules\Customer\App\Models\Customer::find($creditMemo->order->customer_id);
            if ($customer) {
                $customer->increment('store_credit_balance', (int) $creditMemo->total);
            }
        }

        $this->orderService->recordAction($creditMemo->order, 'credit_memo_issued', "Credit Memo {$creditMemo->number} issued.", ['credit_memo_id' => $creditMemo->id]);

        if ($creditMemo->send_email ?? false) {
            SendCreditMemoRefundEmail::dispatch($creditMemo);
        }

        return $creditMemo->fresh(['items']);
    }

    /**
     * Void issued credit memo: reverse inventory (if return_to_stock), decrement qty_credited.
     */
    public function void(CreditMemo $creditMemo): CreditMemo
    {
        if ($creditMemo->status !== CreditMemo::STATUS_ISSUED) {
            throw new \InvalidArgumentException('Only issued credit memos can be voided.');
        }

        $creditMemo->load(['items.orderItem', 'order', 'warehouse']);

        $items = [];
        foreach ($creditMemo->items as $cmItem) {
            $items[$cmItem->order_item_id] = $cmItem->qty;
        }

        if ($creditMemo->return_to_stock && ! empty($items)) {
            $warehouseId = $creditMemo->warehouse_id ?? $creditMemo->order->store?->default_warehouse_id;
            if ($warehouseId) {
                $this->inventoryService->takeStockForOrderItems(
                    $creditMemo->order,
                    $items,
                    $warehouseId,
                    CreditMemo::class,
                    $creditMemo->id,
                    auth()->id()
                );
            }
        }
        foreach ($creditMemo->items as $cmItem) {
            $orderItem = $cmItem->orderItem;
            if ($orderItem) {
                $orderItem->decrement('qty_credited', $cmItem->qty);
                $orderItem->decrement('qty_refunded', $cmItem->qty);
            }
        }

        if ($creditMemo->refund_method === CreditMemo::REFUND_METHOD_STORE_CREDIT && $creditMemo->order->customer_id) {
            $customer = \Modules\Customer\App\Models\Customer::find($creditMemo->order->customer_id);
            if ($customer) {
                $customer->decrement('store_credit_balance', min((int) $creditMemo->total, (int) $customer->store_credit_balance));
            }
        }

        if ($creditMemo->rma_return_id) {
            \Modules\Rma\App\Models\RmaReturn::where('id', $creditMemo->rma_return_id)->update([
                'credit_memo_id' => null,
                'status' => \Modules\Rma\App\Models\RmaReturn::STATUS_RECEIVED,
            ]);
        }

        $creditMemo->update([
            'status' => CreditMemo::STATUS_VOIDED,
            'voided_at' => now(),
        ]);

        $this->orderService->recordAction($creditMemo->order, 'credit_memo_voided', "Credit Memo {$creditMemo->number} voided.", ['credit_memo_id' => $creditMemo->id]);

        return $creditMemo->fresh(['items']);
    }

    protected function generateCreditMemoNumber(Order $order): string
    {
        $last = CreditMemo::query()->orderByDesc('id')->value('number');
        $seq = 1;
        if ($last && preg_match('/^CM-(\d+)$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return 'CM-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
