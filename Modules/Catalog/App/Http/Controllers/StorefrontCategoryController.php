<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;

class StorefrontCategoryController extends Controller
{
    /**
     * Show category page by slug for current store.
     */
    public function show(Request $request, string $slug): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $slug = \Illuminate\Support\Str::slug($slug) ?: 'category';
        $category = Category::query()
            ->forStore($store->id)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id)->where('category_store.slug', $slug))
            ->with(['children' => fn ($q) => $q->forStore($store->id)])
            ->firstOrFail();

        $pivot = $category->storePivot($store->id);
        $displayMode = $pivot->display_mode ?? Category::DISPLAY_PRODUCTS_AND_PAGE;
        $sortBy = $pivot->sort_by ?? Category::SORT_POSITION;

        $products = collect();
        if (in_array($displayMode, [Category::DISPLAY_PRODUCTS, Category::DISPLAY_PRODUCTS_AND_PAGE])) {
            $q = $category->products()->where('products.status', 'active');
            $products = match ($sortBy) {
                Category::SORT_PRICE => $q->orderBy('products.price')->get(),
                Category::SORT_NEWEST => $q->orderByDesc('products.created_at')->get(),
                Category::SORT_NAME => $q->orderBy('products.name')->get(),
                default => $q->orderBy('product_category.position')->get(),
            };
        }

        return view('category', [
            'category' => $category,
            'products' => $products,
            'displayMode' => $displayMode,
        ]);
    }
}
