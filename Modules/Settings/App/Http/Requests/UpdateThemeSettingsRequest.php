<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateThemeSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.theme.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'active_theme' => ['required', 'string', 'max:100'],
            'storefront_theme' => ['required', 'string', 'max:100'],
            'admin_theme' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'string', 'max:500'],
            'favicon' => ['nullable', 'string', 'max:500'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'secondary_color' => ['nullable', 'string', 'max:20'],
        ];
    }
}
