<?php

namespace Modules\UserManager\App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionService
{
    public function forgetCache(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Group permissions by prefix (e.g. users, roles, admin_management).
     *
     * @return array<string, array<int, \Spatie\Permission\Contracts\Permission>>
     */
    public function groupByPrefix(Collection $permissions): array
    {
        $grouped = [];
        foreach ($permissions as $permission) {
            $parts = explode('.', $permission->name);
            $prefix = $parts[0] ?? 'other';
            if (! isset($grouped[$prefix])) {
                $grouped[$prefix] = [];
            }
            $grouped[$prefix][] = $permission;
        }
        ksort($grouped);

        return $grouped;
    }

    public function getGroupedForRoles(): array
    {
        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get();

        return $this->groupByPrefix($permissions);
    }

    /**
     * @param  array{search?: string, role?: string, per_page?: int}  $filters
     */
    public function paginateWithFilters(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Permission::where('guard_name', 'web')->orderBy('name');

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $role = isset($filters['role']) ? trim((string) $filters['role']) : '';
        if ($role !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return array<string, string>
     */
    public function getRoleNamesForFilter(): array
    {
        return Role::where('guard_name', 'web')->orderBy('name')->pluck('name', 'name')->toArray();
    }
}
