<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Models\InventoryTransfer;
use Modules\Inventory\App\Models\InventoryTransferItem;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;

class TransferController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $query = InventoryTransfer::query()
            ->with(['fromWarehouse.store', 'toWarehouse.store', 'items', 'createdBy'])
            ->withSum('items as total_qty', 'qty')
            ->withCount('items');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_warehouse_id')) {
            $query->where('from_warehouse_id', $request->from_warehouse_id);
        }
        if ($request->filled('to_warehouse_id')) {
            $query->where('to_warehouse_id', $request->to_warehouse_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $transfers = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $warehouses = Warehouse::query()->with('store')->orderBy('name')->get();

        return view('inventory::admin.transfers.index', [
            'transfers' => $transfers,
            'warehouses' => $warehouses,
            'filters' => $request->only(['status', 'from_warehouse_id', 'to_warehouse_id', 'date_from', 'date_to']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Warehouse::class);
        $warehouses = Warehouse::query()->with('store')->active()->orderBy('name')->get();
        $prefilledItems = $this->buildPrefilledItemsFromArray(old('items', []), old('from_warehouse_id'));
        return view('inventory::admin.transfers.create', [
            'warehouses' => $warehouses,
            'prefilledItems' => $prefilledItems,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);
        $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'items.*.qty' => 'required|integer|min:1',
        ], [
            'to_warehouse_id.different' => __('inventory::inventory.validation_different_warehouses'),
        ]);

        $transfer = InventoryTransfer::create([
            'from_warehouse_id' => $request->from_warehouse_id,
            'to_warehouse_id' => $request->to_warehouse_id,
            'status' => InventoryTransfer::STATUS_DRAFT,
            'created_by' => auth()->id(),
        ]);

        foreach ($request->items as $item) {
            $product = Product::find($item['product_id']);
            $variant = isset($item['product_variant_id']) ? ProductVariant::find($item['product_variant_id']) : null;
            $sku = $variant?->sku ?? $product?->sku;
            InventoryTransferItem::create([
                'transfer_id' => $transfer->id,
                'product_id' => $item['product_id'],
                'product_variant_id' => $item['product_variant_id'] ?? null,
                'sku' => $sku,
                'qty' => (int) $item['qty'],
            ]);
        }

        return redirect()->route('inventory.admin.transfers.show', $transfer)->with('success', __('inventory::inventory.transfer_created'));
    }

    public function show(InventoryTransfer $transfer): View
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $transfer->load(['fromWarehouse.store', 'toWarehouse.store', 'items.product.media', 'items.product.brand', 'items.productVariant.media', 'createdBy']);

        return view('inventory::admin.transfers.show', [
            'transfer' => $transfer,
        ]);
    }

    public function edit(InventoryTransfer $transfer): View|RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if ($transfer->status !== InventoryTransfer::STATUS_DRAFT) {
            return redirect()->route('inventory.admin.transfers.show', $transfer)->with('error', __('inventory::inventory.transfer_cannot_edit_not_draft'));
        }

        $warehouses = Warehouse::query()->with('store')->active()->orderBy('name')->get();
        $items = old('items');
        if ($items === null) {
            $items = $transfer->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'product_variant_id' => $i->product_variant_id,
                'qty' => $i->qty,
            ])->toArray();
        }
        $prefilledItems = $this->buildPrefilledItemsFromArray($items, $transfer->from_warehouse_id);

        return view('inventory::admin.transfers.edit', [
            'transfer' => $transfer,
            'warehouses' => $warehouses,
            'prefilledItems' => $prefilledItems,
        ]);
    }

    public function update(Request $request, InventoryTransfer $transfer): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if ($transfer->status !== InventoryTransfer::STATUS_DRAFT) {
            return redirect()->route('inventory.admin.transfers.show', $transfer)->with('error', __('inventory::inventory.transfer_cannot_edit_not_draft'));
        }

        $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'items.*.qty' => 'required|integer|min:1',
        ], [
            'to_warehouse_id.different' => __('inventory::inventory.validation_different_warehouses'),
        ]);

        $transfer->update([
            'from_warehouse_id' => $request->from_warehouse_id,
            'to_warehouse_id' => $request->to_warehouse_id,
        ]);

        $transfer->items()->delete();
        foreach ($request->items as $item) {
            $product = Product::find($item['product_id']);
            $variant = isset($item['product_variant_id']) ? ProductVariant::find($item['product_variant_id']) : null;
            $sku = $variant?->sku ?? $product?->sku;
            InventoryTransferItem::create([
                'transfer_id' => $transfer->id,
                'product_id' => $item['product_id'],
                'product_variant_id' => $item['product_variant_id'] ?? null,
                'sku' => $sku,
                'qty' => (int) $item['qty'],
            ]);
        }

        return redirect()->route('inventory.admin.transfers.show', $transfer)->with('success', __('inventory::inventory.transfer_updated'));
    }

    public function destroy(InventoryTransfer $transfer): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if ($transfer->status !== InventoryTransfer::STATUS_DRAFT) {
            return redirect()->back()->with('error', __('inventory::inventory.transfer_cannot_delete_not_draft'));
        }

        $transfer->delete();
        return redirect()->route('inventory.admin.transfers.index')->with('success', __('inventory::inventory.transfer_deleted'));
    }

    public function complete(Request $request, InventoryTransfer $transfer): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if ($transfer->status !== InventoryTransfer::STATUS_DRAFT) {
            return redirect()->back()->with('error', __('inventory::inventory.transfer_already_completed'));
        }

        try {
            $this->inventoryService->transfer($transfer);
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('inventory::inventory.transfer_completed'));
    }

    public function void(InventoryTransfer $transfer): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        try {
            $this->inventoryService->voidTransfer($transfer);
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('inventory::inventory.transfer_voided'));
    }

    protected function buildPrefilledItemsFromArray(array $items, ?int $warehouseId = null): array
    {
        $prefilledItems = [];
        foreach ($items as $item) {
            $item = is_array($item) ? (object) $item : $item;
            $productId = $item->product_id ?? 0;
            $variantId = $item->product_variant_id ?? null;
            $product = Product::with(['media', 'productVariants.media'])->find($productId);
            $variant = $variantId ? ProductVariant::with('media')->find($variantId) : null;
            $productName = $product ? (is_array($product->name) ? ($product->name['en'] ?? reset($product->name) ?? '-') : ($product->name ?? '-')) : '-';
            $sku = $variant?->sku ?? $product?->sku ?? '-';
            $name = $variant ? $productName . ' (' . ($variant->sku ?? $sku) . ')' : $productName;
            $available = null;
            if ($warehouseId && $productId) {
                $stock = InventoryStock::query()
                    ->where('warehouse_id', $warehouseId)
                    ->where('product_id', $productId)
                    ->where(fn ($q) => $variantId ? $q->where('product_variant_id', $variantId) : $q->whereNull('product_variant_id'))
                    ->first();
                $available = $stock ? max(0, (int) $stock->on_hand - (int) $stock->reserved) : 0;
            }
            $prefilledItems[] = [
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'sku' => $sku,
                'name' => $name,
                'image_url' => $variant?->getImageUrl() ?? $product?->getImageUrl(),
                'qty' => (int) ($item->qty ?? 1),
                'available' => $available,
            ];
        }
        return $prefilledItems;
    }
}
