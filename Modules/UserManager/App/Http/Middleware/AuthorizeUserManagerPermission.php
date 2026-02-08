<?php

namespace Modules\UserManager\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Modules\UserManager\App\Support\Impersonation;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeUserManagerPermission
{
    public function __construct(
        private RoleHierarchyService $roleHierarchy
    ) {}

    /**
     * Handle an incoming request. Super Admin bypasses permission check.
     * When impersonating, uses original admin for permission check.
     *
     * @param  string  $permission  e.g. users.view, roles.create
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
