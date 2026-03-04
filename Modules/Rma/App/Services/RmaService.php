<?php

namespace Modules\Rma\App\Services;

use Illuminate\Support\Facades\DB;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Orders\App\Services\OrderService;
use Modules\Rma\App\Models\RmaReturn;
use Modules\Rma\App\Models\RmaReturnItem;

class RmaService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected OrderService $orderService
    ) {}

    /**
     * Create RMA for order with given items.
     *
     * @param array<int, int> $items [order_item_id => qty_requested]
     */
    public function createRma(Order $order, array $items, ?string $reason = null, ?string $note = null): RmaReturn
    {
        $order->load('items');

        foreach ($items as $orderItemId => $qty) {
            if ($qty <= 0) {
                continue;
            }
            $item = $order->items->firstWhere('id', $orderItemId);
            if (!$item) {
                throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
            }
            $maxAllowed = ($item->qty_shipped ?? 0) - ($item->qty_credited ?? 0);
            if ($qty > $maxAllowed) {
                throw new \InvalidArgumentException(
                    "Cannot request {$qty} for item {$orderItemId}: max allowed is {$maxAllowed}."
                );
            }
        }

        return DB::transaction(function () use ($order, $items, $reason, $note) {
            $number = $this->generateRmaNumber($order);
            $rma = RmaReturn::create([
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'number' => $number,
                'status' => RmaReturn::STATUS_PENDING,
                'reason' => $reason,
                'note' => $note,
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $orderItemId => $qty) {
                if ($qty <= 0) {
                    continue;
                }
                $orderItem = OrderItem::findOrFail($orderItemId);
                if ($orderItem->order_id !== $order->id) {
                    throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
                }
                RmaReturnItem::create([
                    'rma_return_id' => $rma->id,
                    'order_item_id' => $orderItem->id,
                    'qty_requested' => $qty,
                    'qty_received' => 0,
                ]);
            }

            return $rma->fresh(['items']);
        });
    }

    public function approve(RmaReturn $rma): RmaReturn
    {
        if ($rma->status !== RmaReturn::STATUS_PENDING) {
            return $rma;
        }
        $rma->update([
            'status' => RmaReturn::STATUS_APPROVED,
            'approved_at' => now(),
        ]);
        return $rma->fresh();
    }

    public function reject(RmaReturn $rma): RmaReturn
    {
        if ($rma->status !== RmaReturn::STATUS_PENDING) {
            return $rma;
        }
        $rma->update(['status' => RmaReturn::STATUS_REJECTED]);
        return $rma->fresh();
    }

    /**
     * Mark RMA as received, return stock, update qty_refunded.
     *
     * @param array<int, int> $qtyReceived [rma_return_item_id => qty_received]
     */
    public function markReceived(RmaReturn $rma, array $qtyReceived): RmaReturn
    {
        if ($rma->status !== RmaReturn::STATUS_APPROVED) {
            throw new \InvalidArgumentException('RMA must be approved before marking as received.');
        }

        $rma->load(['items.orderItem', 'order']);

        return DB::transaction(function () use ($rma, $qtyReceived) {
            $itemsToReturn = [];
            foreach ($rma->items as $rmaItem) {
                $qty = (int) ($qtyReceived[$rmaItem->id] ?? 0);
                $qty = min($qty, $rmaItem->qty_requested);
                $maxRefundable = ($rmaItem->orderItem->qty_shipped ?? 0) - ($rmaItem->orderItem->qty_credited ?? 0);
                $qty = min($qty, $maxRefundable);
                if ($qty > 0) {
                    $rmaItem->update(['qty_received' => $qty]);
                    $itemsToReturn[$rmaItem->order_item_id] = $qty;
                }
            }

            if (!empty($itemsToReturn)) {
                $this->inventoryService->returnStockForOrderItems(
                    $rma->order,
                    $itemsToReturn,
                    RmaReturn::class,
                    $rma->id,
                    auth()->id()
                );
            }

            $rma->update([
                'status' => RmaReturn::STATUS_RECEIVED,
                'received_at' => now(),
            ]);

            $this->orderService->recordAction($rma->order, 'rma_received', "RMA {$rma->number} marked as received.", ['rma_return_id' => $rma->id]);

            return $rma->fresh(['items']);
        });
    }

    protected function generateRmaNumber(Order $order): string
    {
        $storeId = $order->store_id ?? 0;
        $year = date('Y');
        $last = RmaReturn::query()
            ->whereHas('order', fn ($q) => $q->where('store_id', $order->store_id))
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->value('number');
        $seq = 1;
        if ($last && preg_match('/RMA-\d+-' . $year . '-(\d+)/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }
        return 'RMA-' . $storeId . '-' . $year . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
