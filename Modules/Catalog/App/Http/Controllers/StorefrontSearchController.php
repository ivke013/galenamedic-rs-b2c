<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Product;

class StorefrontSearchController extends Controller
{
    /**
     * Show search page with product results.
     * GET /pretraga?q=... or /search?q=...
     */
    public function index(Request $request): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $q = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 12);
        $perPage = $perPage > 0 && $perPage <= 48 ? $perPage : 12;
        $sortBy = $request->query('sort', 'newest');
        $sortDir = $request->query('dir', 'desc');

        $products = collect();
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $query = Product::query()
                ->where('products.enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
                ->where(function ($qb) use ($like) {
                    $qb->where('products.name', 'like', $like)
                        ->orWhere('products.sku', 'like', $like)
                        ->orWhere('products.short_description', 'like', $like);
                });

            // Exclude variant children so we show parent configurable (optional: show all; here we show only "main" products)
            $query->whereNull('products.parent_id');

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
        }

        return view('search', [
            'query' => $q,
            'products' => $products,
        ]);
    }
}
