<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShippingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.shipping.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'default_shipping_method' => ['required', 'string', 'max:100'],
            'flat_rate_cost' => ['required', 'integer', 'min:0'],
            'free_shipping_minimum' => ['required', 'integer', 'min:0'],
            'courier_api_enabled' => ['boolean'],
            'courier_api_endpoint' => ['nullable', 'string', 'max:500'],
            'courier_api_key' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'courier_api_enabled' => $this->boolean('courier_api_enabled'),
        ]);
    }
}
