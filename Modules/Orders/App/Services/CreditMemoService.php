<?php

namespace Modules\Orders\App\Services;

use Illuminate\Support\Facades\DB;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Orders\App\Models\CreditMemo;
use Modules\Orders\App\Models\CreditMemoItem;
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
     * Limit: return_to_stock ? qty_shipped - qty_credited : qty_ordered - qty_credited
     *
     * @param array<int, int> $items [order_item_id => qty]
     * @param bool $returnToStock Whether to return stock to warehouse on issue
     * @param int|null $warehouseId Required when return_to_stock=true
     * @param int $discountTotal Default 0
     * @param int $shippingRefund Default 0
     * @throws \InvalidArgumentException when qty would exceed refundable
     */
    public function createCreditMemo(
        Order $order,
        array $items,
        bool $returnToStock = true,
        ?int $warehouseId = null,
        int $discountTotal = 0,
        int $shippingRefund = 0
    ): CreditMemo {
        $order->load('items');

        foreach ($items as $orderItemId => $qty) {
            if ($qty <= 0) {
                continue;
            }
            $item = $order->items->firstWhere('id', $orderItemId);
            if (!$item) {
                throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
            }
            $maxAllowed = $returnToStock
                ? ($item->qty_shipped ?? 0) - ($item->qty_credited ?? 0)
                : (($item->qty_ordered ?: $item->quantity) - ($item->qty_credited ?? 0));
            if ($qty > $maxAllowed) {
                throw new \InvalidArgumentException(
                    "Cannot credit {$qty} for item {$orderItemId}: max allowed is {$maxAllowed}."
                );
            }
        }

        return DB::transaction(function () use ($order, $items, $returnToStock, $warehouseId, $discountTotal, $shippingRefund) {
            $number = $this->generateCreditMemoNumber($order);
            $currency = $order->currency ?? $order->store?->currency ?? 'RSD';

            $creditMemo = CreditMemo::create([
                'order_id' => $order->id,
                'number' => $number,
                'status' => CreditMemo::STATUS_DRAFT,
                'subtotal' => 0,
                'total_vat' => 0,
                'discount_total' => $discountTotal,
                'shipping_refund' => $shippingRefund,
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

            $grandTotal = max(0, $subtotal - $discountTotal + $shippingRefund);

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

        if ($creditMemo->return_to_stock && !empty($items)) {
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
            } else {
                foreach ($creditMemo->items as $cmItem) {
                    $orderItem = $cmItem->orderItem;
                    if ($orderItem) {
                        $orderItem->increment('qty_credited', $cmItem->qty);
                    }
                }
            }
        } else {
            foreach ($creditMemo->items as $cmItem) {
                $orderItem = $cmItem->orderItem;
                if ($orderItem) {
                    $orderItem->increment('qty_credited', $cmItem->qty);
                }
            }
        }

        $creditMemo->update([
            'status' => CreditMemo::STATUS_ISSUED,
            'issued_at' => now(),
        ]);

        $this->orderService->recordAction($creditMemo->order, 'credit_memo_issued', "Credit Memo {$creditMemo->number} issued.", ['credit_memo_id' => $creditMemo->id]);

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

        if ($creditMemo->return_to_stock && !empty($items)) {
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
        } else {
            foreach ($creditMemo->items as $cmItem) {
                $orderItem = $cmItem->orderItem;
                if ($orderItem) {
                    $orderItem->decrement('qty_credited', $cmItem->qty);
                }
            }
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
        $storeId = $order->store_id ?? 0;
        $year = date('Y');
        $last = CreditMemo::query()
            ->whereHas('order', fn ($q) => $q->where('store_id', $order->store_id))
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->value('number');
        $seq = 1;
        if ($last && preg_match('/CM-\d+-' . $year . '-(\d+)/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }
        return 'CM-' . $storeId . '-' . $year . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
