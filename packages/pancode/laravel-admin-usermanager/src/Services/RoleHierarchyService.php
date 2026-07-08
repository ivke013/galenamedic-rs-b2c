<?php

namespace PanCode\UserManager\Services;

/**
 * Role hierarchy: level, who can view/edit/delete users or roles.
 */
class RoleHierarchyService
{
    protected array $levels;

    public function __construct()
    {
        $this->levels = config('usermanager.role_hierarchy.levels', []);
    }

    public function getLevel($user): int
    {
        $max = 0;
        foreach ($user->roles as $role) {
            $name = $role->name;
            $level = $this->levels[$name] ?? $this->levels[strtolower($name)] ?? 0;
            if ($level > $max) {
                $max = $level;
            }
        }
        return $max;
    }

    public function isProtectedRole(\Spatie\Permission\Contracts\Role $role): bool
    {
        $names = config('usermanager.role_hierarchy.super_admin_role_names', ['Super Admin', 'super_admin']);
        return in_array($role->name, $names, true) || in_array(strtolower($role->name), array_map('strtolower', $names), true);
    }

    public function isProtectedFromDelete(\Spatie\Permission\Contracts\Role $role): bool
    {
        $names = config('usermanager.role_hierarchy.protected_from_delete_role_names', ['Super Admin', 'super_admin', 'Admin', 'admin']);
        return in_array($role->name, $names, true) || in_array(strtolower($role->name), array_map('strtolower', $names), true);
    }

    public function canModifyRole($actor, \Spatie\Permission\Contracts\Role $role): bool
    {
        if (! $actor) {
            return false;
        }
        if ($this->isSuperAdmin($actor)) {
            return true;
        }
        if ($this->isProtectedRole($role)) {
            return false;
        }
        return true;
    }

    public function canDeleteRole($actor, \Spatie\Permission\Contracts\Role $role): bool
    {
        if (! $actor) {
            return false;
        }
        if ($this->isSuperAdmin($actor)) {
            return true;
        }
        if ($this->isProtectedFromDelete($role)) {
            return false;
        }
        return true;
    }

    public function isSuperAdmin($user): bool
    {
        $names = config('usermanager.role_hierarchy.super_admin_role_names', ['Super Admin', 'super_admin']);
        foreach ($user->roles as $role) {
            if (in_array($role->name, $names, true) || in_array(strtolower($role->name), array_map('strtolower', $names), true)) {
                return true;
            }
        }
        return false;
    }

    protected function targetHasRole($target, string $roleName): bool
    {
        foreach ($target->roles as $role) {
            if (strcasecmp($role->name, $roleName) === 0) {
                return true;
            }
        }
        return false;
    }

    public function canViewUser($actor, $target): bool
    {
        if ($this->isSuperAdmin($actor)) {
            return true;
        }
        if ($actor->id === $target->id) {
            return true;
        }
        $actorLevel = $this->getLevel($actor);
        $targetLevel = $this->getLevel($target);
        if ($actorLevel > $targetLevel) {
            return true;
        }
        if ($actorLevel < $targetLevel) {
            return false;
        }
        if ($this->targetHasRole($target, 'Super Admin')) {
            return $actor->can('admin_management.super_admin.view');
        }
        if ($this->targetHasRole($target, 'Admin')) {
            return $actor->can('admin_management.admin.view');
        }
        return false;
    }

    public function canActOn($actor, $target, bool $allowSameUser = false): bool
    {
        if ($this->isSuperAdmin($actor)) {
            return true;
        }
        if ($actor->id === $target->id) {
            return $allowSameUser;
        }
        $actorLevel = $this->getLevel($actor);
        $targetLevel = $this->getLevel($target);
        if ($actorLevel > $targetLevel) {
            return true;
        }
        if ($actorLevel < $targetLevel) {
            return false;
        }
        if ($this->targetHasRole($target, 'Admin')) {
            return $actor->can('admin_management.admin.update');
        }
        return false;
    }

    public function canDeleteUser($actor, $target): bool
    {
        if ($this->isSuperAdmin($target)) {
            return false;
        }
        if ($this->isSuperAdmin($actor)) {
            return true;
        }
        $actorLevel = $this->getLevel($actor);
        $targetLevel = $this->getLevel($target);
        if ($actorLevel > $targetLevel) {
            return true;
        }
        if ($actorLevel < $targetLevel) {
            return false;
        }
        if ($this->targetHasRole($target, 'Admin')) {
            return $actor->can('admin_management.admin.delete');
        }
        return false;
    }

    public function assignableRoleNames($actor, array $allRoleNames = []): array
    {
        if (empty($allRoleNames)) {
            return [];
        }
        if ($this->isSuperAdmin($actor)) {
            return array_keys($allRoleNames);
        }
        $protectedNames = array_map('strtolower', config('usermanager.role_hierarchy.protected_from_delete_role_names', ['Super Admin', 'super_admin', 'Admin', 'admin']));
        $assignable = [];
        foreach (array_keys($allRoleNames) as $name) {
            if (! in_array(strtolower($name), $protectedNames, true)) {
                $assignable[] = $name;
            }
        }
        return $assignable;
    }

    public function filterAssignableRoles($actor, array $allRoleNames): array
    {
        $allowed = $this->assignableRoleNames($actor, $allRoleNames);
        if (empty($allowed)) {
            return [];
        }
        return array_filter($allRoleNames, fn ($_, $name) => in_array($name, $allowed, true), ARRAY_FILTER_USE_BOTH);
    }
}
