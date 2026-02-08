<?php

namespace Modules\UserManager\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Spatie\Permission\Models\Role;

class AdminUpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.update') ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $assignable = app(RoleHierarchyService::class)->filterAssignableRoles(
            $this->user(),
            Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray()
        );
        $roleRule = empty($assignable)
            ? ['nullable', 'string']
            : ['nullable', 'string', Rule::in(array_keys($assignable))];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'status' => ['nullable', 'integer', Rule::in([1, 2, 3])],
            'role' => $roleRule,
        ];
    }
}
