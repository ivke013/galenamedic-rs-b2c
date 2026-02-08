<?php

namespace Modules\UserManager\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Spatie\Permission\Models\Role;

class AdminStoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.create') ?? false;
    }

    public function rules(): array
    {
        $assignable = app(RoleHierarchyService::class)->filterAssignableRoles(
            $this->user(),
            Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray()
        );
        $roleRule = empty($assignable)
            ? ['nullable', 'string']
            : ['nullable', 'string', Rule::in(array_keys($assignable))];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => $roleRule,
        ];
    }
}
