<?php

namespace Modules\Store\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Core\App\Entities\Country;
use Modules\Core\App\Entities\Currency;
use Modules\Store\App\Http\Requests\StoreStoreRequest;
use Modules\Store\App\Http\Requests\UpdateStoreRequest;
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
        $isActive = $request->get('is_active');
        $stores = $this->storeService->paginate(
            (int) $request->get('per_page', 15),
            [
                'search' => $request->get('q'),
                'is_active' => in_array($isActive, ['0', '1'], true) ? (bool) (int) $isActive : null,
            ]
        );

        return view('store::index', compact('stores'));
    }

    public function create(): View
    {
        $countries = Country::active()->sorted()->get();
        $currencies = Currency::active()->sorted()->get();
        $timezones = \DateTimeZone::listIdentifiers();
        $rootCategories = $this->getRootCategories();

        return view('store::create', compact('countries', 'currencies', 'timezones', 'rootCategories'));
    }

    public function store(StoreStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_default'] = $request->boolean('is_default', false);
        $validated['root_category_id'] = $request->filled('root_category_id') ? (int) $request->input('root_category_id') : null;
        $this->storeService->create($validated);

        return redirect()->route('admin.stores.index')->with('success', __('store::store.created'));
    }

    public function edit(Store $store): View
    {
        $countries = Country::active()->sorted()->get();
        $currencies = Currency::active()->sorted()->get();
        $timezones = \DateTimeZone::listIdentifiers();
        $rootCategories = $this->getRootCategories();

        return view('store::edit', compact('store', 'countries', 'currencies', 'timezones', 'rootCategories'));
    }

    public function update(UpdateStoreRequest $request, Store $store): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_default'] = $request->boolean('is_default', false);
        $validated['root_category_id'] = $request->filled('root_category_id') ? (int) $request->input('root_category_id') : null;
        $this->storeService->update($store, $validated);

        return redirect()->route('admin.stores.index')->with('success', __('store::store.updated'));
    }

    private function getRootCategories(): \Illuminate\Support\Collection
    {
        try {
            return \Modules\Catalog\App\Models\Category::whereNull('parent_id')->orderBy('name')->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    public function destroy(Store $store): RedirectResponse
    {
        $this->storeService->delete($store);

        return redirect()->route('admin.stores.index')->with('success', __('store::store.deleted'));
    }
}
