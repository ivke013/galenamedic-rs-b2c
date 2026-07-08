<?php

namespace PanCode\UserProfile\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'logout_other_sessions' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'current_password' => __('userprofile::userprofile.security.current_password'),
            'password' => __('userprofile::userprofile.security.new_password'),
        ];
    }

    protected function failedValidation(Validator $validator): void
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
            throw new HttpResponseException(
                response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()->toArray()], 422)
            );
        }
        throw new ValidationException(
            $validator,
            redirect()
                ->route(config('userprofile.route_name_prefix', 'admin.user-profile.') . 'overview')
                ->withFragment('tab-bezbednost')
                ->withErrors($validator)
                ->withInput($this->except(['password', 'password_confirmation', 'current_password']))
        );
    }
}
