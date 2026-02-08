<?php

namespace Modules\UserManager\App\Services;

use Modules\UserManager\App\Models\User;

/**
 * Servis za hijerarhiju uloga: nivo uloge, ko sme da gleda/menja/obriše korisnika ili ulogu.
 * Konfiguracija: config('usermanager.role_hierarchy') (levels, super_admin_role_names, protected_from_delete_role_names).
 */
class RoleHierarchyService
{
    /** Nivoi uloga (ime => broj), veći broj = viša uloga. */
    protected array $levels;

    public function __construct()
    {
        $this->levels = config('usermanager.role_hierarchy.levels', []);
    }

    /**
     * Nivo uloge (veći = viši u hijerarhiji). Ako korisnik ima više uloga, vraća se najveći nivo.
     */
    public function getLevel(User $user): int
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

    /**
     * Da li je rola zaštićena (samo Super Admin sme da je menja – edit/update/delete).
     */
    public function isProtectedRole(\Spatie\Permission\Contracts\Role $role): bool
    {
        $names = config('usermanager.role_hierarchy.super_admin_role_names', ['Super Admin', 'super_admin']);
        return in_array($role->name, $names, true) || in_array(strtolower($role->name), array_map('strtolower', $names), true);
    }

    /**
     * Da li je rola zaštićena od brisanja (samo Super Admin sme da je obriše).
     * Admin može da menja Admin ulogu, ali je ne sme da obriše.
     */
    public function isProtectedFromDelete(\Spatie\Permission\Contracts\Role $role): bool
    {
        $names = config('usermanager.role_hierarchy.protected_from_delete_role_names', ['Super Admin', 'super_admin', 'Admin', 'admin']);
        return in_array($role->name, $names, true) || in_array(strtolower($role->name), array_map('strtolower', $names), true);
    }

    /**
     * Da li actor sme da menja (edit/update) datu ulogu.
     * Super Admin sme sve. Admin NE sme da menja Super Admin ulogu.
     */
    public function canModifyRole(?User $actor, \Spatie\Permission\Contracts\Role $role): bool
    {
        if (!$actor instanceof User) {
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

    /**
     * Da li actor sme da obriše datu ulogu.
     * Samo Super Admin sme da obriše Admin i Super Admin uloge.
     */
    public function canDeleteRole(?User $actor, \Spatie\Permission\Contracts\Role $role): bool
    {
        if (!$actor instanceof User) {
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

    /**
     * Da li je korisnik Super Admin (ne može ga niko obrisati iz UI-ja).
     */
    public function isSuperAdmin(User $user): bool
    {
        $names = config('usermanager.role_hierarchy.super_admin_role_names', ['Super Admin', 'super_admin']);
        foreach ($user->roles as $role) {
            if (in_array($role->name, $names, true) || in_array(strtolower($role->name), array_map('strtolower', $names), true)) {
                return true;
            }
        }
        return false;
    }

    protected function targetHasRole(User $target, string $roleName): bool
    {
        foreach ($target->roles as $role) {
            if (strcasecmp($role->name, $roleName) === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Da li actor SME da pregleda (view) target korisnika.
     * Super Admin uvek može. Admin može Manager/User (nivo); za Admin/Super Admin treba users.admin.view / users.super_admin.view.
     */
    public function canViewUser(User $actor, User $target): bool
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
        // Isti ili target viši – Admin vidi Admin samo ako ima admin_management.admin.view, Super Admin samo ako ima admin_management.super_admin.view
        if ($this->targetHasRole($target, 'Super Admin')) {
            return $actor->can('admin_management.super_admin.view');
        }
        if ($this->targetHasRole($target, 'Admin')) {
            return $actor->can('admin_management.admin.view');
        }
        return false;
    }

    /**
     * Da li actor SME da izmeni/upravlja (edit, update, toggle, reset) target korisnikom.
     * Super Admin uvek može. Admin može Manager/User (nivo); za Admin treba users.admin.update; za Super Admin nema dozvolu.
     */
    public function canActOn(User $actor, User $target, bool $allowSameUser = false): bool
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
        // Isti nivo – Admin može da menja Admin samo ako ima admin_management.admin.update
        if ($this->targetHasRole($target, 'Admin')) {
            return $actor->can('admin_management.admin.update');
        }
        // Admin ne može da menja Super Admin
        return false;
    }

    /**
     * Super Admin se nikada ne može obrisati. Admin može obrisati Manager/User (nivo). Admin može obrisati Admin samo ako ima users.admin.delete.
     */
    public function canDeleteUser(User $actor, User $target): bool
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

    /**
     * Uloge koje actor može dodeljivati pri kreiranju/izmeni korisnika.
     * Super Admin: sve uloge iz baze. Admin: sve sem Admin i Super Admin (Manager, User, Customer, custom).
     *
     * @param  array<string, string>  $allRoleNames  name => name (iz Role::pluck('name', 'name'))
     */
    public function assignableRoleNames(User $actor, array $allRoleNames = []): array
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
            if (!in_array(strtolower($name), $protectedNames, true)) {
                $assignable[] = $name;
            }
        }
        return $assignable;
    }

    /**
     * Filtrira listu imena uloga na one koje actor sme da dodeli.
     */
    public function filterAssignableRoles(User $actor, array $allRoleNames): array
    {
        $allowed = $this->assignableRoleNames($actor, $allRoleNames);
        if (empty($allowed)) {
            return [];
        }
        return array_filter($allRoleNames, fn ($_, $name) => in_array($name, $allowed, true), ARRAY_FILTER_USE_BOTH);
    }
}
