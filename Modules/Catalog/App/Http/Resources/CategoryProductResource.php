<?php

namespace Modules\Catalog\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Store\App\Models\Store;

/**
 * API Resource for product in category context.
 *
 * @mixin Product
 */
class CategoryProductResource extends JsonResource
{
    public function __construct(
        $resource,
        protected ?int $storeId = null,
    ) {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $product = $this->resource;
        $storeIdForUrl = $this->storeId ?? $request->query('store_id') ?? Store::query()->where('is_active', true)->orderBy('id')->value('id');
        $path = $storeIdForUrl
            ? UrlRewrite::where('entity_type', UrlRewrite::ENTITY_PRODUCT)
                ->where('entity_id', $product->id)
                ->where('store_id', $storeIdForUrl)
                ->value('request_path')
            : null;
        $path = $path ?: ($product->getSlug($storeIdForUrl) ? 'product/' . $product->getSlug($storeIdForUrl) : 'p/' . $product->id);
        $storefrontUrl = route('storefront.url', ['path' => $path]);
        $priceFormatted = $product->price !== null ? number_format((float) $product->price, 2, ',', ' ') : '—';

        return [
            'id' => $product->id,
            'name' => $product->getName(),
            'sku' => $product->sku ?? '—',
            'type' => $product->type ?? 'simple',
            'price' => $priceFormatted,
            'position' => $product->pivot?->position ?? 0,
            'edit_url' => route('catalog.products.edit', $product),
            'storefront_url' => $storefrontUrl,
        ];
    }
}
