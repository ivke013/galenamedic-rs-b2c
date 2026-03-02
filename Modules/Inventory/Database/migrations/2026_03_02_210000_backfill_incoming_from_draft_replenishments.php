<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Backfill incoming on inventory_stocks from existing draft replenishment orders.
     * Draft orders created before the incoming feature was implemented had incoming=0.
     */
    public function up(): void
    {
        $draftItems = DB::table('inventory_replenishment_order_items as items')
            ->join('inventory_replenishment_orders as orders', 'items.replenishment_order_id', '=', 'orders.id')
            ->where('orders.status', 'draft')
            ->select('orders.warehouse_id', 'items.product_id', 'items.product_variant_id', 'items.qty')
            ->get();

        foreach ($draftItems as $item) {
            $warehouseId = $item->warehouse_id;
            $productId = $item->product_id;
            $productVariantId = $item->product_variant_id;
            $qty = (int) $item->qty;

            $query = DB::table('inventory_stocks')
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId);

            if ($productVariantId === null) {
                $query->whereNull('product_variant_id');
            } else {
                $query->where('product_variant_id', $productVariantId);
            }

            $stock = $query->first();
            if ($stock) {
                DB::table('inventory_stocks')
                    ->where('id', $stock->id)
                    ->increment('incoming', $qty);
            }
        }
    }

    public function down(): void
    {
        // Cannot safely reverse - would need to decrement incoming for these items
        // but we don't know the original values. Leave as no-op.
    }
};
