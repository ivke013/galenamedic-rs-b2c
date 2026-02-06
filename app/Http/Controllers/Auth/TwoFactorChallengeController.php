<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Modules\UserManager\App\Enums\UserStatus;
use Modules\UserManager\App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    private const OTP_LENGTH = 6;
    private const OTP_TTL_MINUTES = 10;
    private const RATE_LIMIT_ATTEMPTS = 5;
    private const RATE_LIMIT_MINUTES = 1;
    private const RESEND_DECAY_SECONDS = 60;

    public static function cacheKey(int $userId): string
    {
        return '2fa_otp:' . $userId;
    }

    /**
     * Prikaži formu za unos OTP koda (samo ako je sesija u 2FA pending stanju).
     */
    public function create(Request $request): View|RedirectResponse
    {
        $userId = $request->session()->get('2fa:user_id');
        if (! $userId) {
            return redirect()->route('login')->with('status', __('userprofile::userprofile.two_factor.session_expired'));
        }
        $user = User::find($userId);
        if (! $user) {
            $request->session()->forget(['2fa:user_id', '2fa:remember']);
            return redirect()->route('login');
        }
        if ($user->status === UserStatus::Disabled || $user->status === UserStatus::Banned) {
            $request->session()->forget(['2fa:user_id', '2fa:remember']);
            return redirect()->route('login')->withErrors([
                'email' => $user->status === UserStatus::Banned
                    ? __('usermanager::usermanager.account_banned')
                    : __('usermanager::usermanager.account_disabled'),
            ]);
        }
        return view('auth.two-factor-challenge', [
            'email' => $user->email,
        ]);
    }

    /**
     * Proveri OTP kod i uloguj korisnika ako je ispravan.
     */
    public function store(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('2fa:user_id');
        if (! $userId) {
            throw ValidationException::withMessages(['code' => [__('userprofile::userprofile.two_factor.session_expired')]]);
        }

        $key = '2fa_attempt:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, self::RATE_LIMIT_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => [__('userprofile::userprofile.two_factor.too_many_attempts')],
            ]);
        }

        $request->validate([
            'code' => ['required', 'string', 'size:' . self::OTP_LENGTH],
        ], [], ['code' => __('userprofile::userprofile.two_factor.code')]);

        $user = User::find($userId);
        if (! $user) {
            $request->session()->forget(['2fa:user_id', '2fa:remember']);
            return redirect()->route('login');
        }

        $cacheKey = self::cacheKey($user->id);
        $expectedCode = Cache::get($cacheKey);
        if (! $expectedCode || ! hash_equals($expectedCode, $request->input('code'))) {
            RateLimiter::hit($key, self::RATE_LIMIT_MINUTES * 60);
            throw ValidationException::withMessages([
                'code' => [__('userprofile::userprofile.two_factor.invalid_code')],
            ]);
        }

        Cache::forget($cacheKey);
        RateLimiter::clear($key);
        if ($user->status === UserStatus::Disabled || $user->status === UserStatus::Banned) {
            $request->session()->forget('2fa:user_id');
            return redirect()->route('login')->withErrors([
                'email' => $user->status === UserStatus::Banned
                    ? __('usermanager::usermanager.account_banned')
                    : __('usermanager::usermanager.account_disabled'),
            ]);
        }
        $remember = $request->session()->pull('2fa:remember', false);
        $request->session()->forget('2fa:user_id');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        activity()
            ->causedBy($user)
            ->useLog('auth')
            ->withProperties(['ip' => $request->ip()])
            ->log('logged in');

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Pošalji novi OTP na email (throttle: jednom u minutu).
     */
    public function resend(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('2fa:user_id');
        if (! $userId) {
            return redirect()->route('login')->with('status', __('userprofile::userprofile.two_factor.session_expired'));
        }

        $throttleKey = '2fa_resend:' . $userId;
        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->with('status', __('userprofile::userprofile.two_factor.resend_throttle', ['seconds' => $seconds]));
        }
        RateLimiter::hit($throttleKey, self::RESEND_DECAY_SECONDS);

        $user = User::find($userId);
        if (! $user) {
            $request->session()->forget(['2fa:user_id', '2fa:remember']);
            return redirect()->route('login');
        }

        $code = $this->generateCode();
        Cache::put(self::cacheKey($user->id), $code, self::OTP_TTL_MINUTES * 60);
        $user->notify(new TwoFactorCodeNotification($code, self::OTP_TTL_MINUTES));

        return back()->with('status', __('userprofile::userprofile.two_factor.code_resent'));
    }

    private function generateCode(): string
    {
        $digits = '';
        for ($i = 0; $i < self::OTP_LENGTH; $i++) {
            $digits .= (string) random_int(0, 9);
        }
        return $digits;
    }
}
