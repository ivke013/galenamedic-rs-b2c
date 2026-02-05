<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Modules\UserManager\App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = $request->input('email');
        $user = User::query()
            ->where('email', $email)
            ->orWhere('backup_email', $email)
            ->first();

        if (! $user) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __(Password::INVALID_USER)]);
        }

        // Send reset link to the address they entered (primary or backup).
        app()->instance('password_reset.send_to', $email);
        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } finally {
            app()->forgetInstance('password_reset.send_to');
        }

        return $status == Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }
}
