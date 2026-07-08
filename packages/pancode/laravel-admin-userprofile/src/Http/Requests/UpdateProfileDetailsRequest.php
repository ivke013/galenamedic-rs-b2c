<?php

namespace PanCode\UserProfile\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateProfileDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        $user = $this->user();
        $usersTable = config('userprofile.users_table', 'users');

        return [
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique($usersTable, 'email')->ignore($user->id)],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:255'],
            'contact_1' => ['nullable', 'string', 'max:100'],
            'contact_2' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'jmbg' => ['nullable', 'string', 'size:13', 'regex:/^[0-9]{13}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'first_name' => __('userprofile::userprofile.profile.fields.first_name'),
            'last_name' => __('userprofile::userprofile.profile.fields.last_name'),
            'email' => __('userprofile::userprofile.profile.fields.email'),
            'address' => __('userprofile::userprofile.profile.fields.address'),
            'city' => __('userprofile::userprofile.profile.fields.city'),
            'zip_code' => __('userprofile::userprofile.profile.fields.zip_code'),
            'country' => __('userprofile::userprofile.profile.fields.country'),
            'contact_1' => __('userprofile::userprofile.profile.fields.contact_1'),
            'contact_2' => __('userprofile::userprofile.profile.fields.contact_2'),
            'website' => __('userprofile::userprofile.profile.fields.website'),
            'jmbg' => __('userprofile::userprofile.profile.fields.jmbg'),
            'avatar' => __('userprofile::userprofile.profile.fields.avatar'),
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->wantsJson() || $this->ajax()) {
            throw new HttpResponseException(
                response()->json([
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors()->toArray(),
                ], 422)
            );
        }
        $this->session()->flash('open_edit_profile_modal', true);
        parent::failedValidation($validator);
    }

    protected function getRedirectUrl(): string
    {
        return route(config('userprofile.route_name_prefix', 'admin.user-profile.') . 'overview');
    }
}
