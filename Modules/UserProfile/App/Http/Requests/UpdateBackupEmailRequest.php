<?php

namespace Modules\UserProfile\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBackupEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        $user = $this->user();

        return [
            'backup_email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                function ($attribute, $value, $fail) use ($user) {
                    if ($value && strcasecmp($value, $user->email ?? '') === 0) {
                        $fail(__('userprofile::userprofile.recovery.backup_email_same_as_primary'));
                    }
                },
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'backup_email' => __('userprofile::userprofile.recovery.backup_email'),
        ];
    }
}
