<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Store\App\Models\Store;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $storeId = $request->filled('store_id') ? (int) $request->store_id : null;

        $warehousesQuery = Warehouse::query()->with('store')->active()->orderBy('name');
        if ($storeId) {
            $warehousesQuery->where('store_id', $storeId);
        }
        $warehouses = $warehousesQuery->get();
        $warehouseIdsForFilter = $warehouses->pluck('id')->toArray();

        $effectiveMin = 'COALESCE(NULLIF(inventory_stocks.min_qty, 0), products.min_qty, 0)';

        $lowStockQuery = InventoryStock::query()
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->whereRaw("({$effectiveMin}) > 0")
            ->whereRaw("inventory_stocks.on_hand <= ({$effectiveMin})")
            ->selectRaw("inventory_stocks.*, ({$effectiveMin}) as effective_min_qty")
            ->with(['warehouse.store', 'product', 'productVariant']);
        $lowStockQuery = $this->applyWarehouseFilter($lowStockQuery, $warehouseId, $storeId, $warehouseIdsForFilter);
        $lowStock = $lowStockQuery->orderBy('inventory_stocks.on_hand')->paginate(20)->withQueryString();

        $overstockQuery = InventoryStock::query()
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->where('products.max_qty', '>', 0)
            ->whereRaw('inventory_stocks.on_hand > products.max_qty')
            ->select('inventory_stocks.*')
            ->with(['warehouse.store', 'product', 'productVariant']);
        $overstockQuery = $this->applyWarehouseFilter($overstockQuery, $warehouseId, $storeId, $warehouseIdsForFilter);
        $overstock = $overstockQuery->orderByDesc('inventory_stocks.on_hand')->paginate(20, ['*'], 'overstock_page')->withQueryString();

        $reorderSuggestionsQuery = InventoryStock::query()
            ->with(['warehouse.store', 'product', 'productVariant'])
            ->where('reorder_point', '>', 0)
            ->whereRaw('on_hand <= reorder_point')
            ->orderBy('on_hand');
        $reorderSuggestionsQuery = $this->applyWarehouseFilter($reorderSuggestionsQuery, $warehouseId, $storeId, $warehouseIdsForFilter);
        $reorderSuggestions = $reorderSuggestionsQuery->paginate(20, ['*'], 'reorder_page')->withQueryString();

        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('inventory::admin.reports.index', [
            'lowStock' => $lowStock,
            'overstock' => $overstock,
            'reorderSuggestions' => $reorderSuggestions,
            'warehouses' => $warehouses,
            'stores' => $stores,
            'filters' => $request->only(['warehouse_id', 'store_id']),
        ]);
    }

    public function exportLowStock(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $storeId = $request->filled('store_id') ? (int) $request->store_id : null;
        $warehouseIdsForFilter = $this->getWarehouseIdsForFilter($warehouseId, $storeId);

        $effectiveMin = 'COALESCE(NULLIF(inventory_stocks.min_qty, 0), products.min_qty, 0)';
        $query = InventoryStock::query()
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->whereRaw("({$effectiveMin}) > 0")
            ->whereRaw("inventory_stocks.on_hand <= ({$effectiveMin})")
            ->selectRaw("inventory_stocks.*, ({$effectiveMin}) as effective_min_qty")
            ->with(['warehouse', 'product', 'productVariant'])
            ->orderBy('inventory_stocks.on_hand');
        $query = $this->applyWarehouseFilter($query, $warehouseId, $storeId, $warehouseIdsForFilter);
        $items = $query->get();

        $headers = [
            __('inventory::inventory.sku'),
            __('inventory::inventory.product'),
            __('inventory::inventory.warehouse'),
            __('inventory::inventory.on_hand'),
            __('inventory::inventory.min_qty'),
            __('inventory::inventory.actions'),
        ];

        return $this->downloadExcel($items, $headers, function ($stock) {
            $productName = $stock->product?->name ?? $stock->product?->getName() ?? '';
            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName;
            $effectiveMinVal = $stock->effective_min_qty ?? $stock->min_qty ?? 0;
            $action = $stock->product ? route('inventory.admin.stock.show', $stock->product) : '';
            return [
                $stock->sku ?? '',
                $productName,
                $stock->warehouse?->name ?? '',
                $stock->on_hand ?? 0,
                $effectiveMinVal,
                $action,
            ];
        }, 'low-stock-' . now()->format('Y-m-d_His'));
    }

    public function exportOverstock(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $storeId = $request->filled('store_id') ? (int) $request->store_id : null;
        $warehouseIdsForFilter = $this->getWarehouseIdsForFilter($warehouseId, $storeId);

        $query = InventoryStock::query()
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->where('products.max_qty', '>', 0)
            ->whereRaw('inventory_stocks.on_hand > products.max_qty')
            ->select('inventory_stocks.*')
            ->with(['warehouse', 'product', 'productVariant'])
            ->orderByDesc('inventory_stocks.on_hand');
        $query = $this->applyWarehouseFilter($query, $warehouseId, $storeId, $warehouseIdsForFilter);
        $items = $query->get();

        $headers = [
            __('inventory::inventory.sku'),
            __('inventory::inventory.product'),
            __('inventory::inventory.warehouse'),
            __('inventory::inventory.on_hand'),
            __('inventory::inventory.max_qty'),
            __('inventory::inventory.actions'),
        ];

        return $this->downloadExcel($items, $headers, function ($stock) {
            $productName = $stock->product?->name ?? $stock->product?->getName() ?? '';
            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName;
            $action = $stock->product ? route('inventory.admin.stock.show', $stock->product) : '';
            return [
                $stock->sku ?? '',
                $productName,
                $stock->warehouse?->name ?? '',
                $stock->on_hand ?? 0,
                $stock->product?->max_qty ?? 0,
                $action,
            ];
        }, 'overstock-' . now()->format('Y-m-d_His'));
    }

    public function exportReorderSuggestions(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $storeId = $request->filled('store_id') ? (int) $request->store_id : null;
        $warehouseIdsForFilter = $this->getWarehouseIdsForFilter($warehouseId, $storeId);

        $query = InventoryStock::query()
            ->with(['warehouse', 'product', 'productVariant'])
            ->where('reorder_point', '>', 0)
            ->whereRaw('on_hand <= reorder_point')
            ->orderBy('on_hand');
        $query = $this->applyWarehouseFilter($query, $warehouseId, $storeId, $warehouseIdsForFilter);
        $items = $query->get();

        $headers = [
            __('inventory::inventory.sku'),
            __('inventory::inventory.product'),
            __('inventory::inventory.warehouse'),
            __('inventory::inventory.on_hand'),
            __('inventory::inventory.reorder_point'),
            __('inventory::inventory.actions'),
        ];

        return $this->downloadExcel($items, $headers, function ($stock) {
            $productName = $stock->product?->name ?? $stock->product?->getName() ?? '';
            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName;
            $action = $stock->product
                ? route('inventory.admin.replenishments.create') . '?warehouse_id=' . $stock->warehouse_id . '&product_id=' . $stock->product_id
                : '';
            return [
                $stock->sku ?? '',
                $productName,
                $stock->warehouse?->name ?? '',
                $stock->on_hand ?? 0,
                $stock->reorder_point ?? 0,
                $action,
            ];
        }, 'reorder-suggestions-' . now()->format('Y-m-d_His'));
    }

    public function exportAll(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $storeId = $request->filled('store_id') ? (int) $request->store_id : null;
        $warehouseIdsForFilter = $this->getWarehouseIdsForFilter($warehouseId, $storeId);

        $spreadsheet = new Spreadsheet();
        $filename = 'inventory-reports-' . now()->format('Y-m-d_His');

        // Sheet 1: Low Stock
        $effectiveMin = 'COALESCE(NULLIF(inventory_stocks.min_qty, 0), products.min_qty, 0)';
        $lowQuery = InventoryStock::query()
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->whereRaw("({$effectiveMin}) > 0")
            ->whereRaw("inventory_stocks.on_hand <= ({$effectiveMin})")
            ->selectRaw("inventory_stocks.*, ({$effectiveMin}) as effective_min_qty")
            ->with(['warehouse', 'product', 'productVariant'])
            ->orderBy('inventory_stocks.on_hand');
        $lowQuery = $this->applyWarehouseFilter($lowQuery, $warehouseId, $storeId, $warehouseIdsForFilter);
        $this->addSheetFromQuery($spreadsheet, 0, __('inventory::inventory.low_stock'), $lowQuery->get(), function ($s) {
            $productName = $s->product?->name ?? $s->product?->getName() ?? '';
            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName;
            return [$s->sku ?? '', $productName, $s->warehouse?->name ?? '', $s->on_hand ?? 0, $s->effective_min_qty ?? $s->min_qty ?? 0];
        }, [__('inventory::inventory.sku'), __('inventory::inventory.product'), __('inventory::inventory.warehouse'), __('inventory::inventory.on_hand'), __('inventory::inventory.min_qty')]);

        // Sheet 2: Overstock
        $overQuery = InventoryStock::query()
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->where('products.max_qty', '>', 0)
            ->whereRaw('inventory_stocks.on_hand > products.max_qty')
            ->select('inventory_stocks.*')
            ->with(['warehouse', 'product', 'productVariant'])
            ->orderByDesc('inventory_stocks.on_hand');
        $overQuery = $this->applyWarehouseFilter($overQuery, $warehouseId, $storeId, $warehouseIdsForFilter);
        $this->addSheetFromQuery($spreadsheet, 1, __('inventory::inventory.overstock'), $overQuery->get(), function ($s) {
            $productName = $s->product?->name ?? $s->product?->getName() ?? '';
            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName;
            return [$s->sku ?? '', $productName, $s->warehouse?->name ?? '', $s->on_hand ?? 0, $s->product?->max_qty ?? 0];
        }, [__('inventory::inventory.sku'), __('inventory::inventory.product'), __('inventory::inventory.warehouse'), __('inventory::inventory.on_hand'), __('inventory::inventory.max_qty')]);

        // Sheet 3: Reorder Suggestions
        $reorderQuery = InventoryStock::query()
            ->with(['warehouse', 'product', 'productVariant'])
            ->where('reorder_point', '>', 0)
            ->whereRaw('on_hand <= reorder_point')
            ->orderBy('on_hand');
        $reorderQuery = $this->applyWarehouseFilter($reorderQuery, $warehouseId, $storeId, $warehouseIdsForFilter);
        $this->addSheetFromQuery($spreadsheet, 2, __('inventory::inventory.reorder_suggestions'), $reorderQuery->get(), function ($s) {
            $productName = $s->product?->name ?? $s->product?->getName() ?? '';
            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName;
            return [$s->sku ?? '', $productName, $s->warehouse?->name ?? '', $s->on_hand ?? 0, $s->reorder_point ?? 0];
        }, [__('inventory::inventory.sku'), __('inventory::inventory.product'), __('inventory::inventory.warehouse'), __('inventory::inventory.on_hand'), __('inventory::inventory.reorder_point')]);

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'reports_export_');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function applyWarehouseFilter($query, ?int $warehouseId, ?int $storeId, array $warehouseIdsForFilter)
    {
        if ($warehouseId) {
            $query->where('inventory_stocks.warehouse_id', $warehouseId);
        } elseif ($storeId && !empty($warehouseIdsForFilter)) {
            $query->whereIn('inventory_stocks.warehouse_id', $warehouseIdsForFilter);
        } elseif ($storeId) {
            $query->whereRaw('1=0');
        }
        return $query;
    }

    protected function getWarehouseIdsForFilter(?int $warehouseId, ?int $storeId): array
    {
        if ($warehouseId) {
            return [$warehouseId];
        }
        if ($storeId) {
            return Warehouse::query()->where('store_id', $storeId)->pluck('id')->toArray();
        }
        return [];
    }

    protected function downloadExcel($items, array $headers, callable $rowMapper, string $filename): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');
        $row = 2;
        foreach ($items as $item) {
            $values = $rowMapper($item);
            $col = 0;
            foreach ($values as $val) {
                $colLetter = chr(65 + $col);
                $sheet->setCellValueExplicit($colLetter . $row, $val, is_numeric($val) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                $col++;
            }
            $row++;
        }
        foreach (range('A', chr(64 + count($headers))) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'report_export_');
        $writer->save($tempFile);
        return response()->download($tempFile, $filename . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function addSheetFromQuery(Spreadsheet $spreadsheet, int $index, string $title, $items, callable $rowMapper, array $headers): void
    {
        if ($index === 0) {
            $sheet = $spreadsheet->getActiveSheet();
        } else {
            $sheet = $spreadsheet->createSheet($index);
        }
        $sheet->setTitle(str_replace(['*', ':', '\\', '/', '?', '[', ']'], '', substr($title, 0, 31)));
        $sheet->fromArray($headers, null, 'A1');
        $row = 2;
        foreach ($items as $item) {
            $sheet->fromArray($rowMapper($item), null, 'A' . $row);
            $row++;
        }
        foreach (range('A', chr(64 + count($headers))) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
