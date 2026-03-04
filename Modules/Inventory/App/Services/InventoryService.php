<?php

namespace Modules\Inventory\App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\Inventory\App\Models\InventoryAdjustment;
use Modules\Inventory\App\Models\InventoryAdjustmentItem;
use Modules\Inventory\App\Models\InventoryMovement;
use Modules\Inventory\App\Models\InventoryReservation;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Events\StockDecremented;
use Modules\Inventory\App\Models\InventoryReplenishmentOrder;
use Modules\Inventory\App\Models\InventoryTransfer;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Orders\App\Models\Shipment;
use Modules\Orders\App\Models\ShipmentItem;
use Modules\Catalog\App\Models\Product;

class InventoryService
{
    /**
     * Reserve stock for order items. Skips virtual and downloadable products.
     * Uses store's default warehouse or first active warehouse for the store.
     */
    public function reserveStock(Order $order): void
    {
        $order->load(['items.product', 'store']);

        $warehouse = $this->resolveWarehouseForOrder($order);
        if (!$warehouse) {
            return;
        }

        DB::transaction(function () use ($order, $warehouse) {
            foreach ($order->items as $orderItem) {
                $this->reserveStockForOrderItem($orderItem, $warehouse->id);
            }
        });
    }

    /**
     * Release all reservations for an order.
     */
    public function releaseReservations(Order $order): void
    {
        $reservations = InventoryReservation::query()
            ->where('order_id', $order->id)
            ->where('status', InventoryReservation::STATUS_PENDING)
            ->with('inventoryStock')
            ->get();

        if ($reservations->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($reservations) {
            foreach ($reservations as $reservation) {
                $reservation->inventoryStock->decrement('reserved', $reservation->qty);
                $reservation->update(['status' => InventoryReservation::STATUS_RELEASED]);
            }
        });
    }

    /**
     * Consume reservations when shipment is shipped. Decrements on_hand and reserved, creates movement.
     */
    public function consumeReservations(Shipment $shipment): void
    {
        $shipment->load(['items.orderItem.order.store', 'order']);

        DB::transaction(function () use ($shipment) {
            foreach ($shipment->items as $shipmentItem) {
                $this->consumeReservationForShipmentItem($shipmentItem);
            }
        });
    }

    /**
     * Return stock (stub for future RMA module).
     */
    public function returnToStock(int $warehouseId, int $productId, ?int $productVariantId, int $qty, string $referenceType = null, ?int $referenceId = null, ?int $userId = null): void
    {
        $stock = $this->getOrCreateStock($warehouseId, $productId, $productVariantId);
        $stock->increment('on_hand', $qty);
        $this->recordMovement(
            $warehouseId,
            $productId,
            $productVariantId,
            $stock->sku,
            InventoryMovement::TYPE_RETURN,
            $qty,
            $referenceType,
            $referenceId,
            null,
            $userId
        );
    }

    /**
     * Return stock for a refunded order. For each order item where qty_shipped > qty_refunded,
     * returns that quantity to warehouse and increments OrderItem.qty_refunded.
     * Skips virtual and downloadable products.
     *
     * @param Order $order Order with loaded items, store, items.product
     * @param string|null $referenceType Reference type for movements (e.g. Payment::class)
     * @param int|null $referenceId Reference ID
     * @param int|null $userId User who performed the action
     */
    public function returnStockForRefundedOrder(Order $order, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null): void
    {
        $warehouse = $this->resolveWarehouseForOrder($order);
        if (!$warehouse) {
            return;
        }

        $order->loadMissing(['items.product', 'store']);

        DB::transaction(function () use ($order, $warehouse, $referenceType, $referenceId, $userId) {
            foreach ($order->items as $orderItem) {
                $product = $orderItem->product;
                if (!$product) {
                    continue;
                }
                if (in_array($product->type ?? '', [Product::TYPE_VIRTUAL, Product::TYPE_DOWNLOADABLE], true)) {
                    continue;
                }

                $qtyToReturn = $orderItem->qty_shipped - ($orderItem->qty_refunded ?? 0);
                if ($qtyToReturn <= 0) {
                    continue;
                }

                $this->returnToStock(
                    $warehouse->id,
                    $orderItem->product_id,
                    $orderItem->product_variant_id ?: null,
                    $qtyToReturn,
                    $referenceType ?? \Modules\Payments\App\Models\Payment::class,
                    $referenceId,
                    $userId
                );

                $orderItem->increment('qty_refunded', $qtyToReturn);
            }
        });
    }

    /**
     * Return stock for specific order items. Used by Credit Memo and RMA.
     * Increments qty_credited on OrderItem.
     *
     * @param Order $order Order with loaded items, store
     * @param array<int, int> $items [order_item_id => qty]
     * @param string|null $referenceType Reference type for movements
     * @param int|null $referenceId Reference ID
     * @param int|null $userId User who performed the action
     * @param int|null $warehouseId Optional warehouse; if null, uses resolveWarehouseForOrder
     */
    public function returnStockForOrderItems(Order $order, array $items, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?int $warehouseId = null): void
    {
        $warehouse = $warehouseId
            ? \Modules\Inventory\App\Models\Warehouse::find($warehouseId)
            : $this->resolveWarehouseForOrder($order);

        if (!$warehouse) {
            return;
        }

        $order->loadMissing(['items.product', 'store']);

        DB::transaction(function () use ($order, $warehouse, $items, $referenceType, $referenceId, $userId) {
            foreach ($items as $orderItemId => $qty) {
                if ($qty <= 0) {
                    continue;
                }
                $orderItem = $order->items->firstWhere('id', $orderItemId);
                if (!$orderItem) {
                    continue;
                }
                $product = $orderItem->product;
                if (!$product) {
                    continue;
                }
                if (in_array($product->type ?? '', [Product::TYPE_VIRTUAL, Product::TYPE_DOWNLOADABLE], true)) {
                    continue;
                }

                $maxReturn = $orderItem->qty_shipped - ($orderItem->qty_credited ?? 0);
                $qtyToReturn = min($qty, $maxReturn);
                if ($qtyToReturn <= 0) {
                    continue;
                }

                $this->returnToStock(
                    $warehouse->id,
                    $orderItem->product_id,
                    $orderItem->product_variant_id ?: null,
                    $qtyToReturn,
                    $referenceType,
                    $referenceId,
                    $userId
                );

                $orderItem->increment('qty_credited', $qtyToReturn);
            }
        });
    }

    /**
     * Reverse stock return (e.g. when voiding a credit memo).
     * Decrements on_hand and decrements qty_credited on OrderItem.
     *
     * @param Order $order Order with loaded items, store
     * @param array<int, int> $items [order_item_id => qty]
     * @param int $warehouseId Warehouse from which to take stock
     * @param string|null $referenceType Reference type for movements
     * @param int|null $referenceId Reference ID
     * @param int|null $userId User who performed the action
     */
    public function takeStockForOrderItems(Order $order, array $items, int $warehouseId, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null): void
    {
        $order->loadMissing(['items.product', 'store']);

        DB::transaction(function () use ($order, $warehouseId, $items, $referenceType, $referenceId, $userId) {
            foreach ($items as $orderItemId => $qty) {
                if ($qty <= 0) {
                    continue;
                }
                $orderItem = $order->items->firstWhere('id', $orderItemId);
                if (!$orderItem) {
                    continue;
                }
                $product = $orderItem->product;
                if (!$product) {
                    continue;
                }
                if (in_array($product->type ?? '', [Product::TYPE_VIRTUAL, Product::TYPE_DOWNLOADABLE], true)) {
                    continue;
                }

                $maxTake = (int) ($orderItem->qty_credited ?? 0);
                $qtyToTake = min($qty, $maxTake);
                if ($qtyToTake <= 0) {
                    continue;
                }

                $stock = $this->getOrCreateStock(
                    $warehouseId,
                    $orderItem->product_id,
                    $orderItem->product_variant_id ?: null
                );
                $stock->decrement('on_hand', $qtyToTake);
                $this->recordMovement(
                    $warehouseId,
                    $orderItem->product_id,
                    $orderItem->product_variant_id ?: null,
                    $stock->sku,
                    'credit_memo_void',
                    -$qtyToTake,
                    $referenceType,
                    $referenceId,
                    null,
                    $userId
                );

                $orderItem->decrement('qty_credited', $qtyToTake);
            }
        });
    }

    /**
     * Apply adjustment: update on_hand for each item, create movements.
     */
    public function adjust(InventoryAdjustment $adjustment): void
    {
        if ($adjustment->status === InventoryAdjustment::STATUS_APPLIED) {
            return;
        }

        $adjustment->load('items');
        $warehouseId = $adjustment->warehouse_id;
        $userId = $adjustment->created_by;

        DB::transaction(function () use ($adjustment, $warehouseId, $userId) {
            foreach ($adjustment->items as $item) {
                $stock = $this->getOrCreateStock($warehouseId, $item->product_id, $item->product_variant_id);
                $qty = $item->type === InventoryAdjustmentItem::TYPE_ADD ? $item->qty : -$item->qty;
                $stock->increment('on_hand', $qty);
                if ($qty < 0) {
                    Event::dispatch(new StockDecremented($stock->fresh()));
                }
                $this->recordMovement(
                    $warehouseId,
                    $item->product_id,
                    $item->product_variant_id,
                    $item->sku ?? $stock->sku,
                    InventoryMovement::TYPE_ADJUSTMENT,
                    $qty,
                    InventoryAdjustment::class,
                    $adjustment->id,
                    ['type' => $item->type],
                    $userId
                );
            }
            $adjustment->update(['status' => InventoryAdjustment::STATUS_APPLIED, 'applied_at' => now()]);
        });
    }

    /**
     * Execute transfer between warehouses.
     */
    public function transfer(InventoryTransfer $transfer): void
    {
        if ($transfer->status === InventoryTransfer::STATUS_COMPLETED) {
            return;
        }

        $transfer->load('items');

        DB::transaction(function () use ($transfer) {
            foreach ($transfer->items as $item) {
                $fromStock = $this->getOrCreateStock($transfer->from_warehouse_id, $item->product_id, $item->product_variant_id);
                $toStock = $this->getOrCreateStock($transfer->to_warehouse_id, $item->product_id, $item->product_variant_id);

                $onHand = (int) $fromStock->on_hand;
                $qty = (int) $item->qty;
                if ($onHand < $qty) {
                    throw new \RuntimeException(
                        __('inventory::inventory.insufficient_stock_for_transfer', [
                            'sku' => $item->sku ?? '-',
                            'on_hand' => $onHand,
                            'required' => $qty,
                        ], "Insufficient stock for transfer: SKU {$item->sku} has {$onHand} on hand but transfer requires {$qty}.")
                    );
                }

                $fromStock->decrement('on_hand', $item->qty);
                Event::dispatch(new StockDecremented($fromStock->fresh()));
                $toStock->increment('on_hand', $item->qty);

                $this->recordMovement($transfer->from_warehouse_id, $item->product_id, $item->product_variant_id, $item->sku ?? $fromStock->sku, InventoryMovement::TYPE_TRANSFER_OUT, -$item->qty, InventoryTransfer::class, $transfer->id, null, $transfer->created_by);
                $this->recordMovement($transfer->to_warehouse_id, $item->product_id, $item->product_variant_id, $item->sku ?? $toStock->sku, InventoryMovement::TYPE_TRANSFER_IN, $item->qty, InventoryTransfer::class, $transfer->id, null, $transfer->created_by);
            }
            $transfer->update(['status' => InventoryTransfer::STATUS_COMPLETED, 'completed_at' => now()]);
        });
    }

    /**
     * Void a completed transfer: reverse stock movement (add back to from, subtract from to).
     */
    public function voidTransfer(InventoryTransfer $transfer): void
    {
        if ($transfer->status !== InventoryTransfer::STATUS_COMPLETED) {
            throw new \RuntimeException(__('inventory::inventory.transfer_cannot_void_not_completed'));
        }

        $transfer->load('items');

        DB::transaction(function () use ($transfer) {
            foreach ($transfer->items as $item) {
                $fromStock = $this->getOrCreateStock($transfer->from_warehouse_id, $item->product_id, $item->product_variant_id);
                $toStock = $this->getOrCreateStock($transfer->to_warehouse_id, $item->product_id, $item->product_variant_id);

                $toOnHand = (int) $toStock->on_hand;
                $qty = (int) $item->qty;
                if ($toOnHand < $qty) {
                    throw new \RuntimeException(
                        __('inventory::inventory.transfer_cannot_void_insufficient_stock', [
                            'sku' => $item->sku ?? '-',
                            'on_hand' => $toOnHand,
                            'required' => $qty,
                        ])
                    );
                }

                $fromStock->increment('on_hand', $item->qty);
                $toStock->decrement('on_hand', $item->qty);

                $this->recordMovement($transfer->from_warehouse_id, $item->product_id, $item->product_variant_id, $item->sku ?? $fromStock->sku, InventoryMovement::TYPE_RECEIPT, $item->qty, InventoryTransfer::class, $transfer->id, ['void' => true], $transfer->created_by);
                $this->recordMovement($transfer->to_warehouse_id, $item->product_id, $item->product_variant_id, $item->sku ?? $toStock->sku, InventoryMovement::TYPE_SALE, -$item->qty, InventoryTransfer::class, $transfer->id, ['void' => true], $transfer->created_by);
            }
            $transfer->update(['status' => InventoryTransfer::STATUS_CANCELLED]);
        });
    }

    /**
     * Void an applied adjustment: reverse stock movement for each item.
     */
    public function voidAdjustment(InventoryAdjustment $adjustment): void
    {
        if ($adjustment->status !== InventoryAdjustment::STATUS_APPLIED) {
            throw new \RuntimeException(__('inventory::inventory.adjustment_cannot_void_not_applied'));
        }

        $adjustment->load('items');
        $warehouseId = $adjustment->warehouse_id;
        $userId = auth()->id() ?? $adjustment->created_by;

        DB::transaction(function () use ($adjustment, $warehouseId, $userId) {
            foreach ($adjustment->items as $item) {
                $stock = $this->getOrCreateStock($warehouseId, $item->product_id, $item->product_variant_id);
                $qty = (int) $item->qty;

                if ($item->type === InventoryAdjustmentItem::TYPE_ADD) {
                    $reverseQty = -$qty;
                    $onHand = (int) $stock->on_hand;
                    if ($onHand < $qty) {
                        throw new \RuntimeException(
                            __('inventory::inventory.adjustment_cannot_void_insufficient_stock', [
                                'sku' => $item->sku ?? '-',
                                'on_hand' => $onHand,
                                'required' => $qty,
                            ])
                        );
                    }
                } else {
                    $reverseQty = $qty;
                }

                $stock->increment('on_hand', $reverseQty);
                if ($reverseQty < 0) {
                    Event::dispatch(new StockDecremented($stock->fresh()));
                }
                $this->recordMovement(
                    $warehouseId,
                    $item->product_id,
                    $item->product_variant_id,
                    $item->sku ?? $stock->sku,
                    InventoryMovement::TYPE_ADJUSTMENT,
                    $reverseQty,
                    InventoryAdjustment::class,
                    $adjustment->id,
                    ['type' => $item->type, 'void' => true],
                    $userId
                );
            }
            $adjustment->update(['status' => InventoryAdjustment::STATUS_VOIDED]);
        });
    }

    /**
     * Receive replenishment order: add on_hand for each item, create movements.
     * Supports partial receive: pass items array with id and received_qty per item.
     * If items empty, does full receive (backward compatible).
     */
    public function receiveReplenishment(InventoryReplenishmentOrder $order, array $itemsToReceive = []): void
    {
        if ($order->status === InventoryReplenishmentOrder::STATUS_RECEIVED) {
            return;
        }

        $order->load('items');
        $warehouseId = $order->warehouse_id;
        $userId = auth()->id();

        DB::transaction(function () use ($order, $warehouseId, $userId, $itemsToReceive) {
            $allReceived = true;
            $itemsMap = collect($itemsToReceive)->keyBy('id');

            foreach ($order->items as $item) {
                $receiveQty = 0;
                if (!empty($itemsToReceive) && isset($itemsMap[$item->id])) {
                    $receiveQty = max(0, (int) ($itemsMap[$item->id]['received_qty'] ?? 0));
                } else {
                    $receiveQty = max(0, $item->qty - ($item->received_qty ?? 0));
                }

                if ($receiveQty <= 0) {
                    if ($item->received_qty < $item->qty) {
                        $allReceived = false;
                    }
                    continue;
                }

                $maxReceive = $item->qty - ($item->received_qty ?? 0);
                $receiveQty = min($receiveQty, $maxReceive);

                $stock = $this->getOrCreateStock($warehouseId, $item->product_id, $item->product_variant_id);
                $stock->decrement('incoming', min($receiveQty, (int) $stock->incoming));
                $stock->increment('on_hand', $receiveQty);

                $item->increment('received_qty', $receiveQty);

                $this->recordMovement(
                    $warehouseId,
                    $item->product_id,
                    $item->product_variant_id,
                    $item->sku ?? $stock->sku,
                    InventoryMovement::TYPE_RECEIPT,
                    $receiveQty,
                    InventoryReplenishmentOrder::class,
                    $order->id,
                    ['replenishment' => true, 'item_id' => $item->id],
                    $userId
                );

                if ($item->fresh()->received_qty < $item->qty) {
                    $allReceived = false;
                }
            }

            $newStatus = $allReceived ? InventoryReplenishmentOrder::STATUS_RECEIVED : InventoryReplenishmentOrder::STATUS_PARTIALLY_RECEIVED;
            $order->update([
                'status' => $newStatus,
                'received_at' => $allReceived ? now() : $order->received_at,
            ]);
        });
    }

    /**
     * Get or create inventory stock row.
     */
    public function getOrCreateStock(int $warehouseId, int $productId, ?int $productVariantId = null): InventoryStock
    {
        $variantId = $productVariantId ?: null; // normalize empty to null for unique constraint

        $stock = InventoryStock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->where(function ($q) use ($variantId) {
                if ($variantId === null) {
                    $q->whereNull('product_variant_id');
                } else {
                    $q->where('product_variant_id', $variantId);
                }
            })
            ->first();

        if ($stock) {
            return $stock;
        }

        $product = Product::find($productId);
        $sku = $productVariantId
            ? \Modules\Catalog\App\Models\ProductVariant::find($productVariantId)?->sku
            : $product?->sku;

        return InventoryStock::create([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'product_variant_id' => $variantId,
            'sku' => $sku,
            'on_hand' => 0,
            'reserved' => 0,
            'incoming' => 0,
            'min_qty' => $product?->min_qty ?? 0,
            'reorder_point' => 0,
            'allow_backorder' => false,
        ]);
    }

    /**
     * Record inventory movement for audit.
     */
    public function recordMovement(
        int $warehouseId,
        int $productId,
        ?int $productVariantId,
        ?string $sku,
        string $type,
        int $qty,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?array $meta = null,
        ?int $userId = null
    ): InventoryMovement {
        return InventoryMovement::create([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'product_variant_id' => $productVariantId,
            'sku' => $sku,
            'type' => $type,
            'qty' => $qty,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'meta' => $meta,
            'user_id' => $userId,
            'created_at' => now(),
        ]);
    }

    protected function resolveWarehouseForOrder(Order $order): ?\Modules\Inventory\App\Models\Warehouse
    {
        $store = $order->store;
        if (!$store) {
            return null;
        }
        if ($store->default_warehouse_id) {
            return \Modules\Inventory\App\Models\Warehouse::find($store->default_warehouse_id);
        }
        return \Modules\Inventory\App\Models\Warehouse::query()
            ->where('store_id', $store->id)
            ->active()
            ->first();
    }

    protected function reserveStockForOrderItem(OrderItem $orderItem, int $warehouseId): void
    {
        $product = $orderItem->product;
        if (!$product) {
            return;
        }
        if (in_array($product->type ?? '', [Product::TYPE_VIRTUAL, Product::TYPE_DOWNLOADABLE], true)) {
            return;
        }

        $productId = $orderItem->product_id;
        $productVariantId = $orderItem->product_variant_id ?: null;
        $qty = $orderItem->qty_ordered > 0 ? $orderItem->qty_ordered : $orderItem->quantity;

        if ($qty <= 0) {
            return;
        }

        $stock = $this->getOrCreateStock($warehouseId, $productId, $productVariantId);

        InventoryReservation::create([
            'inventory_stock_id' => $stock->id,
            'order_id' => $orderItem->order_id,
            'order_item_id' => $orderItem->id,
            'qty' => $qty,
            'status' => InventoryReservation::STATUS_PENDING,
        ]);

        $stock->increment('reserved', $qty);
    }

    protected function consumeReservationForShipmentItem(ShipmentItem $shipmentItem): void
    {
        $orderItem = $shipmentItem->orderItem;
        if (!$orderItem) {
            return;
        }

        $reservations = InventoryReservation::query()
            ->where('order_item_id', $orderItem->id)
            ->where('status', InventoryReservation::STATUS_PENDING)
            ->with('inventoryStock')
            ->orderBy('id')
            ->get();

        $remaining = $shipmentItem->qty;

        foreach ($reservations as $reservation) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($reservation->qty, $remaining);

            $stock = $reservation->inventoryStock;
            $stock->decrement('on_hand', $take);
            $stock->decrement('reserved', $take);
            Event::dispatch(new StockDecremented($stock->fresh()));

            $this->recordMovement(
                $stock->warehouse_id,
                $stock->product_id,
                $stock->product_variant_id,
                $stock->sku,
                InventoryMovement::TYPE_SALE,
                -$take,
                \Modules\Orders\App\Models\Shipment::class,
                $shipmentItem->shipment_id,
                ['order_item_id' => $orderItem->id, 'shipment_item_id' => $shipmentItem->id],
                null
            );

            if ($take >= $reservation->qty) {
                $reservation->update(['status' => InventoryReservation::STATUS_CONSUMED]);
            } else {
                $reservation->decrement('qty', $take);
            }
            $remaining -= $take;
        }
    }
}
