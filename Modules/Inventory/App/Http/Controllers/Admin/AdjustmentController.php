<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Inventory\App\Models\InventoryAdjustment;
use Modules\Inventory\App\Models\InventoryAdjustmentItem;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;

class AdjustmentController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $query = InventoryAdjustment::query()
            ->with(['warehouse.store', 'items', 'createdBy'])
            ->withCount('items');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $perPage = (int) $request->get('per_page', 15);
        $perPage = in_array($perPage, [15, 30, 50, 100]) ? $perPage : 15;
        $adjustments = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
        $warehouses = Warehouse::query()->with('store')->orderBy('name')->get();

        return view('inventory::admin.adjustments.index', [
            'adjustments' => $adjustments,
            'warehouses' => $warehouses,
            'filters' => $request->only(['warehouse_id', 'status', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    public function show(InventoryAdjustment $adjustment): View
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);
        $adjustment->load(['warehouse.store', 'items.product', 'createdBy']);
        return view('inventory::admin.adjustments.show', ['adjustment' => $adjustment]);
    }

    public function create(): View
    {
        $this->authorize('create', Warehouse::class);
        $warehouses = Warehouse::query()->with('store')->active()->orderBy('name')->get();
        $prefilledItems = $this->buildPrefilledItemsFromOld(old('items', []));
        return view('inventory::admin.adjustments.create', [
            'warehouses' => $warehouses,
            'prefilledItems' => $prefilledItems,
        ]);
    }

    protected function buildPrefilledItemsFromOld(array $items): array
    {
        $prefilledItems = [];
        foreach ($items as $it) {
            $productId = (int) ($it['product_id'] ?? 0);
            $variantId = !empty($it['product_variant_id']) ? (int) $it['product_variant_id'] : null;
            if (!$productId) continue;

            $product = Product::find($productId);
            if (!$product) continue;

            $variant = $variantId ? ProductVariant::find($variantId) : null;
            $sku = $variant?->sku ?? $product?->sku ?? '-';
            $name = $product->getName();
            $name = is_array($name) ? ($name['en'] ?? reset($name) ?? '-') : ($name ?? '-');
            if ($variant) {
                $name .= ' (' . ($variant->sku ?? $sku) . ')';
            }

            $prefilledItems[] = [
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'sku' => $sku,
                'name' => $name,
                'image_url' => $variant?->getImageUrl() ?? $product->getImageUrl(),
                'qty' => max(1, (int) ($it['qty'] ?? 1)),
                'type' => ($it['type'] ?? 'add') === 'remove' ? 'remove' : 'add',
            ];
        }
        return $prefilledItems;
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'reason' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.type' => 'required|in:add,remove',
        ]);

        $adjustment = InventoryAdjustment::create([
            'warehouse_id' => $request->warehouse_id,
            'status' => InventoryAdjustment::STATUS_DRAFT,
            'reason' => $request->reason,
            'created_by' => auth()->id(),
        ]);

        foreach ($request->items as $item) {
            $product = Product::find($item['product_id']);
            $variant = isset($item['product_variant_id']) ? ProductVariant::find($item['product_variant_id']) : null;
            $sku = $variant?->sku ?? $product?->sku;
            InventoryAdjustmentItem::create([
                'adjustment_id' => $adjustment->id,
                'product_id' => $item['product_id'],
                'product_variant_id' => $item['product_variant_id'] ?? null,
                'sku' => $sku,
                'qty' => (int) $item['qty'],
                'type' => $item['type'],
            ]);
        }

        return redirect()->route('inventory.admin.adjustments.index')->with('success', __('inventory::inventory.adjustment_created'));
    }

    public function apply(Request $request, InventoryAdjustment $adjustment): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        if ($adjustment->status === InventoryAdjustment::STATUS_APPLIED) {
            return redirect()->back()->with('error', __('inventory::inventory.adjustment_already_applied'));
        }

        try {
            $this->inventoryService->adjust($adjustment);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('inventory::inventory.adjustment_applied'));
    }

    public function void(Request $request, InventoryAdjustment $adjustment): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        try {
            $this->inventoryService->voidAdjustment($adjustment);
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('inventory::inventory.adjustment_voided'));
    }
}
