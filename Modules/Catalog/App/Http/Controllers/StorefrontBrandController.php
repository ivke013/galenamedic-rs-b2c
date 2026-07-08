<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;

class StorefrontBrandController extends Controller
{
    public function index(Request $request): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        $search = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category');
        $viewMode = in_array($request->get('view'), ['grid', 'list']) ? $request->get('view') : 'grid';

        $query = Brand::query()->where('status', 'active');

        if ($store) {
            $query->withCount(['products' => fn ($q) => $q->where('enabled', true)->whereHas('stores', fn ($sq) => $sq->where('stores.id', $store->id))]);
        } else {
            $query->withCount('products');
        }

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        if ($categoryId && is_numeric($categoryId)) {
            $categoryId = (int) $categoryId;
            $query->whereHas('products', function ($q) use ($categoryId, $store) {
                $q->where('enabled', true)
                    ->whereHas('categories', fn ($cq) => $cq->where('categories.id', $categoryId));
                if ($store) {
                    $q->whereHas('stores', fn ($sq) => $sq->where('stores.id', $store->id));
                }
            });
        }

        $brands = $query->get()->sortBy(fn ($b) => $b->getName())->values();

        $categories = $this->getFilterCategories($store);
        $filters = ['q' => $search, 'category' => $categoryId, 'view' => $viewMode];

        $data = [
            'pageType' => 'brands',
            'brands' => $brands,
            'categories' => $categories,
            'filters' => $filters,
            'viewMode' => $viewMode,
        ];

        return view()->exists('storefront.brands') ? view('storefront.brands', $data) : view('catalog::storefront.brands', $data);
    }

    protected function getFilterCategories($store): array
    {
        $menuCategories = $store ? \Illuminate\Support\Facades\Cache::remember('menu_tree_'.$store->id, 300, fn () => Category::getMenuTree($store->id)) : collect();
        $flat = [];
        $flatten = function ($items, $level = 0) use (&$flatten, &$flat) {
            foreach ($items as $item) {
                $flat[] = ['id' => $item['id'], 'name' => $item['name'], 'level' => $level];
                if (! empty($item['children'])) {
                    $flatten($item['children'], $level + 1);
                }
            }
        };
        $flatten($menuCategories->all());

        return $flat;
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

        return view('catalog::storefront.brand', ['pageType' => 'brand', 'brand' => $brand]);
    }
}
