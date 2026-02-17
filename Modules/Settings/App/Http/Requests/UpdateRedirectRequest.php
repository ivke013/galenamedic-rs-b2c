<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\App\Models\UrlRewrite;

class UpdateRedirectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.redirects.*') ?? false;
    }

    public function rules(): array
    {
        $id = (int) $this->route('id');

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
                    if ($storeId > 0 && !$this->isPathAvailableForUpdate($path, $storeId)) {
                        $fail(__('settings::settings.redirect_from_taken'));
                    }
                },
            ],
            'to_path' => [
                'required_unless:redirect_type,404,410',
                'nullable',
                'string',
                'max:500',
                'regex:/^[a-z0-9\-\/]*$/i',
                Rule::excludeIf(fn () => in_array((int) $this->redirect_type, [404, 410], true)),
                'different:from_path',
            ],
            'store_id' => ['required', 'integer', Rule::exists('stores', 'id')],
            'redirect_type' => ['required', 'integer', Rule::in([301, 302, 307, 308, 404, 410])],
        ];
    }

    protected function isPathAvailableForUpdate(string $path, int $storeId): bool
    {
        return app(\Modules\Settings\App\Services\RedirectSettingsService::class)
            ->isPathAvailableForRedirect($path, $storeId);
    }

    protected function prepareForValidation(): void
    {
        $toPath = $this->input('to_path');
        $this->merge([
            'from_path' => trim($this->input('from_path', ''), '/'),
            'to_path' => $toPath !== null && $toPath !== '' ? trim($toPath, '/') : null,
        ]);
    }
}
