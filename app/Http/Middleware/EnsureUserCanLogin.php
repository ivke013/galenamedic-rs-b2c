<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\UserManager\App\Enums\UserStatus;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanLogin
{
    /**
     * Proverava da li je ulogovani korisnik aktivan. Ako je Disabled ili Banned, odjavljuje ga.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if ($user && in_array($user->status, [UserStatus::Disabled, UserStatus::Banned], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => $user->status === UserStatus::Banned
                    ? __('usermanager::usermanager.account_banned')
                    : __('usermanager::usermanager.account_disabled'),
            ]);
        }

        return $next($request);
    }
}
