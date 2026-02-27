<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\UserManager\App\Models\User;

class VerifyEmailController extends Controller
{
    /**
     * Mark the user's email address as verified.
     * Works for guests - no login required when clicking the link from email.
     */
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::find($id);

        if (! $user) {
            return redirect()->route('login')
                ->with('error', __('customer::customer.verification_failed'));
        }

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return redirect()->route('login')
                ->with('error', __('customer::customer.verification_failed'));
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('login')
                ->with('status', __('customer::customer.verification_already'));
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        return redirect()->route('login')
            ->with('status', __('customer::customer.verification_success'));
    }
}
