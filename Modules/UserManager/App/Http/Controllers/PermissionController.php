<?php

namespace Modules\UserManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\UserManager\App\Http\Requests\StorePermissionRequest;
use Modules\UserManager\App\Http\Requests\UpdatePermissionRequest;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!Auth::user()?->can('permissions.view')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['index']);
        $this->middleware(function ($request, $next) {
            if (!Auth::user()?->can('permissions.create')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['create', 'store']);
        $this->middleware(function ($request, $next) {
            if (!Auth::user()?->can('permissions.update')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['edit', 'update']);
        $this->middleware(function ($request, $next) {
            if (!Auth::user()?->can('permissions.delete')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['destroy']);
    }

    public function index(Request $request): View
    {
        $query = Permission::where('guard_name', 'web')
            ->orderBy('name');

        if ($search = trim((string) $request->get('q'))) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($role = trim((string) $request->get('role'))) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        $permissions = $query->paginate((int) $request->get('per_page', 15))->withQueryString();

        $roles = Role::where('guard_name', 'web')->orderBy('name')->pluck('name', 'name')->toArray();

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

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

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

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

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
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', __('usermanager::usermanager.permission_deleted'));
    }
}
