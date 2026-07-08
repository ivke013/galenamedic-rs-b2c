<?php

namespace PanCode\UserManager\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PanCode\UserManager\Services\RoleHierarchyService;
use PanCode\UserManager\Support\Impersonation;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeUserManagerPermission
{
    public function __construct(
        private RoleHierarchyService $roleHierarchy
    ) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $currentUser = Auth::user();
        $user = Impersonation::getEffectiveActor($currentUser, $request);

        if ($user && $this->roleHierarchy->isSuperAdmin($user)) {
            return $next($request);
        }

        if (! $user?->can($permission)) {
            abort(403, __('This action is unauthorized.'));
        }

        return $next($request);
    }
}
