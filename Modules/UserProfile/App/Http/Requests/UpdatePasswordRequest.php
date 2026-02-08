<?php

namespace Modules\UserProfile\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        $rules = [
            'password' => ['required', 'confirmed', Password::defaults()],
            'logout_other_sessions' => ['boolean'],
        ];
        if (!$this->filled('view_user_id')) {
            $rules['current_password'] = ['required', 'current_password'];
        }
        return $rules;
    }

    public function attributes(): array
    {
        return [
            'current_password' => __('userprofile::userprofile.security.current_password'),
            'password' => __('userprofile::userprofile.security.new_password'),
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        $user = $this->user();
        if ($user) {
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties([
                    'reason' => 'validation_failed',
                    'errors' => $validator->errors()->toArray(),
                    'ip' => $this->ip(),
                ])
                ->log('failed password change');
        }
        if ($this->wantsJson() || $this->ajax()) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()->toArray()], 422)
            );
        }
        throw new \Illuminate\Validation\ValidationException($validator, redirect()
            ->route('admin.user-profile.overview')
            ->withFragment('tab-bezbednost')
            ->withErrors($validator)
            ->withInput($this->except(['password', 'password_confirmation', 'current_password'])));
    }
}
