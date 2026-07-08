<?php

namespace App\Http\Resources\Storefront;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;
        $media = $this->getFirstMedia();
        $imageUrl = $media ? $media->getUrl() : null;
        if ($imageUrl && ! str_starts_with($imageUrl, 'http')) {
            $imageUrl = url($imageUrl);
        }

        $data = [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->getName(),
            'short_description' => $this->getShortDescription(),
            'description' => $this->getDescription(),
            'price' => (float) $this->price,
            'special_price' => $this->special_price ? (float) $this->special_price : null,
            'vat_rate' => (int) ($this->vat_rate ?? 0),
            'type' => $this->type,
            'url_path' => $this->getStorefrontPath($storeId),
            'image_url' => $imageUrl,
            'enabled' => $this->enabled,
        ];

        if ($this->relationLoaded('brand') && $this->brand) {
            $data['brand'] = new BrandResource($this->brand);
        }

        if ($this->relationLoaded('configurableChildren')) {
            $data['variants'] = ProductResource::collection($this->configurableChildren);
        }

        if ($this->relationLoaded('media') && $this->media && $this->media->isNotEmpty()) {
            $data['images'] = $this->media->map(function ($m) {
                $url = $m->getUrl();

                return str_starts_with($url, 'http') ? $url : url($url);
            })->values()->all();
        }

        return $data;
    }
}
