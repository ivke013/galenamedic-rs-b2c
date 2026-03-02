<?php

namespace Modules\Inventory\App\Listeners;

use Illuminate\Support\Facades\DB;
use Modules\Inventory\App\Events\StockDecremented;
use Modules\Inventory\App\Models\InventoryReplenishmentOrder;
use Modules\Inventory\App\Models\InventoryReplenishmentOrderItem;

class AutoReplenishOnStockLow
{
    /**
     * Handle the event. When stock drops below reorder point, create or add to draft replenishment.
     * Sets supplier_id when all items share the same supplier; otherwise leaves empty.
     */
    public function handle(StockDecremented $event): void
    {
        $stock = $event->stock->fresh();

        if (!$stock || $stock->reorder_point <= 0 || $stock->on_hand > $stock->reorder_point) {
            return;
        }

        $warehouseId = $stock->warehouse_id;
        $qty = $stock->reorder_point;

        DB::transaction(function () use ($stock, $warehouseId, $qty) {
            $order = InventoryReplenishmentOrder::query()
                ->where('warehouse_id', $warehouseId)
                ->where('status', InventoryReplenishmentOrder::STATUS_DRAFT)
                ->where('source', InventoryReplenishmentOrder::SOURCE_AUTO)
                ->first();

            $existingItem = null;
            if ($order) {
                $existingItem = $order->items()
                    ->where('product_id', $stock->product_id)
                    ->where(function ($q) use ($stock) {
                        if ($stock->product_variant_id) {
                            $q->where('product_variant_id', $stock->product_variant_id);
                        } else {
                            $q->whereNull('product_variant_id');
                        }
                    })
                    ->first();
            }

            if ($existingItem) {
                $minNeeded = max(1, $stock->reorder_point - $stock->on_hand);
                $oldQty = (int) $existingItem->qty;
                if ($minNeeded > $oldQty) {
                    $existingItem->update(['qty' => $minNeeded]);
                    $stock->increment('incoming', $minNeeded - $oldQty);
                }
                return;
            }

            if (!$order) {
                $supplierId = $stock->product?->supplier_id;
                $order = InventoryReplenishmentOrder::create([
                    'warehouse_id' => $warehouseId,
                    'supplier_id' => $supplierId,
                    'status' => InventoryReplenishmentOrder::STATUS_DRAFT,
                    'source' => InventoryReplenishmentOrder::SOURCE_AUTO,
                    'notes' => 'Auto-generated (below reorder point)',
                    'created_by' => null,
                ]);
            } else {
                $this->updateOrderSupplierFromItems($order);
            }

            InventoryReplenishmentOrderItem::create([
                'replenishment_order_id' => $order->id,
                'product_id' => $stock->product_id,
                'product_variant_id' => $stock->product_variant_id,
                'sku' => $stock->sku,
                'qty' => $qty,
                'reorder_point_at_creation' => $stock->reorder_point,
                'on_hand_at_creation' => $stock->on_hand,
            ]);

            $stock->increment('incoming', $qty);

            $order->load('items');
            $this->updateOrderSupplierFromItems($order);
        });
    }

    protected function updateOrderSupplierFromItems(InventoryReplenishmentOrder $order): void
    {
        $order->load('items.product');
        $supplierIds = $order->items
            ->map(fn ($i) => $i->product?->supplier_id)
            ->filter()
            ->unique()
            ->values();
        $supplierId = $supplierIds->count() === 1 ? $supplierIds->first() : null;
        $order->update(['supplier_id' => $supplierId]);
    }
}
