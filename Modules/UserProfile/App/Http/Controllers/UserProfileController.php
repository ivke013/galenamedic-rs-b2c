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
use Modules\UserProfile\App\Http\Requests\UpdateRoleRequest;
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

/**
 * Kontroler za stranicu profila u admin panelu (overview sa tabovima Pregled, Podešavanja, Aktivnost, Bezbednost).
 * Rute: /admin/user-profile (svoj profil), /admin/user-profile/view/{user} (profil drugog korisnika).
 * Sve izmene (detalji, uloga, lozinka, sesije, 2FA, tema, privatnost, rezervni email) idu kroz ovaj kontroler.
 * Za pregled/izmenu drugog korisnika koristi se view_user_id u requestu ili ruta overview.user.
 */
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
     * Super Admin može da menja sve; Admin može da menja samo niže uloge (ne Admin/Super Admin).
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

        $canEdit = $actor instanceof User && $this->roleHierarchy->canActOn($actor, $user);
        $data = $this->overviewService->dataFor($user, request());
        $data['viewUserMode'] = !$canEdit;
        $data['editingOtherUser'] = $canEdit;
        $data['viewUserId'] = $user->id;
        if ($canEdit && $actor instanceof User) {
            $allRoles = \Spatie\Permission\Models\Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
            $data['assignableRoles'] = $this->roleHierarchy->filterAssignableRoles($actor, $allRoles);
            foreach ($user->roles->pluck('name') as $name) {
                if (!isset($data['assignableRoles'][$name])) {
                    $data['assignableRoles'][$name] = $name;
                }
            }
        } else {
            $data['assignableRoles'] = [];
        }
        $data['activityDataUrl'] = route('admin.user-profile.activity.data', ['view_user_id' => $user->id]);
        $data['securityActivityDataUrl'] = route('admin.user-profile.security-activity.data', ['view_user_id' => $user->id]);

        return view('userprofile::overview', $data);
    }

    /**
     * Određuje korisnika za čitanje podataka profila: ako postoji view_user_id (pregled tuđeg profila), vraća tog korisnika, inače ulogovanog.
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
     * Određuje korisnika nad kojim se vrši izmena: ako admin edituje drugog (view_user_id) i sme da radi na njemu, vraća tog korisnika; inače ulogovanog.
     */
    private function userForUpdate(Request $request): User
    {
        $actor = Auth::user();
        if (!$actor instanceof User) {
            return Auth::user();
        }
        $viewUserId = $request->input('view_user_id');
        if ($viewUserId && ($target = User::find($viewUserId)) && $this->roleHierarchy->canActOn($actor, $target)) {
            return $target;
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
            'profileUser' => $user,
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
            'profileUser' => $user,
        ])->render();

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Čuva podešavanja email notifikacija za ulogovanog korisnika.
     */
    public function updateNotificationSettings(Request $request): RedirectResponse
    {
        $user = $this->userForUpdate($request);
        $this->settingsService->updateNotifications($user, [
            'notify_on_login' => $request->boolean('notify_on_login'),
            'notify_on_failed_login' => $request->boolean('notify_on_failed_login'),
            'notify_on_password_change' => $request->boolean('notify_on_password_change'),
        ]);

        return $this->respondToProfileRequest($request, __('userprofile::userprofile.notifications.saved'), 'tab-podesavanja');
    }

    /**
     * Čuva oba bloka iz taba Podešavanja: email notifikacije + privatnost i prikaz.
     */
    public function updateSettings(UpdateSettingsRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->userForUpdate($request);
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
        $user = $this->userForUpdate($request);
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

        if ($request->filled('role') && $user instanceof User && Auth::user() instanceof User && Auth::id() !== $user->id
            && $this->roleHierarchy->canActOn(Auth::user(), $user) && Auth::user()->can('users.update')) {
            $allRoles = \Spatie\Permission\Models\Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
            $assignable = $this->roleHierarchy->filterAssignableRoles(Auth::user(), $allRoles);
            foreach ($user->roles->pluck('name') as $name) {
                if (!isset($assignable[$name])) {
                    $assignable[$name] = $name;
                }
            }
            if (isset($assignable[$request->input('role')])) {
                $user->syncRoles([$request->input('role')]);
                $user->load('roles');
                activity()
                    ->causedBy(Auth::user())
                    ->performedOn($user)
                    ->useLog('userprofile')
                    ->log('updated role');
            }
        }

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
                    'role_names' => $user->getRoleNames()->implode(', ') ?: null,
                ],
            ]);
        }

        return $this->respondToProfileRequest($request, __('userprofile::userprofile.profile.saved'), 'tab-pregled');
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
        $user = $this->userForUpdate($request);
        $this->settingsService->updatePrivacy($user, [
            'visibility_name' => $request->input('visibility_name'),
            'hide_email' => $request->boolean('hide_email'),
            'analytics_cookies_consent' => $request->boolean('analytics_cookies_consent'),
        ]);

        return $this->respondToProfileRequest($request, __('userprofile::userprofile.privacy.saved'), 'tab-podesavanja');
    }

    /**
     * Menja ulogu korisnika (samo admin pri editovanju drugog korisnika).
     */
    public function updateRole(UpdateRoleRequest $request): RedirectResponse
    {
        $user = $this->userForUpdate($request);
        $user->syncRoles($request->input('role') ? [$request->input('role')] : []);

        activity()
            ->causedBy(Auth::user())
            ->performedOn($user)
            ->useLog('userprofile')
            ->log('updated role');

        return $this->respondToProfileRequest($request, __('usermanager::usermanager.role_updated'), 'tab-pregled');
    }

    /**
     * Promena lozinke: validacija, opciono logout ostalih sesija, email notifikacija, activity log.
     * Admin može da menja lozinku drugog korisnika bez current_password (putem view_user_id).
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->userForUpdate($request);
        $isEditingOtherUser = $user->id !== Auth::id();
        if ($isEditingOtherUser && $request->boolean('logout_other_sessions')) {
            $this->profileSessionService->revokeAllSessions($user);
        }
        $this->securityService->changePassword(
            $user,
            $request->password,
            $isEditingOtherUser ? false : $request->boolean('logout_other_sessions'),
            $isEditingOtherUser ? null : $request->current_password,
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
        $user = $this->userForUpdate($request);
        $this->profileSessionService->revokeSession($user, $id, $request->ip());

        $message = __('userprofile::userprofile.sessions.revoked_one');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'session_id' => $id]);
        }
        return $this->respondToProfileRequest($request, $message, 'tab-bezbednost');
    }

    /**
     * Odjavi sa svih uređaja. Kada admin menja drugog korisnika, samo opozove njegove sesije bez logout-a.
     */
    public function revokeAllSessions(Request $request): RedirectResponse
    {
        $user = $this->userForUpdate($request);
        $this->profileSessionService->revokeAllSessions($user);

        if ($user->id === Auth::id()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->with('status', __('userprofile::userprofile.sessions.revoked_all'));
        }

        return $this->respondToProfileRequest($request, __('userprofile::userprofile.sessions.revoked_all'), 'tab-bezbednost', ['refresh' => true]);
    }

    /**
     * Uključi 2FA (Email OTP): postavlja two_factor_confirmed_at, beleži u activity log.
     */
    public function enableTwoFactor(TwoFactorRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->userForUpdate($request);
        $this->securityService->enableTwoFactor($user, $request->ip());
        return $this->respondToProfileRequest($request, __('userprofile::userprofile.two_factor.enabled'), 'tab-bezbednost', ['refresh' => true]);
    }

    /**
     * Isključi 2FA: briše two_factor_confirmed_at, beleži u activity log.
     */
    public function disableTwoFactor(TwoFactorRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->userForUpdate($request);
        $this->securityService->disableTwoFactor($user, $request->ip());
        return $this->respondToProfileRequest($request, __('userprofile::userprofile.two_factor.disabled'), 'tab-bezbednost', ['refresh' => true]);
    }

    /**
     * Pošalji verifikacioni email ponovo; beleži u activity log, redirect na tab Bezbednost.
     */
    public function resendVerificationEmail(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->userForUpdate($request);
        $result = $this->emailVerificationService->resend($user, $request->ip());
        $msg = $result['message'];
        $isError = ! $result['success'];

        if ($request->wantsJson() || $request->ajax()) {
            return $isError ? response()->json(['message' => $msg], 422) : response()->json(['message' => $msg]);
        }
        if ($isError) {
            $route = $request->input('view_user_id') && ($t = User::find($request->input('view_user_id'))) && Auth::user() instanceof User && $this->roleHierarchy->canActOn(Auth::user(), $t)
                ? route('admin.user-profile.overview.user', $t) : route('admin.user-profile.overview');
            return redirect($route)->withFragment('tab-bezbednost')->with('error', $msg);
        }
        return $this->respondToProfileRequest($request, $msg, 'tab-bezbednost');
    }

    /**
     * Pošalji link za reset lozinke na email korisnika; beleži u activity log.
     */
    public function sendPasswordResetLink(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->userForUpdate($request);
        $result = $this->recoveryService->sendPasswordResetLink($user, $request->ip());
        $msg = $result['message'];
        $isError = ! $result['success'];

        if ($request->wantsJson() || $request->ajax()) {
            return $isError ? response()->json(['message' => $msg], 422) : response()->json(['message' => $msg]);
        }
        if ($isError) {
            $route = $request->input('view_user_id') && ($t = User::find($request->input('view_user_id'))) && Auth::user() instanceof User && $this->roleHierarchy->canActOn(Auth::user(), $t)
                ? route('admin.user-profile.overview.user', $t) : route('admin.user-profile.overview');
            return redirect($route)->withFragment('tab-bezbednost')->with('recovery_error', $msg);
        }
        return $this->respondToProfileRequest($request, $msg, 'tab-bezbednost');
    }

    /**
     * Ažurira rezervni (sekundarni) email za oporavak naloga.
     */
    public function updateBackupEmail(UpdateBackupEmailRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->userForUpdate($request);
        $this->settingsService->updateBackupEmail(
            $user,
            $request->filled('backup_email') ? $request->input('backup_email') : null,
            $request->ip()
        );
        return $this->respondToProfileRequest($request, __('userprofile::userprofile.recovery.backup_email_saved'), 'tab-bezbednost');
    }

    /**
     * Zajednički odgovor na akciju: za AJAX/JSON vraća JSON sa porukom; inače redirect na overview (tab fragment).
     * Ako je view_user_id u requestu i akter sme da edituje tog korisnika, redirect na overview.user.
     *
     * @param array<string, mixed> $extraJson dodatni ključevi u JSON odgovoru (npr. ['refresh' => true])
     */
    protected function respondToProfileRequest(Request $request, string $message, string $fragment, array $extraJson = []): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(array_merge(['message' => $message], $extraJson));
        }
        $viewUserId = $request->input('view_user_id');
        $target = $viewUserId ? User::find($viewUserId) : null;
        $route = ($target && Auth::user() instanceof User && $this->roleHierarchy->canActOn(Auth::user(), $target))
            ? route('admin.user-profile.overview.user', $target)
            : route('admin.user-profile.overview');

        return redirect($route)->withFragment($fragment)->with('success', $message);
    }
}
