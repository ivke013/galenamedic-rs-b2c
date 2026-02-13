<?php

namespace Modules\UserManager\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Modules\UserManager\App\Support\Impersonation;
use Spatie\Permission\Models\Role;

/**
 * Validacija za kreiranje novog korisnika (admin forma).
 * Provera dozvole users.create; uloga mora biti jedna od dozvoljenih po hijerarhiji (filterAssignableRoles).
 */
class AdminStoreUserRequest extends FormRequest
{
    /** Korisnik (ili originalni admin pri impersonaciji) mora imati dozvolu users.create. */
    public function authorize(): bool
    {
        $actor = Impersonation::getEffectiveActor($this->user() instanceof User ? $this->user() : null, $this);

        return $actor?->can('users.create') ?? false;
    }

    /** Pravila za sva polja: obavezni name, email (jedinstven), opciona polja profila i adrese, uloga po hijerarhiji, status 1-3. */
    public function rules(): array
    {
        $actor = Impersonation::getEffectiveActor($this->user() instanceof User ? $this->user() : null, $this);
        $assignable = app(RoleHierarchyService::class)->filterAssignableRoles(
            $actor,
            Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray()
        );
        $roleRule = empty($assignable)
            ? ['nullable', 'string']
            : ['required', 'string', Rule::in(array_keys($assignable))];

        return [
            'name' => ['required', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => $roleRule,
            'status' => ['required', 'integer', Rule::in([1, 2, 3])],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', Rule::exists('countries', 'code')],
            'contact_1' => ['nullable', 'string', 'max:100'],
            'contact_2' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'jmbg' => ['nullable', 'string', 'size:13', 'regex:/^[0-9]{13}$/'],
        ];
    }

    /** Labele polja za poruke validacije. */
    public function attributes(): array
    {
        return [
            'name' => __('usermanager::usermanager.username'),
            'first_name' => __('usermanager::usermanager.first_name'),
            'last_name' => __('usermanager::usermanager.last_name'),
            'email' => __('usermanager::usermanager.email'),
            'role' => __('usermanager::usermanager.role'),
            'status' => __('usermanager::usermanager.status'),
            'address' => __('usermanager::usermanager.address'),
            'city' => __('usermanager::usermanager.city'),
            'zip_code' => __('usermanager::usermanager.zip_code'),
            'country' => __('usermanager::usermanager.country'),
            'contact_1' => __('usermanager::usermanager.contact_1'),
            'contact_2' => __('usermanager::usermanager.contact_2'),
            'website' => __('usermanager::usermanager.website'),
            'jmbg' => __('usermanager::usermanager.jmbg'),
        ];
    }
}
