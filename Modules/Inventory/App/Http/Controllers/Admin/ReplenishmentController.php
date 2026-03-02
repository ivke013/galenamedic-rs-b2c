<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Inventory\App\Models\InventoryReplenishmentOrder;
use Modules\Inventory\App\Models\InventoryReplenishmentOrderItem;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Catalog\App\Models\Supplier;

class ReplenishmentController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $query = InventoryReplenishmentOrder::query()->with(['warehouse.store', 'supplier', 'items.product', 'items.productVariant']);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }
        if ($request->filled('created_from')) {
            $query->whereDate('created_at', '>=', $request->created_from);
        }
        if ($request->filled('created_to')) {
            $query->whereDate('created_at', '<=', $request->created_to);
        }
        if ($request->filled('po_number')) {
            $query->where('po_number', 'like', '%' . $request->po_number . '%');
        }

        $orders = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $warehouses = Warehouse::query()->with('store')->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();

        return view('inventory::admin.replenishments.index', [
            'orders' => $orders,
            'warehouses' => $warehouses,
            'suppliers' => $suppliers,
            'filters' => $request->only(['warehouse_id', 'supplier_id', 'status', 'source', 'created_from', 'created_to', 'po_number']),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Warehouse::class);
        $warehouses = Warehouse::query()->with('store')->active()->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();

        $prefilledWarehouseId = old('warehouse_id') ?? ($request->filled('warehouse_id') ? (int) $request->warehouse_id : null);
        $prefilledSupplierId = old('supplier_id') ?? ($request->filled('supplier_id') ? (int) $request->supplier_id : null);
        $prefilledItems = [];

        $items = old('items', $request->input('items', []));
        if (is_array($items) && !empty($items)) {
            foreach ($items as $it) {
                $productId = (int) ($it['product_id'] ?? 0);
                $variantId = !empty($it['product_variant_id']) ? (int) $it['product_variant_id'] : null;
                $qty = max(1, (int) ($it['qty'] ?? 1));
                if (!$productId) continue;

                $product = Product::find($productId);
                if (!$product) continue;

                $sku = $product->sku;
                $name = $product->getName();
                $name = is_array($name) ? ($name['en'] ?? reset($name) ?? '') : ($name ?? '');
                $imgUrl = $product->getImageUrl();

                if ($variantId) {
                    $variant = ProductVariant::find($variantId);
                    if ($variant) {
                        $sku = $variant->sku ?? $product->sku;
                        $name = $name . ' (' . ($variant->sku ?? $sku) . ')';
                        $imgUrl = $variant->getImageUrl() ?? $imgUrl;
                    }
                }

                $prefilledItems[] = [
                    'product_id' => $productId,
                    'product_variant_id' => $variantId,
                    'sku' => $sku,
                    'name' => $name,
                    'image_url' => $imgUrl,
                    'qty' => $qty,
                ];
            }
        }

        return view('inventory::admin.replenishments.create', [
            'warehouses' => $warehouses,
            'suppliers' => $suppliers,
            'prefilledWarehouseId' => $prefilledWarehouseId,
            'prefilledSupplierId' => $prefilledSupplierId,
            'prefilledItems' => $prefilledItems,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'po_number' => 'nullable|string|max:100',
            'expected_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'items.*.qty' => 'required|integer|min:1',
        ]);

        $order = InventoryReplenishmentOrder::create([
            'warehouse_id' => $request->warehouse_id,
            'supplier_id' => $request->supplier_id ?: null,
            'po_number' => $request->po_number,
            'expected_date' => $request->expected_date ? $request->date('expected_date') : null,
            'status' => InventoryReplenishmentOrder::STATUS_DRAFT,
            'source' => InventoryReplenishmentOrder::SOURCE_MANUAL,
            'notes' => $request->notes,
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

        return redirect()->route('inventory.admin.replenishments.show', $order)->with('success', __('inventory::inventory.replenishment_created'));
    }

    public function show(InventoryReplenishmentOrder $replenishment): View
    {
        $this->authorize('viewAny', InventoryStock::class);

        $replenishment->load(['warehouse.store', 'supplier', 'items.product', 'items.productVariant', 'createdBy']);

        $suppliers = Supplier::query()->orderBy('name')->get();

        $currentStocks = [];
        if ($replenishment->items->isNotEmpty()) {
            $stocks = InventoryStock::query()
                ->where('warehouse_id', $replenishment->warehouse_id)
                ->whereIn('product_id', $replenishment->items->pluck('product_id')->unique())
                ->get();
            foreach ($stocks as $s) {
                $currentStocks[$s->product_id . ':' . ($s->product_variant_id ?? 0)] = $s->on_hand ?? 0;
            }
        }

        return view('inventory::admin.replenishments.show', [
            'order' => $replenishment,
            'suppliers' => $suppliers,
            'currentStocks' => $currentStocks,
        ]);
    }

    public function updateItem(Request $request, InventoryReplenishmentOrder $replenishment, InventoryReplenishmentOrderItem $item): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if (!$replenishment->isEditable() || $item->replenishment_order_id !== $replenishment->id) {
            return redirect()->back()->with('error', __('inventory::inventory.cannot_edit_replenishment'));
        }

        $request->validate(['qty' => 'required|integer|min:1']);

        $newQty = (int) $request->qty;
        $oldQty = $item->qty;

        if ($newQty === $oldQty) {
            return redirect()->back()->with('success', __('inventory::inventory.replenishment_updated'));
        }

        DB::transaction(function () use ($replenishment, $item, $newQty, $oldQty) {
            $stock = $this->inventoryService->getOrCreateStock(
                $replenishment->warehouse_id,
                $item->product_id,
                $item->product_variant_id
            );

            $delta = $newQty - $oldQty;
            if ($delta > 0) {
                $stock->increment('incoming', $delta);
            } else {
                $stock->decrement('incoming', min(abs($delta), (int) $stock->incoming));
            }

            $item->update(['qty' => $newQty]);
        });

        return redirect()->back()->with('success', __('inventory::inventory.replenishment_updated'));
    }

    public function addItem(Request $request, InventoryReplenishmentOrder $replenishment): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if (!$replenishment->isEditable()) {
            return redirect()->back()->with('error', __('inventory::inventory.cannot_edit_replenishment'));
        }

        $items = $request->input('items', []);
        if (!empty($items)) {
            $request->validate(['items' => 'array', 'items.*.product_id' => 'required|exists:products,id', 'items.*.product_variant_id' => 'nullable|exists:product_variants,id', 'items.*.qty' => 'required|integer|min:1']);
            $added = 0;
            foreach ($items as $it) {
                $added += $this->addSingleItem($replenishment, (int) $it['product_id'], $it['product_variant_id'] ?? null, (int) ($it['qty'] ?? 1));
            }
            return redirect()->back()->with('success', trans_choice('inventory::inventory.items_added', $added, ['count' => $added]));
        }

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'product_variant_id' => 'nullable|exists:product_variants,id',
            'qty' => 'required|integer|min:1',
        ]);

        $added = $this->addSingleItem($replenishment, (int) $request->product_id, $request->product_variant_id, (int) $request->qty);
        if ($added === 0) {
            return redirect()->back()->with('error', __('inventory::inventory.product_already_in_replenishment'));
        }
        return redirect()->back()->with('success', __('inventory::inventory.item_added'));
    }

    protected function addSingleItem(InventoryReplenishmentOrder $replenishment, int $productId, ?int $productVariantId, int $qty): int
    {
        $product = Product::find($productId);
        $variant = $productVariantId ? ProductVariant::find($productVariantId) : null;
        $sku = $variant?->sku ?? $product?->sku;

        $existing = $replenishment->items()
            ->where('product_id', $productId)
            ->where(function ($q) use ($productVariantId) {
                if ($productVariantId) {
                    $q->where('product_variant_id', $productVariantId);
                } else {
                    $q->whereNull('product_variant_id');
                }
            })
            ->first();

        if ($existing) {
            return 0;
        }

        $stock = $this->inventoryService->getOrCreateStock($replenishment->warehouse_id, $productId, $productVariantId);

        DB::transaction(function () use ($replenishment, $productId, $productVariantId, $sku, $qty, $stock) {
            InventoryReplenishmentOrderItem::create([
                'replenishment_order_id' => $replenishment->id,
                'product_id' => $productId,
                'product_variant_id' => $productVariantId,
                'sku' => $sku,
                'qty' => $qty,
                'reorder_point_at_creation' => $stock->reorder_point ?? 0,
                'on_hand_at_creation' => $stock->on_hand ?? 0,
            ]);
            $stock->increment('incoming', $qty);
        });

        return 1;
    }

    public function removeItem(InventoryReplenishmentOrder $replenishment, InventoryReplenishmentOrderItem $item): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if (!$replenishment->isEditable() || $item->replenishment_order_id !== $replenishment->id) {
            return redirect()->back()->with('error', __('inventory::inventory.cannot_edit_replenishment'));
        }

        DB::transaction(function () use ($replenishment, $item) {
            $stock = $this->inventoryService->getOrCreateStock(
                $replenishment->warehouse_id,
                $item->product_id,
                $item->product_variant_id
            );

            $stock->decrement('incoming', min($item->qty, (int) $stock->incoming));
            $item->delete();
        });

        return redirect()->back()->with('success', __('inventory::inventory.item_removed'));
    }

    public function update(Request $request, InventoryReplenishmentOrder $replenishment): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if (!in_array($replenishment->status, [InventoryReplenishmentOrder::STATUS_ORDERED, InventoryReplenishmentOrder::STATUS_PARTIALLY_RECEIVED])) {
            return redirect()->back()->with('error', __('inventory::inventory.cannot_edit_replenishment'));
        }

        $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'po_number' => 'nullable|string|max:100',
            'expected_date' => 'nullable|date',
        ]);

        $replenishment->update([
            'supplier_id' => $request->supplier_id ?: null,
            'po_number' => $request->po_number,
            'expected_date' => $request->expected_date ? $request->date('expected_date') : null,
        ]);

        return redirect()->back()->with('success', __('inventory::inventory.replenishment_updated'));
    }

    public function markOrdered(Request $request, InventoryReplenishmentOrder $replenishment): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if (!$replenishment->isEditable()) {
            return redirect()->back()->with('error', __('inventory::inventory.cannot_edit_replenishment'));
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'po_number' => 'nullable|string|max:100',
            'expected_date' => 'nullable|date',
        ]);

        $replenishment->update([
            'supplier_id' => $request->supplier_id,
            'po_number' => $request->po_number,
            'expected_date' => $request->expected_date ? $request->date('expected_date') : null,
            'status' => InventoryReplenishmentOrder::STATUS_ORDERED,
            'ordered_at' => now(),
            'ordered_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', __('inventory::inventory.replenishment_marked_ordered'));
    }

    public function receive(Request $request, InventoryReplenishmentOrder $replenishment): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if ($replenishment->status === InventoryReplenishmentOrder::STATUS_RECEIVED) {
            return redirect()->back()->with('error', __('inventory::inventory.replenishment_already_received'));
        }

        $itemsToReceive = $request->input('items', []);
        if (!empty($itemsToReceive)) {
            $request->validate([
                'items' => 'array',
                'items.*.id' => 'required|exists:inventory_replenishment_order_items,id',
                'items.*.received_qty' => 'required|integer|min:0',
            ]);
        }

        try {
            $this->inventoryService->receiveReplenishment($replenishment, $itemsToReceive);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('inventory::inventory.replenishment_received'));
    }
}
