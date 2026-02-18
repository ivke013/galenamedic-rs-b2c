<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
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
        if (!$store) {
            abort(404);
        }

        // Get featured products for carousel (latest 5 active products)
        $featuredProducts = Product::query()
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->limit(5)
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
            'featuredProducts' => $featuredProducts,
            'featuredCategories' => $featuredCategories,
            'brands' => $brands,
        ]);
    }
}
