<?php

namespace Modules\UserProfile\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePrivacySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'visibility_name' => ['nullable', 'in:public,logged_in,nobody'],
            'hide_email' => ['boolean'],
            'analytics_cookies_consent' => ['boolean'],
        ];
    }
}
