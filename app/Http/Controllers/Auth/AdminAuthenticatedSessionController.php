<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Notifications\LoginNotification;
use App\Notifications\TwoFactorCodeNotification;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Admin login – separate from customer login.
 * Uses admin theme and redirects to dashboard after successful authentication.
 */
class AdminAuthenticatedSessionController extends Controller
{
    private const OTP_LENGTH = 6;
    private const OTP_TTL_MINUTES = 10;

    /**
     * Display the admin login view.
     */
    public function create(): View
    {
        return view('theme::auth.login');
    }

    /**
     * Handle an incoming admin authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse|JsonResponse
    {
        $request->authenticate();

        $user = Auth::user();

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put('2fa:user_id', $user->id);
            $request->session()->put('2fa:remember', $request->boolean('remember'));
            Auth::logout();

            $code = $this->generateOtpCode();
            Cache::put(TwoFactorChallengeController::cacheKey($user->id), $code, self::OTP_TTL_MINUTES * 60);
            try {
                $user->notify(new TwoFactorCodeNotification($code, self::OTP_TTL_MINUTES));
            } catch (\Throwable $e) {
                Log::warning('2FA OTP could not be sent.', ['user_id' => $user->id, 'message' => $e->getMessage()]);
            }

            $redirectUrl = route('two-factor.login');
            return $request->wantsJson() ? response()->json(['redirect' => $redirectUrl]) : redirect()->to($redirectUrl);
        }

        $request->session()->regenerate();

        activity()
            ->causedBy($user)
            ->useLog('auth')
            ->withProperties(['ip' => $request->ip(), 'context' => 'admin'])
            ->log('logged in');

        if ($user->notify_on_login ?? false) {
            try {
                $user->notify(new LoginNotification($request->ip(), now()->format('d.m.Y H:i')));
            } catch (\Throwable $e) {
                Log::warning('Login notification could not be sent.', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $intended = $request->session()->pull('url.intended');
        $adminUrl = $intended && (str_starts_with($intended, url('/admin')) || str_starts_with($intended, url('/dashboard')))
            ? $intended
            : RouteServiceProvider::HOME;
        $redirectUrl = redirect()->to($adminUrl)->getTargetUrl();
        return $request->wantsJson() ? response()->json(['redirect' => $redirectUrl]) : redirect()->to($adminUrl);
    }

    private function generateOtpCode(): string
    {
        $digits = '';
        for ($i = 0; $i < self::OTP_LENGTH; $i++) {
            $digits .= (string) random_int(0, 9);
        }
        return $digits;
    }
}
