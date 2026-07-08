<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified as Middleware;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;

class EnsureEmailIsVerified extends Middleware
{
    /**
     * Handle an incoming request.
     */
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        $user = $request->user();
        if ($user) {
            $user->refresh();
        }

        $isAdminArea = $request->is('admin*') || $request->is('dashboard');
        $isAdminUser = $user && $user->hasAnyRole(['Admin', 'Super Admin', 'Manager']);
        if ($isAdminArea && $isAdminUser) {
            return $next($request);
        }
        if (! $user || ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())) {
            return $request->expectsJson()
                ? abort(403, 'Your email address is not verified.')
                : Redirect::guest(URL::route($redirectToRoute ?: 'account.verify-email'));
        }

        return $next($request);
    }
}
