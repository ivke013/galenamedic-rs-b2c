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
     * Display the email verification prompt (standalone /verify-email). Redirects to account page.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user()->refresh();
        if ($user->hasVerifiedEmail()) {
            $defaultHome = $user->hasRole(['Super Admin', 'Manager']) || $user->can('users.view')
                ? RouteServiceProvider::HOME.'?verified=1'
                : route('account.index').'?verified=1';

            return redirect()->intended($defaultHome);
        }

        return redirect()->route('account.verify-email');
    }

    /**
     * Show verification notice on account (front) layout.
     */
    public function showOnAccount(Request $request): View|RedirectResponse
    {
        $user = $request->user()->refresh();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('account.index')->with('status', __('customer::customer.verification_already'));
        }

        return view()->first(['theme::account.verify-email', 'account.verify-email']);
    }
}
