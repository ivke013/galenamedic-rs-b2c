<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Inventory\App\Models\InventoryReservation;
use Modules\Inventory\App\Models\Warehouse;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $query = InventoryReservation::query()
            ->with(['inventoryStock.warehouse.store', 'inventoryStock.product', 'order']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('order_id')) {
            $query->where('order_id', $request->order_id);
        }
        if ($request->filled('order_number')) {
            $query->whereHas('order', fn ($q) => $q->where('order_number', 'like', '%' . $request->order_number . '%'));
        }
        if ($request->filled('warehouse_id')) {
            $query->whereHas('inventoryStock', fn ($q) => $q->where('warehouse_id', $request->warehouse_id));
        }
        if ($request->filled('sku')) {
            $query->whereHas('inventoryStock', fn ($q) => $q->where('sku', 'like', '%' . $request->sku . '%'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $perPage = (int) $request->get('per_page', 30);
        $perPage = in_array($perPage, [15, 30, 50, 100]) ? $perPage : 30;
        $reservations = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
        $warehouses = Warehouse::query()->with('store')->orderBy('name')->get();

        return view('inventory::admin.reservations.index', [
            'reservations' => $reservations,
            'warehouses' => $warehouses,
            'filters' => $request->only(['status', 'order_id', 'order_number', 'warehouse_id', 'sku', 'date_from', 'date_to', 'per_page']),
        ]);
    }
}
