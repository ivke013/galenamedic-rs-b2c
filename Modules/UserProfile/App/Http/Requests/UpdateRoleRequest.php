<?php

namespace Modules\UserProfile\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Spatie\Permission\Models\Role;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->userForUpdate();
        if (!$user) {
            return false;
        }
        $actor = $this->user();
        return $actor instanceof User && app(RoleHierarchyService::class)->canActOn($actor, $user) && $actor->can('users.update');
    }

    private function userForUpdate(): ?User
    {
        $viewUserId = $this->input('view_user_id');
        if ($viewUserId && ($u = User::find($viewUserId))) {
            return $u;
        }
        return $this->user() instanceof User ? $this->user() : null;
    }

    public function rules(): array
    {
        $actor = $this->user();
        $target = $this->userForUpdate();
        if (!$actor instanceof User || !$target) {
            return ['role' => ['nullable', 'string']];
        }
        $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $assignable = app(RoleHierarchyService::class)->filterAssignableRoles($actor, $allRoles);
        foreach ($target->roles->pluck('name') as $name) {
            if (!isset($assignable[$name])) {
                $assignable[$name] = $name;
            }
        }
        $roleRule = empty($assignable)
            ? ['nullable', 'string']
            : ['nullable', 'string', Rule::in(array_keys($assignable))];

        return ['role' => $roleRule];
    }
}
