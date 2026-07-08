<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\BrandResource;
use App\Http\Resources\Storefront\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Product;

class BrandController extends Controller
{
    /**
     * List brands.
     */
    public function index(): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $brands = Brand::query()
            ->where('status', 'active')
            ->withCount('products')
            ->get()
            ->sortBy(fn ($b) => $b->getName())
            ->values();

        return response()->json([
            'brands' => BrandResource::collection($brands),
        ]);
    }

    /**
     * Get brand by ID with products.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $brand = Brand::query()
            ->where('id', $id)
            ->where('status', 'active')
            ->first();

        if (! $brand) {
            return response()->json(['message' => 'Brand not found'], 404);
        }

        $perPage = (int) $request->query('per_page', 12);
        $perPage = $perPage > 0 && $perPage <= 48 ? $perPage : 12;

        $products = Product::query()
            ->where('brand_id', $id)
            ->where('enabled', true)
            ->whereNull('parent_id')
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->with(['media', 'brand'])
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'brand' => new BrandResource($brand),
            'products' => [
                'data' => ProductResource::collection($products->items()),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }
}
