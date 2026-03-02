<?php

namespace Modules\Inventory\App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\App\Models\InventoryReplenishmentOrder;
use Modules\Inventory\App\Models\InventoryReplenishmentOrderItem;
use Modules\Inventory\App\Models\InventoryStock;

class AutoReplenishCommand extends Command
{
    protected $signature = 'inventory:auto-replenish {--warehouse= : Warehouse ID}';

    protected $description = 'Create replenishment orders for stocks below reorder point';

    public function handle(): int
    {
        $warehouseId = $this->option('warehouse');

        $query = InventoryStock::query()
            ->with(['warehouse.store', 'product', 'productVariant'])
            ->where('reorder_point', '>', 0)
            ->whereRaw('on_hand <= reorder_point');

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $stocks = $query->get();

        if ($stocks->isEmpty()) {
            $this->info('No stocks below reorder point.');
            return 0;
        }

        // Group by warehouse
        $byWarehouse = $stocks->groupBy('warehouse_id');

        $created = 0;

        foreach ($byWarehouse as $whId => $warehouseStocks) {
            $order = null;

            DB::transaction(function () use ($warehouseStocks, &$order, &$created) {
                $supplierIds = $warehouseStocks->map(fn ($s) => $s->product?->supplier_id)->filter()->unique()->values();
                $supplierId = $supplierIds->count() === 1 ? $supplierIds->first() : null;

                $order = InventoryReplenishmentOrder::create([
                    'warehouse_id' => $warehouseStocks->first()->warehouse_id,
                    'supplier_id' => $supplierId,
                    'status' => InventoryReplenishmentOrder::STATUS_DRAFT,
                    'source' => InventoryReplenishmentOrder::SOURCE_AUTO,
                    'notes' => 'Auto-generated (below reorder point)',
                    'created_by' => null,
                ]);

                foreach ($warehouseStocks as $stock) {
                    $qty = $stock->reorder_point; // Order reorder_point quantity to replenish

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
                }

                $order->load('items');
                $created++;
            });

            if ($order) {
                $this->line("Created replenishment #{$order->id} for warehouse {$order->warehouse?->name} with " . $order->items->count() . " item(s).");
            }
        }

        $this->info("Created {$created} replenishment order(s).");

        return 0;
    }
}
