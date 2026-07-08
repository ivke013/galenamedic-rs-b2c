<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Catalog\App\Models\Product;

class SearchController extends Controller
{
    /**
     * Search products.
     */
    public function index(Request $request): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $q = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 12);
        $perPage = $perPage > 0 && $perPage <= 48 ? $perPage : 12;
        $sortBy = $request->query('sort', 'newest');
        $sortDir = $request->query('dir', 'desc');

        if ($q === '') {
            return response()->json([
                'query' => '',
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
            ]);
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
        $query = Product::query()
            ->where('products.enabled', true)
            ->whereHas('stores', fn ($qb) => $qb->where('stores.id', $store->id))
            ->where(function ($qb) use ($like) {
                $qb->where('products.name', 'like', $like)
                    ->orWhere('products.sku', 'like', $like)
                    ->orWhere('products.short_description', 'like', $like);
            })
            ->whereNull('products.parent_id');

        switch ($sortBy) {
            case 'name':
                $query->orderBy('products.name', $sortDir === 'desc' ? 'desc' : 'asc');
                break;
            case 'price':
                $query->orderBy('products.price', $sortDir === 'desc' ? 'desc' : 'asc');
                break;
            case 'newest':
            default:
                $query->orderByRaw('(products.created_at IS NULL) DESC')
                    ->orderByDesc('products.created_at')
                    ->orderByDesc('products.id');
                break;
        }

        $products = $query->with(['media', 'brand'])->paginate($perPage)->withQueryString();

        return response()->json([
            'query' => $q,
            'data' => ProductResource::collection($products->items()),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
        ]);
    }
}
