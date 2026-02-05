<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.payments.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'stripe_enabled' => ['boolean'],
            'stripe_public_key' => ['nullable', 'string', 'max:255'],
            'stripe_secret_key' => ['nullable', 'string', 'max:255'],
            'paypal_enabled' => ['boolean'],
            'paypal_client_id' => ['nullable', 'string', 'max:255'],
            'paypal_secret' => ['nullable', 'string', 'max:255'],
            'cash_on_delivery_enabled' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'stripe_enabled' => $this->boolean('stripe_enabled'),
            'paypal_enabled' => $this->boolean('paypal_enabled'),
            'cash_on_delivery_enabled' => $this->boolean('cash_on_delivery_enabled'),
        ]);
    }
}
