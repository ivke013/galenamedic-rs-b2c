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
        $allowed = config('localization.available_admin_languages', ['en', 'sr']);
        return [
            'admin_default_language' => ['required', 'string', 'max:10', \Illuminate\Validation\Rule::in($allowed)],
        ];
    }
}
