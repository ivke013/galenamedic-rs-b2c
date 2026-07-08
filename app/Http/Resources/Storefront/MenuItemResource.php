<?php

namespace App\Http\Resources\Storefront;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $url = $this->resolveUrl();

        $data = [
            'id' => $this->id,
            'label' => $this->label,
            'url' => $url,
            'type' => $this->type,
            'open_in_new_tab' => $this->open_in_new_tab,
            'entity_id' => $this->entity_id,
            'entity_type' => $this->entity_type,
        ];

        if ($this->relationLoaded('children') && $this->children->isNotEmpty()) {
            $data['children'] = MenuItemResource::collection($this->children);
        }

        return $data;
    }
}
