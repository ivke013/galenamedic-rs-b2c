<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Product;

class StorefrontProductController extends Controller
{
    /**
     * Show product page by ID.
     */
    public function showById(Request $request, int $productId): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $product = Product::query()
            ->with(['brand', 'configurableAttributes.values', 'parent'])
            ->where('id', $productId)
            ->where('enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->firstOrFail();

        // If this is a variant (child) of a configurable product, show the parent page
        if ($product->parent_id && $product->parent && $product->parent->type === Product::TYPE_CONFIGURABLE) {
            $parent = $product->parent;
            if ($parent->enabled && $parent->stores()->where('stores.id', $store->id)->exists()) {
                $product = Product::query()
                    ->with(['brand', 'configurableAttributes.values'])
                    ->where('id', $parent->id)
                    ->where('enabled', true)
                    ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
                    ->firstOrFail();
            }
        }

        if ($product->isConfigurable()) {
            $configAttrIds = $product->configurableAttributes->pluck('id')->toArray();
            $childrenQuery = $product->children()
                ->where('products.enabled', true)
                ->with(['attributes' => fn ($aq) => empty($configAttrIds)
                    ? $aq
                    : $aq->whereIn('attributes.id', $configAttrIds)])
                ->orderBy('products.id');
            $product->setRelation('configurableChildren', $childrenQuery->get());
        }

        $relatedProducts = $product->relatedProducts()
            ->where('products.enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->get();

        return view('product', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
