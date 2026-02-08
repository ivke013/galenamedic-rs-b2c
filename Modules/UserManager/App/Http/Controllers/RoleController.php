<?php

namespace Modules\UserManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(
        private RoleHierarchyService $roleHierarchy
    ) {
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('roles.view')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['index']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('roles.create')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['create', 'store']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('roles.update')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['edit', 'update']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('roles.delete')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['destroy']);
    }

    public function index(): View
    {
        $roles = Role::withoutGlobalScopes()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->withCount(['permissions', 'users'])
            ->with('permissions')
            ->get();

        $permissionsGrouped = $this->groupPermissionsByPrefix(Permission::where('guard_name', 'web')->orderBy('name')->get());

        $roleHierarchy = $this->roleHierarchy;
        return view('usermanager::roles.index', compact('roles', 'permissionsGrouped', 'roleHierarchy'));
    }

    public function create(): View
    {
        $permissionsGrouped = $this->groupPermissionsByPrefix(Permission::where('guard_name', 'web')->orderBy('name')->get());
        return view('usermanager::roles.create', compact('permissionsGrouped'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);
        if ($validator->fails()) {
            return redirect()->route('admin.roles.index')->withInput()->withErrors($validator)->with('open_modal', 'add');
        }
        $validated = $validator->validated();

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', __('usermanager::usermanager.role_created'));
    }

    public function edit(Role $role): View|RedirectResponse
    {
        if ($role->guard_name !== 'web') {
            abort(404);
        }
        $user = Auth::user();
        if ($user instanceof User && !$this->roleHierarchy->canModifyRole($user, $role)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_modify_super_admin_role'));
        }

        $permissionsGrouped = $this->groupPermissionsByPrefix(Permission::where('guard_name', 'web')->orderBy('name')->get());
        $role->load('permissions');
        $selectedPermissions = $role->permissions->pluck('name')->toArray();

        return view('usermanager::roles.edit', compact('role', 'permissionsGrouped', 'selectedPermissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->guard_name !== 'web') {
            abort(404);
        }
        $user = Auth::user();
        if ($user instanceof User && !$this->roleHierarchy->canModifyRole($user, $role)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_modify_super_admin_role'));
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255', 'unique:roles,name,' . $role->id],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);
        if ($validator->fails()) {
            return redirect()->route('admin.roles.index')->withInput()->withErrors($validator)->with('open_modal', 'update_' . $role->id);
        }
        $validated = $validator->validated();
        $permissions = $validated['permissions'] ?? [];

        // Admin ne sme da menja admin_management dozvole – samo Super Admin; ostavljamo postojeće
        if ($user instanceof User && !$this->roleHierarchy->isSuperAdmin($user)) {
            $role->load('permissions');
            $existingAdminMgmt = $role->permissions->pluck('name')->filter(fn (string $p) => str_starts_with($p, 'admin_management.'))->values()->toArray();
            $permissions = array_values(array_unique(array_merge(
                array_filter($permissions, fn (string $p) => !str_starts_with($p, 'admin_management.')),
                $existingAdminMgmt
            )));
        }

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($permissions);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', __('usermanager::usermanager.role_updated'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->guard_name !== 'web') {
            abort(404);
        }
        $user = Auth::user();
        if ($user instanceof User && !$this->roleHierarchy->canDeleteRole($user, $role)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_delete_admin_role'));
        }

        $role->delete();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', __('usermanager::usermanager.role_deleted'));
    }

    /**
     * Grupiše dozvole po prefiksu (npr. catalog, orders, settings).
     *
     * @return array<string, array<int, \Spatie\Permission\Contracts\Permission>>
     */
    private function groupPermissionsByPrefix($permissions): array
    {
        $grouped = [];
        foreach ($permissions as $permission) {
            $parts = explode('.', $permission->name);
            $prefix = $parts[0] ?? 'other';
            if (!isset($grouped[$prefix])) {
                $grouped[$prefix] = [];
            }
            $grouped[$prefix][] = $permission;
        }
        ksort($grouped);
        return $grouped;
    }
}
