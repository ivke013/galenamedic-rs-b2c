<?php

namespace App\Http\Resources\Storefront;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'items' => $this->resource['items'],
            'subtotal' => $this->resource['subtotal'],
            'subtotal_formatted' => $this->resource['subtotal_formatted'],
            'total_vat' => $this->resource['total_vat'],
            'total' => $this->resource['total'],
            'total_formatted' => $this->resource['total_formatted'],
            'item_count' => $this->resource['item_count'],
        ];
    }
}
