<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\BrandResource;
use App\Http\Resources\Storefront\CategoryResource;
use App\Http\Resources\Storefront\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;

class HomeController extends Controller
{
    /**
     * Get home page data (featured products, categories, brands).
     */
    public function index(): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $featuredProducts = Product::query()
            ->where('enabled', true)
            ->where('show_on_homepage', true)
            ->whereNull('parent_id')
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->orderByDesc('updated_at')
            ->limit(5)
            ->with(['media', 'brand'])
            ->get();

        $latestProducts = Product::query()
            ->where('enabled', true)
            ->whereNull('parent_id')
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->orderByDesc('created_at')
            ->limit(8)
            ->with(['media', 'brand'])
            ->get();

        $rootCategory = $store->rootCategory;
        $featuredCategories = collect();
        if ($rootCategory) {
            $cats = Category::where('parent_id', $rootCategory->id)
                ->forStore($store->id)
                ->get();
            $positions = DB::table('category_store')
                ->where('store_id', $store->id)
                ->whereIn('category_id', $cats->pluck('id'))
                ->pluck('position', 'category_id');
            $featuredCategories = $cats->sortBy(fn ($c) => $positions[$c->id] ?? 999)->values()->take(6);
        }

        $brands = Brand::query()
            ->where('status', 'active')
            ->withCount('products')
            ->get()
            ->sortBy(fn ($b) => $b->getName())
            ->values()
            ->take(12);

        return response()->json([
            'featured_products' => ProductResource::collection($featuredProducts),
            'latest_products' => ProductResource::collection($latestProducts),
            'featured_categories' => CategoryResource::collection($featuredCategories),
            'brands' => BrandResource::collection($brands),
        ]);
    }
}
