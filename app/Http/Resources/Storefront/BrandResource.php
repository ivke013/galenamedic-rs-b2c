<?php

namespace App\Http\Resources\Storefront;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;

        return [
            'id' => $this->id,
            'name' => $this->getName(),
            'slug' => $this->getSlug(),
            'url_path' => $this->getStorefrontPath($storeId),
            'logo_url' => $this->getFirstMediaUrl('logo') ? url((string) $this->getFirstMediaUrl('logo')) : null,
        ];
    }
}
