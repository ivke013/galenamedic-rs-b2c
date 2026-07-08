<?php

namespace PanCode\UserProfile\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PanCode\UserProfile\Contracts\SessionServiceContract;
use PanCode\UserProfile\Http\Requests\UpdateBackupEmailRequest;
use PanCode\UserProfile\Http\Requests\UpdatePasswordRequest;
use PanCode\UserProfile\Http\Requests\UpdatePrivacySettingsRequest;
use PanCode\UserProfile\Http\Requests\UpdateProfileDetailsRequest;
use PanCode\UserProfile\Http\Requests\UpdateSettingsRequest;
use PanCode\UserProfile\Http\Requests\UpdateThemeRequest;
use PanCode\UserProfile\Http\Requests\TwoFactorRequest;
use PanCode\UserProfile\Services\AvatarService;
use PanCode\UserProfile\Services\EmailVerificationService;
use PanCode\UserProfile\Services\RecoveryService;
use PanCode\UserProfile\Services\UserActivityService;
use PanCode\UserProfile\Services\UserProfileOverviewService;
use PanCode\UserProfile\Services\UserProfileSecurityService;
use PanCode\UserProfile\Services\UserProfileService;
use PanCode\UserProfile\Services\UserProfileSessionService;
use PanCode\UserProfile\Services\UserProfileSettingsService;

class UserProfileController extends \Illuminate\Routing\Controller
{
    protected string $routePrefix;
    protected string $loginRoute;

    public function __construct(
        protected UserProfileOverviewService $overviewService,
        protected UserActivityService $activityService,
        protected AvatarService $avatarService,
        protected UserProfileSettingsService $settingsService,
        protected SessionServiceContract $sessionService,
        protected UserProfileService $profileService,
        protected UserProfileSecurityService $securityService,
        protected UserProfileSessionService $profileSessionService,
        protected EmailVerificationService $emailVerificationService,
        protected RecoveryService $recoveryService
    ) {
        $this->routePrefix = config('userprofile.route_name_prefix', 'admin.user-profile.');
        $this->loginRoute = config('userprofile.login_route', 'login');
    }

    public function overview(): View
    {
        return view('userprofile::overview', $this->overviewService->dataFor(Auth::user(), request()));
    }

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

    public function updateNotificationSettings(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $this->settingsService->updateNotifications($user, [
            'notify_on_login' => $request->boolean('notify_on_login'),
            'notify_on_failed_login' => $request->boolean('notify_on_failed_login'),
            'notify_on_password_change' => $request->boolean('notify_on_password_change'),
        ]);
        return redirect()->route($this->routePrefix . 'overview')->withFragment('tab-podesavanja')
            ->with('success', __('userprofile::userprofile.notifications.saved'));
    }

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
                    'full_name' => $user->full_name ?? __('userprofile::userprofile.general.default_name'),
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
        return redirect()->route($this->routePrefix . 'overview')
            ->with('success', __('userprofile::userprofile.profile.saved'));
    }

    public function updateTheme(UpdateThemeRequest $request): JsonResponse
    {
        $this->settingsService->recordThemeChange(Auth::user(), $request->validated('theme'));
        return response()->json(['ok' => true]);
    }

    public function updatePrivacySettings(UpdatePrivacySettingsRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $this->settingsService->updatePrivacy($user, [
            'visibility_name' => $request->input('visibility_name'),
            'hide_email' => $request->boolean('hide_email'),
            'analytics_cookies_consent' => $request->boolean('analytics_cookies_consent'),
        ]);
        return redirect()->route($this->routePrefix . 'overview')->withFragment('tab-podesavanja')
            ->with('success', __('userprofile::userprofile.privacy.saved'));
    }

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

    public function revokeSession(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $this->profileSessionService->revokeSession($user, $id, $request->ip());
        $message = __('userprofile::userprofile.sessions.revoked_one');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'session_id' => $id]);
        }
        return redirect()->route($this->routePrefix . 'overview')->withFragment('tab-bezbednost')
            ->with('success', $message);
    }

    public function revokeAllSessions(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $this->profileSessionService->revokeAllSessions($user);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route($this->loginRoute)->with('status', __('userprofile::userprofile.sessions.revoked_all'));
    }

    public function enableTwoFactor(TwoFactorRequest $request): RedirectResponse|JsonResponse
    {
        $this->securityService->enableTwoFactor(Auth::user(), $request->ip());
        return $this->respondToProfileRequest($request, __('userprofile::userprofile.two_factor.enabled'), 'tab-bezbednost', ['refresh' => true]);
    }

    public function disableTwoFactor(TwoFactorRequest $request): RedirectResponse|JsonResponse
    {
        $this->securityService->disableTwoFactor(Auth::user(), $request->ip());
        return $this->respondToProfileRequest($request, __('userprofile::userprofile.two_factor.disabled'), 'tab-bezbednost', ['refresh' => true]);
    }

    public function resendVerificationEmail(Request $request): RedirectResponse|JsonResponse
    {
        $result = $this->emailVerificationService->resend(Auth::user(), $request->ip());
        $msg = $result['message'];
        $isError = ! $result['success'];
        if ($request->wantsJson() || $request->ajax()) {
            return $isError ? response()->json(['message' => $msg], 422) : response()->json(['message' => $msg]);
        }
        if ($isError) {
            return redirect()->route($this->routePrefix . 'overview')->withFragment('tab-bezbednost')->with('error', $msg);
        }
        return redirect()->route($this->routePrefix . 'overview')->withFragment('tab-bezbednost')
            ->with('status', empty($result['already_verified']) ? 'verification-link-sent' : null)
            ->with('success', $msg);
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse|JsonResponse
    {
        $result = $this->recoveryService->sendPasswordResetLink(Auth::user(), $request->ip());
        $msg = $result['message'];
        $isError = ! $result['success'];
        if ($request->wantsJson() || $request->ajax()) {
            return $isError ? response()->json(['message' => $msg], 422) : response()->json(['message' => $msg]);
        }
        if ($isError) {
            return redirect()->route($this->routePrefix . 'overview')->withFragment('tab-bezbednost')->with('recovery_error', $msg);
        }
        return redirect()->route($this->routePrefix . 'overview')->withFragment('tab-bezbednost')
            ->with('status', 'password-reset-link-sent')
            ->with('success', $msg);
    }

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
     * @param array<string, mixed> $extraJson
     */
    protected function respondToProfileRequest(Request $request, string $message, string $fragment, array $extraJson = []): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(array_merge(['message' => $message], $extraJson));
        }
        return redirect()->route($this->routePrefix . 'overview')->withFragment($fragment)->with('success', $message);
    }
}
