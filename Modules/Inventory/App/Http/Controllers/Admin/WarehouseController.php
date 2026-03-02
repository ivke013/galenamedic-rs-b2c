<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Store\App\Models\Store;

class WarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Warehouse::class);

        $query = Warehouse::query()->with('store');
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('code', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%");
            });
        }
        $warehouses = $query->orderBy('name')->paginate(15)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('inventory::admin.warehouses.index', [
            'warehouses' => $warehouses,
            'stores' => $stores,
            'filters' => $request->only(['store_id', 'search']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Warehouse::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('inventory::admin.warehouses.form', [
            'warehouse' => null,
            'stores' => $stores,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'default_for_store' => 'boolean',
        ]);
        Warehouse::create([
            'store_id' => $request->store_id,
            'code' => $request->code,
            'name' => $request->name,
            'address' => $request->address,
            'is_active' => $request->boolean('is_active', true),
            'default_for_store' => $request->boolean('default_for_store', false),
        ]);
        return redirect()->route('inventory.admin.warehouses.index')->with('success', __('inventory::inventory.warehouse_created'));
    }

    public function edit(Warehouse $warehouse): View
    {
        $this->authorize('update', $warehouse);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('inventory::admin.warehouses.form', [
            'warehouse' => $warehouse,
            'stores' => $stores,
        ]);
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('update', $warehouse);
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'default_for_store' => 'boolean',
        ]);
        $warehouse->update([
            'store_id' => $request->store_id,
            'code' => $request->code,
            'name' => $request->name,
            'address' => $request->address,
            'is_active' => $request->boolean('is_active', true),
            'default_for_store' => $request->boolean('default_for_store', false),
        ]);
        return redirect()->route('inventory.admin.warehouses.index')->with('success', __('inventory::inventory.warehouse_updated'));
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('delete', $warehouse);
        $warehouse->delete();
        return redirect()->route('inventory.admin.warehouses.index')->with('success', __('inventory::inventory.warehouse_deleted'));
    }
}
