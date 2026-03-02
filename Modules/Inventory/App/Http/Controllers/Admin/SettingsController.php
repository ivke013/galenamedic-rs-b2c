<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Store\App\Models\Store;

class SettingsController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Warehouse::class);

        $stores = Store::query()
            ->with(['defaultWarehouse', 'warehouses'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::query()->with('store')->active()->orderBy('name')->get();

        return view('inventory::admin.settings.index', [
            'stores' => $stores,
            'warehouses' => $warehouses,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        $request->validate([
            'default_warehouse' => 'array',
            'default_warehouse.*' => 'nullable|exists:warehouses,id',
        ]);

        foreach ($request->input('default_warehouse', []) as $storeId => $warehouseId) {
            Store::where('id', $storeId)->update([
                'default_warehouse_id' => $warehouseId ?: null,
            ]);
        }

        return redirect()->route('inventory.admin.settings.index')->with('success', __('inventory::inventory.settings_updated'));
    }
}
