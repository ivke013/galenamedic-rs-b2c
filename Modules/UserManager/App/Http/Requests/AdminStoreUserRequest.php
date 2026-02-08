<?php

namespace Modules\UserManager\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Modules\UserManager\App\Support\Impersonation;
use Spatie\Permission\Models\Role;

class AdminStoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = Impersonation::getEffectiveActor($this->user() instanceof User ? $this->user() : null, $this);

        return $actor?->can('users.create') ?? false;
    }

    public function rules(): array
    {
        $actor = Impersonation::getEffectiveActor($this->user() instanceof User ? $this->user() : null, $this);
        $assignable = app(RoleHierarchyService::class)->filterAssignableRoles(
            $actor,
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
