<?php

namespace Modules\UserProfile\App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Spatie\Permission\Models\Role;

/**
 * Validacija za izmenu detalja profila (modal "Izmeni profil"): ime, prezime, email, adresa, JMBG, avatar.
 * Kada admin edituje drugog korisnika (view_user_id), email unique provera je za tog korisnika, i opciono se dodaje polje role (po hijerarhiji).
 */
class UpdateProfileDetailsRequest extends FormRequest
{
    /** Dovoljno je biti ulogovan. */
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /**
     * Pravila za sva polja. userForEmailUnique = target korisnik (view_user_id ili ulogovani).
     * Ako se edituje drugi korisnik i akter sme da menja ulogu, dodaje se pravilo za role.
     */
    public function rules(): array
    {
        $userForEmailUnique = $this->user();
        if ($this->input('view_user_id') && ($target = User::find($this->input('view_user_id')))) {
            $userForEmailUnique = $target;
        }
        $rules = [
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userForEmailUnique->id ?? 0)],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', Rule::exists('countries', 'code')],
            'contact_1' => ['nullable', 'string', 'max:100'],
            'contact_2' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'jmbg' => ['nullable', 'string', 'size:13', 'regex:/^[0-9]{13}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ];
        if ($this->input('view_user_id') && $this->user() instanceof User) {
            $target = User::find($this->input('view_user_id'));
            if ($target && app(RoleHierarchyService::class)->canActOn($this->user(), $target) && $this->user()->can('users.update')) {
                $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
                $assignable = app(RoleHierarchyService::class)->filterAssignableRoles($this->user(), $allRoles);
                foreach ($target->roles->pluck('name') as $name) {
                    if (!isset($assignable[$name])) {
                        $assignable[$name] = $name;
                    }
                }
                $rules['role'] = empty($assignable) ? ['nullable', 'string'] : ['nullable', 'string', Rule::in(array_keys($assignable))];
            }
        }
        return $rules;
    }

    /** Labele polja za poruke validacije (prevodi). */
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

    /** Za AJAX/JSON vraća 422 sa JSON greškama; inače flash open_edit_profile_modal i standardni redirect. */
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
        return route('admin.user-profile.overview');
    }
}
