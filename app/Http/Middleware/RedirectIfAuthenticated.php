<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     * Redirects authenticated users: admin login → dashboard; customer login → account or dashboard based on role.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                if ($request->is('admin*')) {
                    return redirect(RouteServiceProvider::HOME);
                }
                $user = Auth::guard($guard)->user();
                $isAdmin = method_exists($user, 'hasRole') && method_exists($user, 'can')
                    && ($user->hasRole(['Super Admin', 'Manager']) || $user->can('users.view'));
                return redirect($isAdmin ? RouteServiceProvider::HOME : RouteServiceProvider::CUSTOMER_HOME);
            }
        }

        return $next($request);
    }
}
