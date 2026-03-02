<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Inventory\App\Models\InventoryStock;

class ProductPickerController extends Controller
{
    /**
     * Search products for adjustment/transfer item picker.
     * Returns parent products (simple + configurable) with variants for configurable.
     * When warehouse_id is provided (transfers): only products that exist in that warehouse, with available qty.
     */
    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(50, max(10, (int) $request->input('per_page', 20)));
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null;

        $query = Product::query()
            ->whereNull('parent_id')
            ->with(['media', 'productVariants.media']);

        if ($warehouseId) {
            $productIdsInWarehouse = InventoryStock::query()
                ->where('warehouse_id', $warehouseId)
                ->distinct()
                ->pluck('product_id')
                ->toArray();
            $query->whereIn('id', $productIdsInWarehouse ?: [0]);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('sku', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
        }

        $products = $query->orderBy('sku')
            ->skip(($page - 1) * $perPage)
            ->take($perPage + 1)
            ->get();

        $hasMore = $products->count() > $perPage;
        if ($hasMore) {
            $products = $products->take($perPage);
        }

        $stockMap = [];
        if ($warehouseId) {
            $productIds = $products->pluck('id')->toArray();
            $stocks = InventoryStock::query()
                ->where('warehouse_id', $warehouseId)
                ->whereIn('product_id', $productIds)
                ->get();
            foreach ($stocks as $s) {
                $key = $s->product_id . ':' . ($s->product_variant_id ?? 0);
                $stockMap[$key] = max(0, (int) $s->on_hand - (int) $s->reserved);
            }
        }

        $items = [];
        foreach ($products as $product) {
            $name = is_array($product->name) ? ($product->name['en'] ?? reset($product->name) ?? '') : ($product->name ?? '');
            $imageUrl = $product->getImageUrl();

            if ($product->type === Product::TYPE_CONFIGURABLE && $product->productVariants->isNotEmpty()) {
                foreach ($product->productVariants as $variant) {
                    $key = $product->id . ':' . $variant->id;
                    $available = $warehouseId ? ($stockMap[$key] ?? null) : null;
                    if ($warehouseId && $available === null) {
                        continue;
                    }
                    $variantSku = $variant->sku ?? $product->sku;
                    $variantLabel = $variantSku !== $name ? $name . ' (' . $variantSku . ')' : $name;
                    $items[] = [
                        'product_id' => $product->id,
                        'product_variant_id' => $variant->id,
                        'sku' => $variantSku,
                        'name' => $variantLabel,
                        'image_url' => $variant->getImageUrl() ?? $imageUrl,
                        'price' => (float) ($variant->price ?? $product->price),
                        'type' => $product->type,
                        'available' => $available ?? 0,
                    ];
                }
            } else {
                $key = $product->id . ':0';
                $available = $warehouseId ? ($stockMap[$key] ?? null) : null;
                if ($warehouseId && $available === null) {
                    continue;
                }
                $items[] = [
                    'product_id' => $product->id,
                    'product_variant_id' => null,
                    'sku' => $product->sku,
                    'name' => $name,
                    'image_url' => $imageUrl,
                    'price' => (float) $product->price,
                    'type' => $product->type ?? Product::TYPE_SIMPLE,
                    'available' => $available ?? 0,
                ];
            }
        }

        return response()->json([
            'items' => $items,
            'has_more' => $hasMore,
            'page' => $page,
        ]);
    }
}
