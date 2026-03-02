<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Models\InventoryReplenishmentOrder;
use Modules\Inventory\App\Models\InventoryReplenishmentOrderItem;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Catalog\App\Models\Supplier;
use Modules\Store\App\Models\Store;

class SupplierOrderController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}
    public function index(Request $request): View
    {
        $this->authorize('viewAny', InventoryStock::class);

        $groups = $this->buildGroups($request);
        $groups = $this->sortGroups($groups, $request->get('sort', 'supplier'));

        $perPage = (int) $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? $perPage : 15;
        $page = max(1, (int) $request->get('page', 1));
        $offset = ($page - 1) * $perPage;
        $groupsPaginated = new LengthAwarePaginator(
            $groups->slice($offset, $perPage)->values(),
            $groups->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $suppliers = Supplier::query()->orderBy('name')->get()->values();
        $allWarehouses = Warehouse::query()->with('store')->active()->orderBy('name')->get()->values();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('inventory::admin.order-by-supplier.index', [
            'groups' => $groupsPaginated,
            'suppliers' => $suppliers,
            'warehouses' => $allWarehouses,
            'stores' => $stores,
            'filters' => $request->only(['warehouse_id', 'supplier_id', 'store_id', 'per_page', 'sort']),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', InventoryStock::class);

        $groups = $this->buildGroups($request);
        $groups = $this->sortGroups($groups, $request->get('sort', 'supplier'));

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('inventory::inventory.order_by_supplier'));

        $headers = [
            __('catalog::catalog.supplier'),
            __('inventory::inventory.warehouse'),
            __('inventory::inventory.store'),
            __('inventory::inventory.sku'),
            __('inventory::inventory.product'),
            __('inventory::inventory.on_hand'),
            __('inventory::inventory.reorder_point'),
            __('inventory::inventory.suggested_qty'),
        ];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($groups as $group) {
            foreach ($group->items as $s) {
                $productName = $s->product?->name ?? $s->product?->getName() ?? '';
                $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName;
                $suggested = max(1, ($s->reorder_point ?? 0) - ($s->on_hand ?? 0) - ($s->incoming ?? 0));
                $sheet->setCellValueExplicit('A' . $row, $group->supplier_name, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('B' . $row, $group->warehouse_name, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('C' . $row, $group->store_name ?? '-', DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('D' . $row, $s->sku ?? '', DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('E' . $row, $productName, DataType::TYPE_STRING);
                $sheet->setCellValue('F' . $row, $s->on_hand ?? 0);
                $sheet->setCellValue('G' . $row, $s->reorder_point ?? 0);
                $sheet->setCellValue('H' . $row, $suggested);
                $row++;
            }
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'order-by-supplier-' . now()->format('Y-m-d_His');
        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'order_by_supplier_export_');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function createAll(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        $groups = $this->buildGroups($request);
        $created = 0;

        foreach ($groups as $group) {
            $items = [];
            foreach ($group->items as $s) {
                $qty = max(1, ($s->reorder_point ?? 0) - ($s->on_hand ?? 0) - ($s->incoming ?? 0));
                $items[] = [
                    'product_id' => $s->product_id,
                    'product_variant_id' => $s->product_variant_id ?: null,
                    'qty' => $qty,
                ];
            }
            if (empty($items)) {
                continue;
            }

            $order = InventoryReplenishmentOrder::create([
                'warehouse_id' => $group->warehouse_id,
                'supplier_id' => $group->supplier_id ?: null,
                'status' => InventoryReplenishmentOrder::STATUS_DRAFT,
                'source' => InventoryReplenishmentOrder::SOURCE_MANUAL,
                'notes' => null,
                'created_by' => auth()->id(),
            ]);

            $warehouseId = (int) $group->warehouse_id;

            foreach ($items as $item) {
                $product = Product::find($item['product_id']);
                $variant = isset($item['product_variant_id']) ? ProductVariant::find($item['product_variant_id']) : null;
                $sku = $variant?->sku ?? $product?->sku;

                $stock = $this->inventoryService->getOrCreateStock(
                    $warehouseId,
                    (int) $item['product_id'],
                    isset($item['product_variant_id']) ? (int) $item['product_variant_id'] : null
                );

                $qty = (int) $item['qty'];
                InventoryReplenishmentOrderItem::create([
                    'replenishment_order_id' => $order->id,
                    'product_id' => (int) $item['product_id'],
                    'product_variant_id' => $item['product_variant_id'] ?? null,
                    'sku' => $sku,
                    'qty' => $qty,
                    'reorder_point_at_creation' => $stock->reorder_point ?? 0,
                    'on_hand_at_creation' => $stock->on_hand ?? 0,
                ]);

                $stock->increment('incoming', $qty);
            }

            $created++;
        }

        $msg = $created > 0
            ? __('inventory::inventory.create_all_replenishments_success', ['count' => $created])
            : __('inventory::inventory.create_all_replenishments_none');

        return redirect()->route('inventory.admin.order-by-supplier.index', $request->only(['warehouse_id', 'supplier_id', 'store_id', 'per_page', 'sort']))
            ->with($created > 0 ? 'success' : 'info', $msg);
    }

    public function createReplenishment(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'items.*.qty' => 'required|integer|min:1',
        ]);

        $order = InventoryReplenishmentOrder::create([
            'warehouse_id' => $request->warehouse_id,
            'supplier_id' => $request->supplier_id ?: null,
            'status' => InventoryReplenishmentOrder::STATUS_DRAFT,
            'source' => InventoryReplenishmentOrder::SOURCE_MANUAL,
            'notes' => null,
            'created_by' => auth()->id(),
        ]);

        $warehouseId = (int) $request->warehouse_id;

        foreach ($request->items as $item) {
            $product = Product::find($item['product_id']);
            $variant = isset($item['product_variant_id']) ? ProductVariant::find($item['product_variant_id']) : null;
            $sku = $variant?->sku ?? $product?->sku;

            $stock = $this->inventoryService->getOrCreateStock(
                $warehouseId,
                (int) $item['product_id'],
                isset($item['product_variant_id']) ? (int) $item['product_variant_id'] : null
            );

            $qty = (int) $item['qty'];
            InventoryReplenishmentOrderItem::create([
                'replenishment_order_id' => $order->id,
                'product_id' => (int) $item['product_id'],
                'product_variant_id' => $item['product_variant_id'] ?? null,
                'sku' => $sku,
                'qty' => $qty,
                'reorder_point_at_creation' => $stock->reorder_point ?? 0,
                'on_hand_at_creation' => $stock->on_hand ?? 0,
            ]);

            $stock->increment('incoming', $qty);
        }

        return redirect()->route('inventory.admin.replenishments.show', $order)
            ->with('success', __('inventory::inventory.replenishment_created'));
    }

    public function groupItems(Request $request)
    {
        $this->authorize('viewAny', InventoryStock::class);

        $request->validate([
            'warehouse_id' => 'required|integer',
            'supplier_id' => 'nullable|integer',
            'page' => 'nullable|integer|min:1',
        ]);

        $warehouseId = (int) $request->warehouse_id;
        $supplierId = $request->filled('supplier_id') ? (int) $request->supplier_id : null;
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 25;

        $query = InventoryStock::query()
            ->select(['inventory_stocks.*'])
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->where('inventory_stocks.warehouse_id', $warehouseId)
            ->where('inventory_stocks.reorder_point', '>', 0)
            ->whereRaw('inventory_stocks.on_hand <= inventory_stocks.reorder_point')
            ->with(['product', 'productVariant'])
            ->orderBy('inventory_stocks.on_hand');

        if ($supplierId) {
            $query->where('products.supplier_id', $supplierId);
        } else {
            $query->whereNull('products.supplier_id');
        }

        $paginator = $query->paginate($perPage, ['*'], 'items_page');

        $groupId = 'group-' . $warehouseId . '-' . ($supplierId ?? 0);

        $html = view('inventory::admin.order-by-supplier._group-items', [
            'items' => $paginator->items(),
            'groupId' => $groupId,
        ])->render();

        return response()->json([
            'html' => $html,
            'has_more' => $paginator->hasMorePages(),
            'next_page' => $paginator->currentPage() + 1,
        ]);
    }

    protected function buildGroups(Request $request): Collection
    {
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $supplierId = $request->filled('supplier_id') ? (int) $request->supplier_id : null;
        $storeId = $request->filled('store_id') ? (int) $request->store_id : null;

        $warehousesQuery = Warehouse::query()->with('store')->active()->orderBy('name');
        if ($storeId) {
            $warehousesQuery->where('store_id', $storeId);
        }
        $warehouses = $warehousesQuery->get()->keyBy('id');
        $warehouseIdsForFilter = $warehouses->pluck('id')->toArray();

        $query = InventoryStock::query()
            ->select(['inventory_stocks.*'])
            ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
            ->join('warehouses', 'inventory_stocks.warehouse_id', '=', 'warehouses.id')
            ->where('inventory_stocks.reorder_point', '>', 0)
            ->whereRaw('inventory_stocks.on_hand <= inventory_stocks.reorder_point')
            ->with(['warehouse.store', 'product', 'productVariant'])
            ->orderByRaw('COALESCE(products.supplier_id, 0)')
            ->orderBy('inventory_stocks.on_hand');

        if ($warehouseId) {
            $query->where('inventory_stocks.warehouse_id', $warehouseId);
        } elseif ($storeId && !empty($warehouseIdsForFilter)) {
            $query->whereIn('inventory_stocks.warehouse_id', $warehouseIdsForFilter);
        } elseif ($storeId) {
            $query->whereRaw('1=0');
        }
        if ($supplierId) {
            $query->where('products.supplier_id', $supplierId);
        }

        $stocks = $query->get();
        $bySupplierWarehouse = $stocks->groupBy(function ($stock) {
            $sid = $stock->product?->supplier_id ?? 0;
            $wid = $stock->warehouse_id ?? 0;
            return $sid . ':' . $wid;
        });

        $suppliers = Supplier::query()->orderBy('name')->get()->keyBy('id');
        $allWarehouses = Warehouse::query()->with('store')->active()->orderBy('name')->get()->keyBy('id');

        $groups = collect();
        foreach ($bySupplierWarehouse as $key => $items) {
            [$sid, $wid] = explode(':', $key);
            $sid = (int) $sid ?: null;
            $wid = (int) $wid;
            $supplier = $sid ? ($suppliers->get($sid) ?? null) : null;
            $warehouse = $allWarehouses->get($wid);

            $suggestedTotal = $items->sum(function ($s) {
                return max(1, ($s->reorder_point ?? 0) - ($s->on_hand ?? 0) - ($s->incoming ?? 0));
            });

            $groups->push((object) [
                'supplier_id' => $sid,
                'warehouse_id' => $wid,
                'supplier' => $supplier,
                'warehouse' => $warehouse,
                'supplier_name' => $supplier ? $supplier->name : __('inventory::inventory.no_supplier'),
                'warehouse_name' => $warehouse?->name ?? '-',
                'store_name' => $warehouse?->store?->name ?? '-',
                'items' => $items,
                'total_items' => $items->count(),
                'suggested_total' => $suggestedTotal,
            ]);
        }

        return $groups;
    }

    protected function sortGroups(Collection $groups, string $sort): Collection
    {
        return match ($sort) {
            'items' => $groups->sortByDesc('total_items')->values(),
            'qty' => $groups->sortByDesc('suggested_total')->values(),
            default => $groups->sortBy(fn ($g) => strtolower($g->supplier_name))->values(),
        };
    }
}
