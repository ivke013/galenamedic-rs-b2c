<?php

namespace App\Http\Resources\Storefront;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $slug = $this->getSlugForStore($storeId);

        $media = $this->getFirstMedia('image');
        $imageUrl = $media ? $media->getUrl() : null;
        if ($imageUrl && ! str_starts_with($imageUrl, 'http')) {
            $imageUrl = url($imageUrl);
        }

        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $slug,
            'url_path' => $slug ? '/'.$slug : null,
            'image_url' => $imageUrl,
            'description_above' => $this->getDescriptionAbove($storeId),
            'description_below' => $this->getDescriptionBelow($storeId),
        ];

        if ($this->relationLoaded('children')) {
            $data['children'] = CategoryResource::collection($this->children);
        }

        if ($pivot) {
            $data['display_mode'] = $pivot->display_mode ?? null;
            $data['is_anchor'] = (bool) ($pivot->is_anchor ?? false);
        }

        return $data;
    }
}
