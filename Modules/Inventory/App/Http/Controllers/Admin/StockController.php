<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Catalog\App\Models\Product;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', InventoryStock::class);

        $query = InventoryStock::query()
            ->with(['warehouse.store', 'product', 'productVariant']);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('sku')) {
            $query->where('inventory_stocks.sku', 'like', '%' . $request->sku . '%');
        }
        if ($request->filled('product_name')) {
            $term = '%' . $request->product_name . '%';
            $query->whereHas('product', function ($q) use ($term) {
                $q->whereRaw('(name LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(name, "$.en")) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(name, "$.sr")) LIKE ?)', [$term, $term, $term]);
            });
        }
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('on_hand_min')) {
            $query->where('on_hand', '>=', (int) $request->on_hand_min);
        }
        if ($request->filled('on_hand_max')) {
            $query->where('on_hand', '<=', (int) $request->on_hand_max);
        }
        if ($request->filled('reorder_point_min')) {
            $query->where('reorder_point', '>=', (int) $request->reorder_point_min);
        }
        if ($request->filled('below_reorder') && $request->below_reorder) {
            $query->where('reorder_point', '>', 0)
                ->whereRaw('on_hand <= reorder_point');
        }
        if ($request->filled('in_stock')) {
            if ($request->in_stock === 'yes') {
                $query->where(function ($q) {
                    $q->whereRaw('(on_hand - COALESCE(reserved, 0)) > 0')
                        ->orWhere('allow_backorder', true);
                });
            } elseif ($request->in_stock === 'no') {
                $query->whereRaw('(on_hand - COALESCE(reserved, 0)) <= 0')
                    ->where('allow_backorder', false);
            }
        }
        if ($request->filled('low_stock')) {
            $query->join('products', 'inventory_stocks.product_id', '=', 'products.id');
            $effectiveMin = 'COALESCE(NULLIF(inventory_stocks.min_qty, 0), products.min_qty, 0)';
            $query->whereRaw("({$effectiveMin}) > 0");
            $query->whereRaw("inventory_stocks.on_hand <= ({$effectiveMin})");
            $query->select('inventory_stocks.*');
        }

        $stocks = $query->orderBy('inventory_stocks.sku')->paginate(20)->withQueryString();
        $warehouses = Warehouse::query()->with('store')->orderBy('name')->get();

        return view('inventory::admin.stock.index', [
            'stocks' => $stocks,
            'warehouses' => $warehouses,
            'filters' => $request->only(['warehouse_id', 'sku', 'product_name', 'product_id', 'on_hand_min', 'on_hand_max', 'reorder_point_min', 'below_reorder', 'in_stock', 'low_stock']),
        ]);
    }

    public function show(Product $product): View
    {
        $this->authorize('viewAny', InventoryStock::class);

        $stocks = InventoryStock::query()
            ->where('product_id', $product->id)
            ->with(['warehouse.store', 'product', 'productVariant'])
            ->orderBy('warehouse_id')
            ->get();

        return view('inventory::admin.stock.show', [
            'product' => $product,
            'stocks' => $stocks,
        ]);
    }

    public function updateReorderPoint(Request $request, InventoryStock $stock): RedirectResponse
    {
        $this->authorize('viewAny', InventoryStock::class);

        $request->validate([
            'reorder_point' => 'required|integer|min:0',
        ]);

        $stock->update(['reorder_point' => (int) $request->reorder_point]);

        return redirect()->back()->with('success', __('inventory::inventory.reorder_point_updated'));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', InventoryStock::class);

        $query = InventoryStock::query()->with(['warehouse', 'product', 'productVariant']);
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="inventory-stock-' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['SKU', 'Product', 'Warehouse', 'On Hand', 'Reserved', 'Available', 'Incoming', 'Min', 'Reorder Point', 'In Stock']);
            foreach ($query->cursor() as $stock) {
                $available = max(0, $stock->on_hand - $stock->reserved);
                $inStock = $available > 0 || $stock->allow_backorder ? 'Yes' : 'No';
                $productName = $stock->product?->name ?? ($stock->product?->getName() ?? '');
                fputcsv($handle, [
                    $stock->sku ?? '',
                    is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName,
                    $stock->warehouse?->name ?? '',
                    $stock->on_hand,
                    $stock->reserved,
                    $available,
                    $stock->incoming,
                    $stock->min_qty,
                    $stock->reorder_point,
                    $inStock,
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    public function import(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getPathname(), 'r');
        $header = fgetcsv($handle);
        $updated = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header ?: [], $row);
            $sku = $data['sku'] ?? $data['SKU'] ?? null;
            $onHand = (int) ($data['on_hand'] ?? $data['On Hand'] ?? 0);
            if (!$sku) {
                continue;
            }
            $stock = InventoryStock::query()
                ->where('warehouse_id', $request->warehouse_id)
                ->where('sku', $sku)
                ->first();
            if ($stock) {
                $stock->update(['on_hand' => $onHand]);
                $updated++;
            }
        }
        fclose($handle);

        return redirect()->route('inventory.admin.stock.index')->with('success', __('inventory::inventory.stock_imported', ['count' => $updated]));
    }
}
