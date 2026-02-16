<?php

namespace Modules\Store\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Store\App\Models\Store;

class UpdateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stores.update') ?? false;
    }

    public function rules(): array
    {
        /** @var Store $store */
        $store = $this->route('store');

        return [
            'name' => ['required', 'string', 'max:255'],
            'domain' => [
                'required',
                'string',
                'max:255',
                Rule::unique('stores', 'domain')->ignore($store->id),
                'regex:/^[a-zA-Z0-9]([a-zA-Z0-9.\-]*[a-zA-Z0-9])?$/',
            ],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('stores', 'code')->ignore($store->id), 'alpha_dash'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', Rule::exists('countries', 'code')],
            'currency' => ['nullable', Rule::exists('currencies', 'code')],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', Rule::in(\DateTimeZone::listIdentifiers())],
            'locale' => ['nullable', 'string', 'max:10', 'regex:/^[a-z]{2}(_[A-Z]{2})?$/'],
            'is_active' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
            'root_category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('store::store.store_name'),
            'domain' => __('store::store.domain'),
            'code' => __('store::store.store_code'),
            'email' => __('store::store.store_email'),
            'phone' => __('store::store.store_phone'),
            'address' => __('store::store.address'),
            'city' => __('store::store.city'),
            'zip_code' => __('store::store.zip_code'),
            'country' => __('store::store.country'),
            'currency' => __('store::store.currency'),
            'currency_symbol' => __('store::store.currency_symbol'),
            'timezone' => __('store::store.timezone'),
            'locale' => __('store::store.locale'),
        ];
    }
}
