<?php

namespace Modules\UserProfile\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use App\Services\UserSessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use App\Notifications\PasswordChangedNotification;
use Modules\UserProfile\App\Http\Requests\UpdateBackupEmailRequest;
use Modules\UserProfile\App\Http\Requests\UpdatePasswordRequest;
use Modules\UserProfile\App\Http\Requests\UpdatePrivacySettingsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateProfileDetailsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateSettingsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateThemeRequest;
use Modules\UserProfile\App\Http\Requests\TwoFactorRequest;
use Modules\UserProfile\App\Services\AvatarService;
use Modules\UserProfile\App\Services\UserActivityService;
use Modules\UserProfile\App\Services\UserProfileOverviewService;
use Modules\UserProfile\App\Services\UserProfileSettingsService;

class UserProfileController extends Controller
{
    public function __construct(
        protected UserProfileOverviewService $overviewService,
        protected UserActivityService $activityService,
        protected AvatarService $avatarService,
        protected UserProfileSettingsService $settingsService,
        protected UserSessionService $sessionService
    ) {}

    /**
     * Prikaz pregleda profila ulogovanog korisnika.
     */
    public function overview(): View
    {
        return view('userprofile::overview', $this->overviewService->dataFor(Auth::user(), request()));
    }

    /**
     * Vraća HTML timeline aktivnosti za AJAX (filter + opciono date_from, date_to).
     */
    public function activityData(Request $request): \Illuminate\Http\Response
    {
        $user = Auth::user();
        $activitiesGroupedByDay = $this->activityService->getFilteredAndGroupedActivities(
            $user,
            $request->get('activity_filter', 'all'),
            $request->filled('date_from') ? $request->date_from : null,
            $request->filled('date_to') ? $request->date_to : null
        );

        $html = view('userprofile::partials.activity-timeline', [
            'activitiesGroupedByDay' => $activitiesGroupedByDay,
        ])->render();

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Vraća HTML tabele bezbednosnih aktivnosti za AJAX (filter + paginacija).
     */
    public function securityActivityData(Request $request): \Illuminate\Http\Response
    {
        $user = Auth::user();
        $paginator = $this->activityService->getSecurityActivitiesPaginated($user, $request);

        $html = view('userprofile::partials.security-activities-table', [
            'securityActivities' => $paginator->getCollection(),
            'sessionService' => $this->sessionService,
            'paginator' => $paginator,
        ])->render();

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Čuva podešavanja email notifikacija za ulogovanog korisnika.
     */
    public function updateNotificationSettings(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $this->settingsService->updateNotifications($user, [
            'notify_on_login' => $request->boolean('notify_on_login'),
            'notify_on_failed_login' => $request->boolean('notify_on_failed_login'),
            'notify_on_password_change' => $request->boolean('notify_on_password_change'),
        ]);

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-podesavanja')
            ->with('success', __('userprofile::userprofile.notifications.saved'));
    }

    /**
     * Čuva oba bloka iz taba Podešavanja: email notifikacije + privatnost i prikaz.
     */
    public function updateSettings(UpdateSettingsRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $this->settingsService->updateNotifications($user, [
            'notify_on_login' => $request->boolean('notify_on_login'),
            'notify_on_failed_login' => $request->boolean('notify_on_failed_login'),
            'notify_on_password_change' => $request->boolean('notify_on_password_change'),
        ]);
        $this->settingsService->updatePrivacy($user, [
            'visibility_name' => $request->input('visibility_name'),
            'hide_email' => $request->boolean('hide_email'),
            'analytics_cookies_consent' => $request->boolean('analytics_cookies_consent'),
        ]);

        return $this->respondToProfileRequest($request, __('userprofile::userprofile.settings.saved'), 'tab-podesavanja');
    }

    /**
     * Ažurira detalje profila (ime, prezime, email, adresa, kontakt, avatar).
     */
    public function updateProfileDetails(UpdateProfileDetailsRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        $data = [
            'first_name' => $request->input('first_name'),
            'last_name' => $request->input('last_name'),
            'email' => $request->email,
            'address' => $request->input('address'),
            'city' => $request->input('city'),
            'zip_code' => $request->input('zip_code'),
            'country' => $request->input('country'),
            'contact_1' => $request->input('contact_1'),
            'contact_2' => $request->input('contact_2'),
            'website' => $request->input('website'),
            'jmbg' => $request->input('jmbg'),
        ];

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->avatarService->update($user, $request->file('avatar'));
        } elseif ($request->filled('avatar_remove')) {
            $this->avatarService->remove($user);
            $data['avatar'] = null;
        }

        $profileFieldLabels = [
            'first_name' => 'userprofile.profile.fields.first_name',
            'last_name' => 'userprofile.profile.fields.last_name',
            'email' => 'userprofile.profile.fields.email',
            'address' => 'userprofile.profile.fields.address',
            'city' => 'userprofile.profile.fields.city',
            'zip_code' => 'userprofile.profile.fields.zip_code',
            'country' => 'userprofile.profile.fields.country',
            'contact_1' => 'userprofile.profile.fields.contact_1',
            'contact_2' => 'userprofile.profile.fields.contact_2',
            'website' => 'userprofile.profile.fields.website',
            'jmbg' => 'userprofile.profile.fields.jmbg',
            'avatar' => 'userprofile.profile.fields.avatar',
        ];
        $changes = [];
        foreach ($data as $key => $newValue) {
            $oldValue = $user->getRawOriginal($key) ?? $user->$key;
            if ($key === 'avatar') {
                $oldStr = $oldValue ? __('userprofile::userprofile.profile.avatar_image') : '—';
                $newStr = $newValue ? __('userprofile::userprofile.profile.avatar_image') : '—';
                $avatarChanged = (string) $oldValue !== (string) $newValue;
                if ($avatarChanged && isset($profileFieldLabels[$key])) {
                    $changes[] = [
                        'field' => $key,
                        'label' => $profileFieldLabels[$key],
                        'from' => $oldStr,
                        'to' => $newStr,
                    ];
                }
            } else {
                $oldStr = $oldValue === null || $oldValue === '' ? null : (string) $oldValue;
                $newStr = $newValue === null || $newValue === '' ? null : (string) $newValue;
                if ($oldStr !== $newStr && isset($profileFieldLabels[$key])) {
                    $changes[] = [
                        'field' => $key,
                        'label' => $profileFieldLabels[$key],
                        'from' => $oldStr,
                        'to' => $newStr,
                    ];
                }
            }
        }

        $user->update($data);

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip(), 'changes' => $changes])
            ->log('updated profile details');

        if ($request->wantsJson() || $request->ajax()) {
            $user->refresh();
            return response()->json([
                'message' => __('userprofile::userprofile.profile.saved'),
                'user' => [
                    'full_name' => $user->full_name ?: __('userprofile::userprofile.general.default_name'),
                    'email' => $user->email ?? '',
                    'avatar_url' => $user->avatar ? asset($user->avatar) : null,
                    'initials' => $user->initials ?? '',
                    'address' => $user->address ?? '',
                    'city' => $user->city ?? '',
                    'zip_code' => $user->zip_code ?? '',
                    'country' => $user->country ?? '',
                    'contact_1' => $user->contact_1 ?? '',
                    'contact_2' => $user->contact_2 ?? '',
                    'website' => $user->website ?? '',
                ],
            ]);
        }

        return redirect()->route('admin.user-profile.overview')
            ->with('success', __('userprofile::userprofile.profile.saved'));
    }

    /**
     * Belezi promenu teme (light/dark) u activity log.
     */
    public function updateTheme(UpdateThemeRequest $request): JsonResponse
    {
        $this->settingsService->recordThemeChange(Auth::user(), $request->validated('theme'));

        return response()->json(['ok' => true]);
    }

    /**
     * Cuva privatnost i prikaz (ko vidi ime, sakrij email, pristanak na analitiku).
     */
    public function updatePrivacySettings(UpdatePrivacySettingsRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $this->settingsService->updatePrivacy($user, [
            'visibility_name' => $request->input('visibility_name'),
            'hide_email' => $request->boolean('hide_email'),
            'analytics_cookies_consent' => $request->boolean('analytics_cookies_consent'),
        ]);

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-podesavanja')
            ->with('success', __('userprofile::userprofile.privacy.saved'));
    }

    /**
     * Promena lozinke: validacija, opciono logout ostalih sesija, email notifikacija, activity log.
     * Pri neuspehu: redirect na tab Bezbednost + upis u activity log.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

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

        $message = $request->boolean('logout_other_sessions')
            ? __('userprofile::userprofile.security.success_logout')
            : __('userprofile::userprofile.security.success');

        return $this->respondToProfileRequest($request, $message, 'tab-bezbednost', [
            'refresh' => $request->boolean('logout_other_sessions'),
        ]);
    }

    /**
     * Odjavi sesiju na pojedinačnom uređaju (revoke one session).
     */
    public function revokeSession(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $userSession = UserSession::where('id', $id)->where('user_id', $user->id)->firstOrFail();

        $this->sessionService->invalidateSessionById($userSession->session_id);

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

        $message = __('userprofile::userprofile.sessions.revoked_one');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'session_id' => $id]);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', $message);
    }

    /**
     * Odjavi sa svih uređaja (panic – revoke all sessions, logout).
     */
    public function revokeAllSessions(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $userSessions = UserSession::where('user_id', $user->id)->get();

        foreach ($userSessions as $us) {
            $this->sessionService->invalidateSessionById($us->session_id);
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

        return redirect()->route('login')->with('status', __('userprofile::userprofile.sessions.revoked_all'));
    }

    /**
     * Uključi 2FA (Email OTP): postavlja two_factor_confirmed_at, beleži u activity log.
     */
    public function enableTwoFactor(TwoFactorRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $user->two_factor_confirmed_at = now();
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip()])
            ->log('enabled two factor authentication');

        return $this->respondToProfileRequest($request, __('userprofile::userprofile.two_factor.enabled'), 'tab-bezbednost', ['refresh' => true]);
    }

    /**
     * Isključi 2FA: briše two_factor_confirmed_at, beleži u activity log.
     */
    public function disableTwoFactor(TwoFactorRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $user->two_factor_confirmed_at = null;
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip()])
            ->log('disabled two factor authentication');

        return $this->respondToProfileRequest($request, __('userprofile::userprofile.two_factor.disabled'), 'tab-bezbednost', ['refresh' => true]);
    }

    /**
     * Pošalji verifikacioni email ponovo; beleži u activity log, redirect na tab Bezbednost.
     */
    public function resendVerificationEmail(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if ($user->hasVerifiedEmail()) {
            $msg = __('userprofile::userprofile.email_verification.already_verified');
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $msg]);
            }
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('success', $msg);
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

            $errMsg = __('userprofile::userprofile.email_verification.send_failed');
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $errMsg], 422);
            }
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('error', $errMsg);
        }

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip()])
            ->log('requested email verification resend');

        $msg = __('userprofile::userprofile.email_verification.sent');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $msg]);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('status', 'verification-link-sent')
            ->with('success', $msg);
    }

    /**
     * Pošalji link za reset lozinke na email ulogovanog korisnika; beleži u activity log.
     * Ako mail server nije dostupan (npr. Mailpit nije pokrenut), prikazuje prijateljsku poruku.
     */
    public function sendPasswordResetLink(Request $request): RedirectResponse|JsonResponse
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

            $errMsg = __('userprofile::userprofile.recovery.send_failed');
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $errMsg], 422);
            }
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('recovery_error', $errMsg);
        }

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip(), 'status' => $status])
            ->log('requested password reset link');

        if ($status === PasswordBroker::RESET_LINK_SENT) {
            $msg = __('userprofile::userprofile.recovery.reset_link_sent');
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $msg]);
            }
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('status', 'password-reset-link-sent')
                ->with('success', $msg);
        }

        $errMsg = __($status);
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $errMsg], 422);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('recovery_error', $errMsg);
    }

    /**
     * Ažurira rezervni (sekundarni) email za oporavak naloga.
     */
    public function updateBackupEmail(UpdateBackupEmailRequest $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $user->backup_email = $request->filled('backup_email') ? trim($request->input('backup_email')) : null;
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $request->ip()])
            ->log('updated backup email');

        return $this->respondToProfileRequest($request, __('userprofile::userprofile.recovery.backup_email_saved'), 'tab-bezbednost');
    }

    /**
     * Vraća JSON ili redirect na overview u zavisnosti od zahteva (AJAX / JSON).
     *
     * @param  array<string, mixed>  $extraJson  dodatni ključevi u JSON odgovoru (npr. ['refresh' => true])
     */
    protected function respondToProfileRequest(Request $request, string $message, string $fragment, array $extraJson = []): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(array_merge(['message' => $message], $extraJson));
        }
        return redirect()->route('admin.user-profile.overview')->withFragment($fragment)->with('success', $message);
    }
}
