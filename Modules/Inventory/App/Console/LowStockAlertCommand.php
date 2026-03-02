<?php

namespace Modules\Inventory\App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Modules\Inventory\App\Models\InventoryStock;

class LowStockAlertCommand extends Command
{
    protected $signature = 'inventory:low-stock-alert {--warehouse= : Warehouse ID}';

    protected $description = 'Check for low stock items and optionally send email alert';

    public function handle(): int
    {
        $effectiveMin = 'COALESCE(NULLIF(inventory_stocks.min_qty, 0), products.min_qty, 0)';
        $query = InventoryStock::query()
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->whereRaw("({$effectiveMin}) > 0")
            ->whereRaw("inventory_stocks.on_hand <= ({$effectiveMin})")
            ->selectRaw("inventory_stocks.*, ({$effectiveMin}) as effective_min_qty")
            ->with(['warehouse.store', 'product', 'productVariant']);

        if ($this->option('warehouse')) {
            $query->where('inventory_stocks.warehouse_id', $this->option('warehouse'));
        }

        $items = $query->get();

        if ($items->isEmpty()) {
            $this->info('No low stock items.');
            return 0;
        }

        $this->table(
            ['SKU', 'Product', 'Warehouse', 'On Hand', 'Min'],
            $items->map(fn ($s) => [
                $s->sku ?? '-',
                is_array($s->product?->name ?? null) ? ($s->product->name['en'] ?? reset($s->product->name ?? [])) : ($s->product?->name ?? '-'),
                $s->warehouse?->name ?? '-',
                $s->on_hand,
                $s->effective_min_qty ?? $s->min_qty,
            ])
        );

        $this->warn($items->count() . ' low stock item(s) found.');

        return 0;
    }
}
