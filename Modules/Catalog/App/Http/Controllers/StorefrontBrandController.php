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
        $brands = Brand::query()
            ->where('status', 'active')
            ->withCount('products')
            ->get()
            ->sortBy(fn ($b) => $b->getName());

        return view('catalog::storefront.brands', ['brands' => $brands->values()]);
    }

    public function showById(Request $request, int $brandId): View
    {
        $brand = Brand::with('products')
            ->where('status', 'active')
            ->findOrFail($brandId);

        return view('catalog::storefront.brand', ['brand' => $brand]);
    }
}
