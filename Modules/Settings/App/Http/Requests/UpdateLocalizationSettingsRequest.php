<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLocalizationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.localization.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'default_language' => ['required', 'string', 'max:10'],
            'enabled_languages' => ['required', 'array', 'min:1'],
            'enabled_languages.*' => ['string', 'max:10'],
            'fallback_language' => ['required', 'string', 'max:10'],
            'auto_detect_locale' => ['boolean'],
            'admin_default_language' => ['required', 'string', 'max:10'],
            'admin_enabled_languages' => ['required', 'array', 'min:1'],
            'admin_enabled_languages.*' => ['string', 'max:10'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'auto_detect_locale' => $this->boolean('auto_detect_locale'),
        ]);
    }
}
