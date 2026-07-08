<?php

namespace PanCode\UserManager\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use PanCode\UserManager\Services\RoleHierarchyService;
use PanCode\UserManager\Support\Impersonation;
use Spatie\Permission\Models\Role;

class AdminStoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = Impersonation::getEffectiveActor($this->user(), $this);
        return $actor?->can('users.create') ?? false;
    }

    public function rules(): array
    {
        $actor = Impersonation::getEffectiveActor($this->user(), $this);
        $assignable = app(RoleHierarchyService::class)->filterAssignableRoles(
            $actor,
            Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray()
        );
        $roleRule = empty($assignable)
            ? ['nullable', 'string']
            : ['required', 'string', Rule::in(array_keys($assignable))];

        $usersTable = config('usermanager.users_table', 'users');

        return [
            'name' => ['required', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:' . $usersTable . ',email'],
            'role' => $roleRule,
            'status' => ['required', 'integer', Rule::in([1, 2, 3])],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:255'],
            'contact_1' => ['nullable', 'string', 'max:100'],
            'contact_2' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'jmbg' => ['nullable', 'string', 'size:13', 'regex:/^[0-9]{13}$/'],
        ];
    }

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
