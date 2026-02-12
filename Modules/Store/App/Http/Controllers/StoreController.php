<?php

namespace Modules\Store\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Store\App\Models\Store;
use Modules\Store\App\Services\StoreService;

/**
 * Admin controller for store management (multi-store).
 */
class StoreController extends Controller
{
    public function __construct(
        private StoreService $storeService
    ) {
        $this->middleware('usermanager.permission:stores.view')->only(['index']);
        $this->middleware('usermanager.permission:stores.create')->only(['create', 'store']);
        $this->middleware('usermanager.permission:stores.update')->only(['edit', 'update']);
        $this->middleware('usermanager.permission:stores.delete')->only(['destroy']);
    }

    public function index(Request $request): View
    {
        $stores = $this->storeService->paginate(
            (int) $request->get('per_page', 15),
            [
                'search' => $request->get('q'),
                'is_active' => $request->get('is_active'),
            ]
        );

        return view('store::index', compact('stores'));
    }

    public function create(): View
    {
        return view('store::create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255', 'unique:stores,domain'],
            'code' => ['nullable', 'string', 'max:50', 'unique:stores,code'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'max:3'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'locale' => ['nullable', 'string', 'max:10'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_default'] = $request->boolean('is_default', false);
        $this->storeService->create($validated);

        return redirect()->route('admin.stores.index')->with('success', __('store::store.created'));
    }

    public function edit(Store $store): View
    {
        return view('store::edit', compact('store'));
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255', 'unique:stores,domain,' . $store->id],
            'code' => ['nullable', 'string', 'max:50', 'unique:stores,code,' . $store->id],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'max:3'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'locale' => ['nullable', 'string', 'max:10'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_default'] = $request->boolean('is_default', false);
        $this->storeService->update($store, $validated);

        return redirect()->route('admin.stores.index')->with('success', __('store::store.updated'));
    }

    public function destroy(Store $store): RedirectResponse
    {
        $this->storeService->delete($store);

        return redirect()->route('admin.stores.index')->with('success', __('store::store.deleted'));
    }
}
