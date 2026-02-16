<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Store\App\Models\Store;

class StoreRedirectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.redirects.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'from_path' => [
                'required',
                'string',
                'max:500',
                'regex:/^[a-z0-9\-\/]+$/i',
                function ($attribute, $value, $fail) {
                    $path = trim($value, '/');
                    if ($path === '') {
                        $fail(__('settings::settings.redirect_from_required'));
                        return;
                    }
                    $storeId = (int) $this->input('store_id');
                    if ($storeId > 0 && !$this->isPathAvailableForRedirect($path, $storeId)) {
                        $fail(__('settings::settings.redirect_from_taken'));
                    }
                },
            ],
            'to_path' => ['required', 'string', 'max:500', 'regex:/^[a-z0-9\-\/]+$/i', 'different:from_path'],
            'store_id' => ['required', 'integer', Rule::exists('stores', 'id')],
            'redirect_type' => ['required', 'integer', Rule::in([301, 302])],
        ];
    }

    protected function isPathAvailableForRedirect(string $path, int $storeId): bool
    {
        $service = app(\Modules\Settings\App\Services\RedirectSettingsService::class);
        return $service->isPathAvailableForRedirect($path, $storeId);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'from_path' => trim($this->input('from_path', ''), '/'),
            'to_path' => trim($this->input('to_path', ''), '/'),
        ]);
    }
}
