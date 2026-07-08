<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts access to admin panel (/dashboard, /admin/*) to users who are allowed to access admin.
 * Customers (e.g. role "User" or no admin permission) are silently redirected to account (storefront).
 * Only users with role "Super Admin", "Manager", or permission "users.view" can access admin.
 *
 * @see user_can_access_admin() in app/Helpers/helpers.php
 */
class EnsureUserCanAccessAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isAdminOrDashboardRequest($request)) {
            return $next($request);
        }

        if (! $request->user()) {
            return $next($request);
        }

        if (! user_can_access_admin($request->user())) {
            return redirect()->route('account.index');
        }

        return $next($request);
    }

    private function isAdminOrDashboardRequest(Request $request): bool
    {
        return $request->is('admin*') || $request->is('dashboard');
    }
}
