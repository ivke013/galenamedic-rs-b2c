<?php

namespace Modules\UserProfile\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Localization\LocaleService;
use App\Services\UserSessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;
use Carbon\Carbon;
use App\Notifications\PasswordChangedNotification;

class UserProfileController extends Controller
{
    /**
     * Prikaz pregleda profila ulogovanog korisnika.
     */
    public function overview(): View
    {
        $user = Auth::user();
        $userActivities = Activity::where('causer_id', $user->id)
            ->where('causer_type', User::class)
            ->latest()
            ->limit(50)
            ->get();

        $activityCountLast7Days = Activity::where('causer_id', $user->id)
            ->where('causer_type', User::class)
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->count();

        $profileFields = ['first_name', 'last_name', 'email', 'address', 'city', 'zip_code', 'country', 'contact_1', 'contact_2', 'website', 'jmbg'];
        $filledCount = collect($profileFields)->filter(fn ($key) => ! empty($user->$key))->count();
        $profileCompletionPercent = (int) round(($filledCount / count($profileFields)) * 100);

        $localeService = app(LocaleService::class);
        $adminEnabledLanguages = $localeService->getAdminEnabledLanguages();
        $currentAdminLanguage = app()->getLocale();

        $userSessions = UserSession::where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();
        $currentSessionId = request()->session()->getId();
        $sessionService = app(UserSessionService::class);

        $securityActivities = $this->getSecurityActivities($user);

        return view('userprofile::overview', [
            'user' => $user,
            'userActivities' => $userActivities,
            'activityCountLast7Days' => $activityCountLast7Days,
            'profileCompletionPercent' => $profileCompletionPercent,
            'adminEnabledLanguages' => $adminEnabledLanguages,
            'currentAdminLanguage' => $currentAdminLanguage,
            'userSessions' => $userSessions,
            'currentSessionId' => $currentSessionId,
            'sessionService' => $sessionService,
            'securityActivities' => $securityActivities,
        ]);
    }

    /**
     * Bezbednosni događaji za prikaz u tabu Bezbednost: prijava, neuspešan login, promena lozinke, itd.
     */
    protected function getSecurityActivities(User $user): \Illuminate\Support\Collection
    {
        $auth = Activity::where('log_name', 'auth')
            ->where(function ($q) use ($user) {
                $q->where(function ($q2) use ($user) {
                    $q2->where('causer_id', $user->id)
                        ->where('causer_type', User::class)
                        ->where('description', 'logged in');
                })->orWhere(function ($q2) use ($user) {
                    $q2->where('description', 'failed login attempt')
                        ->where('properties->email', $user->email);
                });
            })
            ->latest()
            ->limit(30)
            ->get();

        $userprofile = Activity::where('log_name', 'userprofile')
            ->where('causer_id', $user->id)
            ->where('causer_type', User::class)
            ->whereIn('description', ['changed password', 'failed password change', 'changed email', 'enabled two factor authentication', 'disabled two factor authentication', 'regenerated two factor backup codes', 'requested email verification resend', 'email verified', 'requested password reset link'])
            ->latest()
            ->limit(30)
            ->get();

        return $auth->concat($userprofile)
            ->sortByDesc('created_at')
            ->take(20)
            ->values();
    }

    /**
     * Čuva podešavanja email notifikacija za ulogovanog korisnika.
     */
    public function updateNotificationSettings(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $old = [
            'notify_on_login' => $user->notify_on_login,
            'notify_on_failed_login' => $user->notify_on_failed_login,
            'notify_on_password_change' => $user->notify_on_password_change,
        ];
        $new = [
            'notify_on_login' => $request->boolean('notify_on_login'),
            'notify_on_failed_login' => $request->boolean('notify_on_failed_login'),
            'notify_on_password_change' => $request->boolean('notify_on_password_change'),
        ];

        $user->update($new);

        $labels = [
            'notify_on_login' => 'Prijava na nalog',
            'notify_on_failed_login' => 'Neuspešan login',
            'notify_on_password_change' => 'Promena lozinke',
        ];
        $changes = [];
        foreach (['notify_on_login', 'notify_on_failed_login', 'notify_on_password_change'] as $key) {
            if ($old[$key] !== $new[$key]) {
                $changes[$key] = [
                    'label' => $labels[$key],
                    'from' => $old[$key],
                    'to' => $new[$key],
                ];
            }
        }
        if (! empty($changes)) {
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['changes' => $changes])
                ->log('updated notification settings');
        }

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-podesavanja')
            ->with('success', __('userprofile.notifications.saved'));
    }

    /**
     * Belezi promenu teme (light/dark) u activity log.
     */
    public function updateTheme(Request $request): JsonResponse
    {
        $theme = $request->input('theme');
        if (! in_array($theme, ['light', 'dark'], true)) {
            return response()->json(['ok' => false], 422);
        }

        $user = Auth::user();
        activity()
            ->causedBy($user)
            ->useLog('userprofile')
            ->withProperties(['theme' => $theme])
            ->log('changed theme to ' . $theme);

        return response()->json(['ok' => true]);
    }

    /**
     * Cuva privatnost i prikaz (ko vidi ime, sakrij email, pristanak na analitiku).
     */
    public function updatePrivacySettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'visibility_name' => ['nullable', 'in:public,logged_in,nobody'],
            'hide_email' => ['boolean'],
            'analytics_cookies_consent' => ['boolean'],
        ]);

        $user = Auth::user();

        $old = [
            'visibility_name' => $user->visibility_name,
            'hide_email' => $user->hide_email,
            'analytics_cookies_consent' => $user->analytics_cookies_consent,
        ];
        $newVisibility = $validated['visibility_name'] ?? null;
        $newHideEmail = $request->boolean('hide_email');
        $newAnalytics = $request->boolean('analytics_cookies_consent');

        $user->update([
            'visibility_name' => $newVisibility,
            'hide_email' => $newHideEmail,
            'analytics_cookies_consent' => $newAnalytics,
        ]);

        $visibilityLabels = [
            'public' => 'Svi',
            'logged_in' => 'Samo ulogovani',
            'nobody' => 'Niko',
        ];
        $changes = [];
        if ($old['visibility_name'] !== $newVisibility) {
            $changes['visibility_name'] = [
                'label' => 'Ko vidi moje ime',
                'from' => $visibilityLabels[$old['visibility_name']] ?? '—',
                'to' => $visibilityLabels[$newVisibility] ?? '—',
            ];
        }
        if ($old['hide_email'] !== $newHideEmail) {
            $changes['hide_email'] = [
                'label' => 'Sakrij email u prikazu',
                'from' => $old['hide_email'] ? 'da' : 'ne',
                'to' => $newHideEmail ? 'da' : 'ne',
            ];
        }
        if ($old['analytics_cookies_consent'] !== $newAnalytics) {
            $changes['analytics_cookies_consent'] = [
                'label' => 'Pristanak na analitiku / kolačiće',
                'from' => $old['analytics_cookies_consent'] ? 'da' : 'ne',
                'to' => $newAnalytics ? 'da' : 'ne',
            ];
        }
        if (! empty($changes)) {
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['changes' => $changes])
                ->log('updated privacy settings');
        }

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-podesavanja')
            ->with('success', __('userprofile.privacy.saved'));
    }

    /**
     * Promena lozinke: validacija, opciono logout ostalih sesija, email notifikacija, activity log.
     * Pri neuspehu: redirect na tab Bezbednost + upis u activity log.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'logout_other_sessions' => ['boolean'],
        ], [], [
            'current_password' => __('userprofile.security.current_password'),
            'password' => __('userprofile.security.new_password'),
        ]);

        $user = Auth::user();

        if ($validator->fails()) {
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties([
                    'reason' => 'validation_failed',
                    'errors' => $validator->errors()->toArray(),
                    'ip' => $request->ip(),
                ])
                ->log('failed password change');

            return redirect()
                ->route('admin.user-profile.overview')
                ->withFragment('tab-bezbednost')
                ->withErrors($validator)
                ->withInput($request->except(['password', 'password_confirmation', 'current_password']));
        }

        if ($request->boolean('logout_other_sessions')) {
            Auth::logoutOtherDevices($request->current_password);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties([
                'logout_other_sessions' => $request->boolean('logout_other_sessions'),
                'ip' => $request->ip(),
            ])
            ->log('changed password');

        if ($user->notify_on_password_change) {
            try {
                $user->notify(new PasswordChangedNotification());
            } catch (\Throwable $e) {
                Log::warning('Password change notification could not be sent.', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $successKey = $request->boolean('logout_other_sessions')
            ? 'userprofile.security.success_logout'
            : 'userprofile.security.success';

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', __($successKey));
    }

    /**
     * Odjavi sesiju na pojedinačnom uređaju (revoke one session).
     */
    public function revokeSession(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        $userSession = UserSession::where('id', $id)->where('user_id', $user->id)->firstOrFail();

        $sessionService = app(UserSessionService::class);
        $sessionService->invalidateSessionById($userSession->session_id);

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties([
                'session_id' => $userSession->session_id,
                'device_info' => $userSession->device_info,
                'ip_address' => $userSession->ip_address,
            ])
            ->log('revoked session');

        $userSession->delete();

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', __('userprofile.sessions.revoked_one'));
    }

    /**
     * Odjavi sa svih uređaja (panic – revoke all sessions, logout).
     */
    public function revokeAllSessions(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $userSessions = UserSession::where('user_id', $user->id)->get();
        $sessionService = app(UserSessionService::class);

        foreach ($userSessions as $us) {
            $sessionService->invalidateSessionById($us->session_id);
        }
        UserSession::where('user_id', $user->id)->delete();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['count' => $userSessions->count()])
            ->log('revoked all sessions');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('userprofile.sessions.revoked_all'));
    }

    /**
     * Uključi 2FA: generiše secret i backup kodove, beleži u activity log.
     */
    public function enableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [], ['current_password' => __('userprofile.security.current_password')]);

        $user = Auth::user();
        $codes = $this->generateRecoveryCodes();
        $user->two_factor_secret = encrypt(Str::random(32));
        $user->two_factor_confirmed_at = now();
        $user->setRecoveryCodes($codes);
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip()])
            ->log('enabled two factor authentication');

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', __('userprofile.two_factor.enabled'))
            ->with('two_factor_recovery_codes', $codes);
    }

    /**
     * Isključi 2FA: briše secret i backup kodove, beleži u activity log.
     */
    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [], ['current_password' => __('userprofile.security.current_password')]);

        $user = Auth::user();
        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip()])
            ->log('disabled two factor authentication');

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', __('userprofile.two_factor.disabled'));
    }

    /**
     * Regeneriši backup kodove; beleži u activity log.
     */
    public function regenerateBackupCodes(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('error', __('userprofile.two_factor.not_enabled'));
        }
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [], ['current_password' => __('userprofile.security.current_password')]);

        $codes = $this->generateRecoveryCodes();
        $user->setRecoveryCodes($codes);

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip()])
            ->log('regenerated two factor backup codes');

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', __('userprofile.two_factor.backup_codes_regenerated'))
            ->with('two_factor_recovery_codes', $codes);
    }

    /**
     * Preuzmi backup kodove kao .txt fajl.
     */
    public function downloadBackupCodes(Request $request): StreamedResponse
    {
        $user = Auth::user();
        if (! $user->hasTwoFactorEnabled()) {
            abort(403);
        }
        $codes = $user->getRecoveryCodes();
        $filename = 'backup-codes-' . date('Y-m-d') . '.txt';
        $content = __('userprofile.two_factor.backup_codes_file_intro') . "\n\n" . implode("\n", $codes);

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, ['Content-Type' => 'text/plain']);
    }

    /**
     * @return array<int, string>
     */
    private function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = Str::upper(Str::random(4)) . '-' . Str::upper(Str::random(4));
        }
        return $codes;
    }

    /**
     * Pošalji verifikacioni email ponovo; beleži u activity log, redirect na tab Bezbednost.
     */
    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('success', __('userprofile.email_verification.already_verified'));
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::warning('Verification email could not be sent.', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['ip' => $request->ip()])
                ->log('requested email verification resend');

            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('error', __('userprofile.email_verification.send_failed'));
        }

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip()])
            ->log('requested email verification resend');

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('status', 'verification-link-sent')
            ->with('success', __('userprofile.email_verification.sent'));
    }

    /**
     * Pošalji link za reset lozinke na email ulogovanog korisnika; beleži u activity log.
     * Ako mail server nije dostupan (npr. Mailpit nije pokrenut), prikazuje prijateljsku poruku.
     */
    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $user = Auth::user();

        try {
            $status = PasswordBroker::sendResetLink(['email' => $user->getEmailForPasswordReset()]);
        } catch (\Throwable $e) {
            Log::warning('Password reset link could not be sent.', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->useLog('userprofile')
                ->withProperties(['ip' => $request->ip(), 'error' => $e->getMessage()])
                ->log('requested password reset link');

            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('recovery_error', __('userprofile.recovery.send_failed'));
        }

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip(), 'status' => $status])
            ->log('requested password reset link');

        if ($status === PasswordBroker::RESET_LINK_SENT) {
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('status', 'password-reset-link-sent')
                ->with('success', __('userprofile.recovery.reset_link_sent'));
        }

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('recovery_error', __($status));
    }
}
