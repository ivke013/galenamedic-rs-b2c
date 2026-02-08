<?php

namespace Modules\UserManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\UserManager\App\Http\Requests\StorePermissionRequest;
use Modules\UserManager\App\Http\Requests\UpdatePermissionRequest;
use Modules\UserManager\App\Services\PermissionService;
use Spatie\Permission\Models\Permission;

/**
 * Kontroler za CRUD dozvola (Spatie Permission): lista sa filterom po ulozi i pretragom, kreiranje, izmena, brisanje.
 */
class PermissionController extends Controller
{
    public function __construct(
        private PermissionService $permissionService
    ) {
        $this->middleware('usermanager.permission:permissions.view')->only(['index']);
        $this->middleware('usermanager.permission:permissions.create')->only(['create', 'store']);
        $this->middleware('usermanager.permission:permissions.update')->only(['edit', 'update']);
        $this->middleware('usermanager.permission:permissions.delete')->only(['destroy']);
    }

    public function index(Request $request): View
    {
        $permissions = $this->permissionService->paginateWithFilters(
            (int) $request->get('per_page', 15),
            [
                'search' => $request->get('q'),
                'role' => $request->get('role'),
            ]
        );

        $roles = $this->permissionService->getRoleNamesForFilter();

        return view('usermanager::permissions.index', compact('permissions', 'roles'));
    }

    public function create(): View
    {
        return view('usermanager::permissions.create');
    }

    public function store(StorePermissionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Permission::create([
            'name' => $validated['name'],
            'guard_name' => $validated['guard_name'] ?? 'web',
        ]);

        $this->permissionService->forgetCache();

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', __('usermanager::usermanager.permission_created'));
    }

    public function edit(Permission $permission): View
    {
        if ($permission->guard_name !== 'web') {
            abort(404);
        }

        return view('usermanager::permissions.edit', compact('permission'));
    }

    public function update(UpdatePermissionRequest $request, Permission $permission): RedirectResponse
    {
        if ($permission->guard_name !== 'web') {
            abort(404);
        }

        $validated = $request->validated();
        $permission->update([
            'name' => $validated['name'],
            'guard_name' => $validated['guard_name'] ?? 'web',
        ]);

        $this->permissionService->forgetCache();

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', __('usermanager::usermanager.permission_updated'));
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        if ($permission->guard_name !== 'web') {
            abort(404);
        }

        $permission->delete();
        $this->permissionService->forgetCache();

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', __('usermanager::usermanager.permission_deleted'));
    }
}
