<?php

namespace PanCode\UserManager\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionService
{
    public function forgetCache(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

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

    public function paginateWithFilters(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Permission::where('guard_name', 'web')->orderBy('name');
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }
        $role = isset($filters['role']) ? trim((string) $filters['role']) : '';
        if ($role !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }
        return $query->paginate($perPage)->withQueryString();
    }

    public function getRoleNamesForFilter(): array
    {
        return Role::where('guard_name', 'web')->orderBy('name')->pluck('name', 'name')->toArray();
    }
}
