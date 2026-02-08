<?php

namespace Modules\UserManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\UserManager\App\Http\Requests\StoreRoleRequest;
use Modules\UserManager\App\Http\Requests\UpdateRoleRequest;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\PermissionService;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Spatie\Permission\Models\Role;

/**
 * Kontroler za upravljanje ulogama (Spatie Permission).
 * Lista uloga sa brojem dozvola i korisnika, kreiranje, izmena, brisanje.
 * Hijerarhija: samo Super Admin sme da menja Super Admin ulogu; samo Super Admin sme da obriše Admin ulogu.
 */
class RoleController extends Controller
{
    public function __construct(
        private PermissionService $permissionService,
        private RoleHierarchyService $roleHierarchy
    ) {
        $this->middleware('usermanager.permission:roles.view')->only(['index']);
        $this->middleware('usermanager.permission:roles.create')->only(['create', 'store']);
        $this->middleware('usermanager.permission:roles.update')->only(['edit', 'update']);
        $this->middleware('usermanager.permission:roles.delete')->only(['destroy']);
    }

    /** Lista uloga (guard web) sa paginacijom, brojem dozvola i korisnika, grupisane dozvole za checkbox liste. */
    public function index(Request $request): View
    {
        $roles = Role::withoutGlobalScopes()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->withCount(['permissions', 'users'])
            ->with('permissions')
            ->paginate((int) $request->get('per_page', 15))
            ->withQueryString();

        $permissionsGrouped = $this->permissionService->getGroupedForRoles();
        $roleHierarchy = $this->roleHierarchy;

        return view('usermanager::roles.index', compact('roles', 'permissionsGrouped', 'roleHierarchy'));
    }

    /** Forma za novu ulogu – dozvole grupisane po modulu. */
    public function create(): View
    {
        $permissionsGrouped = $this->permissionService->getGroupedForRoles();

        return view('usermanager::roles.create', compact('permissionsGrouped'));
    }

    /** Kreiranje uloge (ime, guard web) i dodela izabranih dozvola. */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', __('usermanager::usermanager.role_created'));
    }

    /** Forma za izmenu uloge. Provera hijerarhije: ne sme se menjati Super Admin uloga ako nisi Super Admin. */
    public function edit(Role $role): View|RedirectResponse
    {
        if ($role->guard_name !== 'web') {
            abort(404);
        }
        $user = Auth::user();
        if ($user instanceof User && !$this->roleHierarchy->canModifyRole($user, $role)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_modify_super_admin_role'));
        }

        $permissionsGrouped = $this->permissionService->getGroupedForRoles();
        $role->load('permissions');
        $selectedPermissions = $role->permissions->pluck('name')->toArray();

        return view('usermanager::roles.edit', compact('role', 'permissionsGrouped', 'selectedPermissions'));
    }

    /** Ažuriranje imena uloge i dozvola. Admin ne sme da menja admin_management dozvole – ostaju postojeće. */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->guard_name !== 'web') {
            abort(404);
        }
        $user = Auth::user();
        if ($user instanceof User && !$this->roleHierarchy->canModifyRole($user, $role)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_modify_super_admin_role'));
        }

        $validated = $request->validated();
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

        $this->permissionService->forgetCache();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', __('usermanager::usermanager.role_updated'));
    }

    /** Brisanje uloge. Samo Super Admin sme da obriše Admin ulogu. */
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
        $this->permissionService->forgetCache();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', __('usermanager::usermanager.role_deleted'));
    }

}
