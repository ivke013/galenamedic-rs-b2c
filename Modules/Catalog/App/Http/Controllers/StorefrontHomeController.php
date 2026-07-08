<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;

class StorefrontHomeController extends Controller
{
    /**
     * Show home page with featured products and categories.
     */
    public function index(Request $request): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            abort(404);
        }

        // Featured products for hero carousel: products with show_on_homepage (max 5)
        $featuredProducts = Product::query()
            ->where('enabled', true)
            ->where('show_on_homepage', true)
            ->whereNull('parent_id')
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->orderByDesc('updated_at')
            ->limit(5)
            ->with(['media', 'brand'])
            ->get();

        // Latest products for product section (8 products - parent products only)
        $latestProducts = Product::query()
            ->where('enabled', true)
            ->whereNull('parent_id')
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->orderByDesc('created_at')
            ->limit(8)
            ->with(['media', 'brand'])
            ->get();

        // Get root category and its children for display
        $rootCategory = $store->rootCategory;
        $featuredCategories = collect();

        if ($rootCategory) {
            $featuredCategories = Category::where('parent_id', $rootCategory->id)
                ->forStore($store->id)
                ->get();

            // Sort by position
            $positions = DB::table('category_store')
                ->where('store_id', $store->id)
                ->whereIn('category_id', $featuredCategories->pluck('id'))
                ->pluck('position', 'category_id');

            $featuredCategories = $featuredCategories->sortBy(fn ($c) => $positions[$c->id] ?? 999)->values()->take(6);
        }

        $brands = Brand::query()
            ->where('status', 'active')
            ->withCount('products')
            ->get()
            ->sortBy(fn ($b) => $b->getName())
            ->values()
            ->take(12);

        return view('home', [
            'pageType' => 'home',
            'featuredProducts' => $featuredProducts,
            'latestProducts' => $latestProducts,
            'featuredCategories' => $featuredCategories,
            'brands' => $brands,
        ]);
    }
}
