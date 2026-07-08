<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductResource;
use Illuminate\Http\JsonResponse;
use Modules\Catalog\App\Models\Product;

class ProductController extends Controller
{
    /**
     * Get product by ID.
     */
    public function show(int $id): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $product = Product::query()
            ->with(['brand', 'configurableAttributes.values', 'parent', 'media'])
            ->where('id', $id)
            ->where('enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        if ($product->parent_id && $product->parent && $product->parent->type === Product::TYPE_CONFIGURABLE) {
            $parent = $product->parent;
            if ($parent->enabled && $parent->stores()->where('stores.id', $store->id)->exists()) {
                $product = Product::query()
                    ->with(['brand', 'configurableAttributes.values', 'parent', 'media'])
                    ->where('id', $parent->id)
                    ->where('enabled', true)
                    ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
                    ->firstOrFail();
            }
        }

        if ($product->isConfigurable()) {
            $variants = $product->productVariants()
                ->where('enabled', true)
                ->with(['attributes', 'media'])
                ->orderBy('position')
                ->get();
            $product->setRelation('configurableChildren', $variants);
        }

        if ($product->isGrouped()) {
            $grouped = $product->groupedProducts()
                ->where('products.enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
                ->with('media')
                ->orderBy('product_grouped.position')
                ->get();
            $product->setRelation('groupedProductsList', $grouped);
        }

        $relatedProducts = $product->relatedProducts()
            ->where('products.enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->with(['media', 'brand'])
            ->get();

        $data = (new ProductResource($product))->toArray(request());
        $data['related_products'] = ProductResource::collection($relatedProducts);

        if ($product->relationLoaded('groupedProductsList')) {
            $data['grouped_products'] = ProductResource::collection($product->groupedProductsList);
        }

        return response()->json($data);
    }
}
