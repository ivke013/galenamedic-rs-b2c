<?php

namespace Modules\UserProfile\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'notify_on_login' => ['boolean'],
            'notify_on_failed_login' => ['boolean'],
            'notify_on_password_change' => ['boolean'],
            'visibility_name' => ['nullable', 'in:public,logged_in,nobody'],
            'hide_email' => ['boolean'],
            'analytics_cookies_consent' => ['boolean'],
        ];
    }
}
