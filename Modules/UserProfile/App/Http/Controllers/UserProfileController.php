<?php

namespace Modules\UserProfile\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserSessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Modules\UserProfile\App\Http\Requests\UpdateBackupEmailRequest;
use Modules\UserProfile\App\Http\Requests\UpdatePasswordRequest;
use Modules\UserProfile\App\Http\Requests\UpdatePrivacySettingsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateProfileDetailsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateSettingsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateThemeRequest;
use Modules\UserProfile\App\Http\Requests\TwoFactorRequest;
use Modules\UserProfile\App\Services\AvatarService;
use Modules\UserProfile\App\Services\EmailVerificationService;
use Modules\UserProfile\App\Services\RecoveryService;
use Modules\UserProfile\App\Services\UserActivityService;
use Modules\UserProfile\App\Services\UserProfileOverviewService;
use Modules\UserProfile\App\Services\UserProfileSecurityService;
use Modules\UserProfile\App\Services\UserProfileService;
use Modules\UserProfile\App\Services\UserProfileSessionService;
use Modules\UserProfile\App\Services\UserProfileSettingsService;

class UserProfileController extends Controller
{
    public function __construct(
        protected RoleHierarchyService $roleHierarchy,
        protected UserProfileOverviewService $overviewService,
        protected UserActivityService $activityService,
        protected AvatarService $avatarService,
        protected UserProfileSettingsService $settingsService,
        protected UserSessionService $sessionService,
        protected UserProfileService $profileService,
        protected UserProfileSecurityService $securityService,
        protected UserProfileSessionService $profileSessionService,
        protected EmailVerificationService $emailVerificationService,
        protected RecoveryService $recoveryService
    ) {}

    /**
     * Prikaz pregleda profila ulogovanog korisnika.
     */
    public function overview(): View
    {
        return view('userprofile::overview', $this->overviewService->dataFor(Auth::user(), request()));
    }

    /**
     * Prikaz profila drugog korisnika (user panel) – za admine iz liste korisnika.
     */
    public function overviewForUser(User $user): View|RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.user-profile.overview');
        }

        $actor = Auth::user();
        if ($actor instanceof User && !$this->roleHierarchy->canViewUser($actor, $user)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }

        $data = $this->overviewService->dataFor($user, request());
        $data['viewUserMode'] = true;
        $data['activityDataUrl'] = route('admin.user-profile.activity.data', ['view_user_id' => $user->id]);
        $data['securityActivityDataUrl'] = route('admin.user-profile.security-activity.data', ['view_user_id' => $user->id]);

        return view('userprofile::overview', $data);
    }

    /**
     * Resolves user for profile data: view_user_id (when viewing another user) or current user.
     */
    private function userForProfileRequest(Request $request): User
    {
        $viewUserId = $request->get('view_user_id');
        if ($viewUserId && ($u = User::find($viewUserId))) {
            return $u;
        }
        return Auth::user();
    }

    /**
     * Vraća HTML timeline aktivnosti za AJAX (filter + opciono date_from, date_to).
     */
    public function activityData(Request $request): \Illuminate\Http\Response
    {
        $user = $this->userForProfileRequest($request);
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
        $user = $this->userForProfileRequest($request);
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

        $user = $this->profileService->updateProfileDetails(
            $user,
            $data,
            $request->file('avatar'),
            $request->filled('avatar_remove'),
            $request->ip()
        );

        if ($request->wantsJson() || $request->ajax()) {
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
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $this->securityService->changePassword(
            $user,
            $request->password,
            $request->boolean('logout_other_sessions'),
            $request->current_password,
            $request->ip()
        );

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
        $this->profileSessionService->revokeSession($user, $id, $request->ip());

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
        $this->profileSessionService->revokeAllSessions($user);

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
        $this->securityService->enableTwoFactor(Auth::user(), $request->ip());
        return $this->respondToProfileRequest($request, __('userprofile::userprofile.two_factor.enabled'), 'tab-bezbednost', ['refresh' => true]);
    }

    /**
     * Isključi 2FA: briše two_factor_confirmed_at, beleži u activity log.
     */
    public function disableTwoFactor(TwoFactorRequest $request): RedirectResponse|JsonResponse
    {
        $this->securityService->disableTwoFactor(Auth::user(), $request->ip());
        return $this->respondToProfileRequest($request, __('userprofile::userprofile.two_factor.disabled'), 'tab-bezbednost', ['refresh' => true]);
    }

    /**
     * Pošalji verifikacioni email ponovo; beleži u activity log, redirect na tab Bezbednost.
     */
    public function resendVerificationEmail(Request $request): RedirectResponse|JsonResponse
    {
        $result = $this->emailVerificationService->resend(Auth::user(), $request->ip());
        $msg = $result['message'];
        $isError = ! $result['success'];

        if ($request->wantsJson() || $request->ajax()) {
            return $isError ? response()->json(['message' => $msg], 422) : response()->json(['message' => $msg]);
        }
        if ($isError) {
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')->with('error', $msg);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('status', empty($result['already_verified']) ? 'verification-link-sent' : null)
            ->with('success', $msg);
    }

    /**
     * Pošalji link za reset lozinke na email ulogovanog korisnika; beleži u activity log.
     */
    public function sendPasswordResetLink(Request $request): RedirectResponse|JsonResponse
    {
        $result = $this->recoveryService->sendPasswordResetLink(Auth::user(), $request->ip());
        $msg = $result['message'];
        $isError = ! $result['success'];

        if ($request->wantsJson() || $request->ajax()) {
            return $isError ? response()->json(['message' => $msg], 422) : response()->json(['message' => $msg]);
        }
        if ($isError) {
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')->with('recovery_error', $msg);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('status', 'password-reset-link-sent')
            ->with('success', $msg);
    }

    /**
     * Ažurira rezervni (sekundarni) email za oporavak naloga.
     */
    public function updateBackupEmail(UpdateBackupEmailRequest $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $this->settingsService->updateBackupEmail(
            $user,
            $request->filled('backup_email') ? $request->input('backup_email') : null,
            $request->ip()
        );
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
