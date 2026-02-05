<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.notifications.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'email_notifications_enabled' => ['boolean'],
            'email_from_address' => ['required', 'email'],
            'email_from_name' => ['required', 'string', 'max:255'],
            'sms_notifications_enabled' => ['boolean'],
            'sms_provider' => ['nullable', 'string', 'max:100'],
            'sms_api_key' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email_notifications_enabled' => $this->boolean('email_notifications_enabled'),
            'sms_notifications_enabled' => $this->boolean('sms_notifications_enabled'),
        ]);
    }
}
