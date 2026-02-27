<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        $user = $request->user()->refresh();
        if ($user->hasVerifiedEmail()) {
            $defaultHome = $user->hasRole(['Super Admin', 'Manager']) || $user->can('users.view')
                ? RouteServiceProvider::HOME . '?verified=1'
                : route('account.index') . '?verified=1';
            return redirect()->intended($defaultHome);
        }
        return view('auth.verify-email');
    }
}
