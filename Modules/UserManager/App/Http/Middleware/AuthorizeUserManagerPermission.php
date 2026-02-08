<?php

namespace Modules\UserManager\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Modules\UserManager\App\Support\Impersonation;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware za proveru dozvole u UserManager modulu.
 * Alias: usermanager.permission (npr. usermanager.permission:users.view).
 * Super Admin preskače proveru. Pri impersonaciji provera se radi za originalnog admina.
 *
 * @param string $permission Npr. users.view, roles.create, permissions.update
 */
class AuthorizeUserManagerPermission
{
    public function __construct(
        private RoleHierarchyService $roleHierarchy
    ) {}

    /**
     * Proverava da li korisnik ima datu dozvolu. Super Admin uvek prolazi.
     * Pri impersonaciji gleda se originalni admin (getEffectiveActor).
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $currentUser = Auth::user();
        $user = Impersonation::getEffectiveActor($currentUser instanceof User ? $currentUser : null, $request);

        if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
            return $next($request);
        }

        if (! $user?->can($permission)) {
            abort(403, __('This action is unauthorized.'));
        }

        return $next($request);
    }
}
