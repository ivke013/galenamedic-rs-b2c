<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Modules\UserManager\App\Models\User;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view()->first(['theme::auth.forgot-password', 'auth.forgot-password']);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse|JsonResponse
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
            $message = __(Password::INVALID_USER);
            if ($request->wantsJson()) {
                return response()->json(['message' => $message, 'errors' => ['email' => [$message]]], 422);
            }

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        // Send reset link to the address they entered (primary or backup).
        app()->instance('password_reset.send_to', $email);
        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } finally {
            app()->forgetInstance('password_reset.send_to');
        }

        if ($request->wantsJson()) {
            if ($status == Password::RESET_LINK_SENT) {
                return response()->json(['success' => true, 'message' => __($status)]);
            }

            return response()->json(['message' => __($status), 'errors' => ['email' => [__($status)]]], 422);
        }

        return $status == Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }
}
