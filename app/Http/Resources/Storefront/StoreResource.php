<?php

namespace App\Http\Resources\Storefront;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'domain' => $this->domain,
            'currency' => $this->currency,
            'currency_symbol' => $this->currency_symbol,
            'locale' => $this->locale,
            'timezone' => $this->timezone,
        ];
    }
}
