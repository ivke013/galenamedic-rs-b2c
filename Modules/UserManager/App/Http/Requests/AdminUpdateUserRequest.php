<?php

namespace Modules\UserManager\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Modules\UserManager\App\Support\Impersonation;
use Spatie\Permission\Models\Role;

/**
 * @deprecated Izmena korisnika se sada radi isključivo preko UserProfile overview (Edit Profile modal).
 *             Klasa ostaje za eventualnu API upotrebu; u web rutama se više ne koristi.
 */
class AdminUpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = Impersonation::getEffectiveActor($this->user() instanceof User ? $this->user() : null, $this);

        return $actor?->can('users.update') ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('user');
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
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'status' => ['nullable', 'integer', Rule::in([1, 2, 3])],
            'role' => $roleRule,
        ];
    }
}
