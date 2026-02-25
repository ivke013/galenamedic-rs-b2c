<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Supplier;

class SupplierController extends Controller
{
    protected function buildSuppliersQuery(Request $request)
    {
        $query = Supplier::query()->withCount('products');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like);
            });
        }

        $query->orderBy('name');

        return $query;
    }

    public function index(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 25);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25;

        $suppliers = $this->buildSuppliersQuery($request)
            ->paginate($perPage)
            ->withQueryString();

        return view('catalog::suppliers.index', [
            'suppliers' => $suppliers,
            'filters' => [
                'search' => $request->input('search', ''),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        return view('catalog::suppliers.create', ['supplier' => new Supplier()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:suppliers,code',
            'base_url' => 'nullable|url|max:500',
            'notes' => 'nullable|string',
        ]);

        $validated['base_url'] = $request->filled('base_url') ? $request->base_url : null;

        Supplier::create($validated);

        return redirect()->route('catalog.suppliers.index')->with('success', __('catalog::catalog.supplier_created'));
    }

    public function show(Request $request, Supplier $supplier): View
    {
        $productSearch = $request->input('product_search', '');
        $productsQuery = $supplier->products()->with(['brand', 'categories'])->orderBy('id');

        if ($productSearch !== '') {
            $productsQuery->where(function ($q) use ($productSearch) {
                $q->where('name', 'like', '%' . $productSearch . '%')
                    ->orWhere('sku', 'like', '%' . $productSearch . '%');
            });
        }

        $products = $productsQuery->paginate(12)->withQueryString();

        return view('catalog::suppliers.show', [
            'supplier' => $supplier,
            'products' => $products,
            'productSearch' => $productSearch,
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        return view('catalog::suppliers.edit', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:suppliers,code,' . $supplier->id,
            'base_url' => 'nullable|url|max:500',
            'notes' => 'nullable|string',
        ]);

        $validated['base_url'] = $request->filled('base_url') ? $request->base_url : null;

        $supplier->update($validated);

        return redirect()->route('catalog.suppliers.index')->with('success', __('catalog::catalog.supplier_updated'));
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse|JsonResponse
    {
        if ($supplier->products()->exists()) {
            $message = __('catalog::catalog.supplier_has_products');
            if ($request->wantsJson()) {
                return response()->json(['error' => $message], 422);
            }
            return redirect()->back()->withErrors(['error' => $message]);
        }

        $supplier->delete();

        if ($request->wantsJson()) {
            return response()->json(['deleted' => true, 'redirect' => route('catalog.suppliers.index')]);
        }
        return redirect()->route('catalog.suppliers.index')->with('success', __('catalog::catalog.supplier_deleted'));
    }
}
