<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Brand;

class StorefrontBrandController extends Controller
{
    public function index(Request $request): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        $query = Brand::query()->where('status', 'active');
        if ($store) {
            $query->withCount(['products' => fn ($q) => $q->where('enabled', true)->whereHas('stores', fn ($sq) => $sq->where('stores.id', $store->id))]);
        } else {
            $query->withCount('products');
        }
        $brands = $query->get()->sortBy(fn ($b) => $b->getName())->values();

        return view('catalog::storefront.brands', ['brands' => $brands]);
    }

    public function showById(Request $request, int $brandId): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        $brand = Brand::query()
            ->where('status', 'active')
            ->findOrFail($brandId);

        $productsQuery = $brand->products()->where('products.enabled', true)->with('media');
        if ($store) {
            $productsQuery->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id));
        }
        $brand->setRelation('products', $productsQuery->orderBy('products.id')->get());

        return view('catalog::storefront.brand', ['brand' => $brand]);
    }
}
