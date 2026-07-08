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

class AuthenticatedSessionController extends Controller
{
    private const OTP_LENGTH = 6;

    private const OTP_TTL_MINUTES = 10;

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view()->first(['theme::auth.login', 'auth.login']);
    }

    /**
     * Handle an incoming authentication request.
     * If user has 2FA (Email OTP) enabled, redirect to two-factor challenge and send code.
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
            ->withProperties(['ip' => $request->ip()])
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

        $defaultHome = user_can_access_admin($user) ? RouteServiceProvider::HOME : RouteServiceProvider::CUSTOMER_HOME;
        $loginSuccessMessage = __('customer::customer.login_success');
        if ($request->wantsJson()) {
            // Login from storefront (sidebar): never redirect to admin, always front (account or intended storefront URL)
            $intended = redirect()->intended(RouteServiceProvider::CUSTOMER_HOME)->getTargetUrl();
            $dashboardPath = parse_url(url(RouteServiceProvider::HOME), PHP_URL_PATH);
            $intendedPath = parse_url($intended, PHP_URL_PATH);
            if ($intendedPath && $dashboardPath && (str_starts_with($intendedPath, $dashboardPath) || $intendedPath === $dashboardPath)) {
                $intended = url(RouteServiceProvider::CUSTOMER_HOME);
            }
            $request->session()->flash('status', $loginSuccessMessage);

            return response()->json(['redirect' => $intended, 'message' => $loginSuccessMessage]);
        }

        return redirect()->intended($defaultHome)->with('status', $loginSuccessMessage);
    }

    private function generateOtpCode(): string
    {
        $digits = '';
        for ($i = 0; $i < self::OTP_LENGTH; $i++) {
            $digits .= (string) random_int(0, 9);
        }

        return $digits;
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
