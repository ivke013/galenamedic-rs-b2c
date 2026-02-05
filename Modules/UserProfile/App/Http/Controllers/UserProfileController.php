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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Carbon\Carbon;
use App\Notifications\PasswordChangedNotification;
use Modules\UserProfile\App\Http\Requests\UpdateBackupEmailRequest;
use Modules\UserProfile\App\Http\Requests\UpdatePasswordRequest;
use Modules\UserProfile\App\Http\Requests\UpdatePrivacySettingsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateProfileDetailsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateSettingsRequest;
use Modules\UserProfile\App\Http\Requests\UpdateThemeRequest;
use Modules\UserProfile\App\Http\Requests\TwoFactorRequest;
use Modules\UserProfile\App\Support\UserProfileActivity;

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

        $activityFilter = request('activity_filter', 'all');
        $filteredActivities = $this->filterActivitiesByType($userActivities, $activityFilter);
        $activitiesGroupedByDay = $this->groupActivitiesByDay($filteredActivities);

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

        $userIsOnline = $userSessions->contains(fn (UserSession $s) => $s->last_activity && $s->last_activity->gte(Carbon::now()->subMinutes(5)));

        $securityActivityRequest = new Request(['page' => 1, 'per_page' => 10]);
        $securityActivityPaginator = $this->getSecurityActivitiesPaginated($user, $securityActivityRequest);

        return view('userprofile::overview', [
            'user' => $user,
            'userIsOnline' => $userIsOnline,
            'userActivities' => $userActivities,
            'activityFilter' => $activityFilter,
            'activitiesGroupedByDay' => $activitiesGroupedByDay,
            'activityCountLast7Days' => $activityCountLast7Days,
            'activityDataUrl' => route('admin.user-profile.activity.data'),
            'profileCompletionPercent' => $profileCompletionPercent,
            'adminEnabledLanguages' => $adminEnabledLanguages,
            'currentAdminLanguage' => $currentAdminLanguage,
            'userSessions' => $userSessions,
            'currentSessionId' => $currentSessionId,
            'sessionService' => $sessionService,
            'securityActivities' => $securityActivityPaginator->getCollection(),
            'securityActivityPaginator' => $securityActivityPaginator,
        ]);
    }

    /**
     * Vraća HTML timeline aktivnosti za AJAX (filter + opciono date_from, date_to).
     */
    public function activityData(Request $request): \Illuminate\Http\Response
    {
        $user = Auth::user();
        $query = Activity::where('causer_id', $user->id)
            ->where('causer_type', User::class);

        $today = Carbon::today()->format('Y-m-d');
        $dateFrom = $request->filled('date_from') ? $request->date_from : null;
        $dateTo = $request->filled('date_to') ? $request->date_to : null;
        if ($dateFrom && $dateFrom > $today) {
            $dateFrom = $today;
        }
        if ($dateTo && $dateTo > $today) {
            $dateTo = $today;
        }
        if ($dateFrom && $dateTo && $dateTo < $dateFrom) {
            $dateTo = $dateFrom;
        }
        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $userActivities = $query->latest()->limit(50)->get();
        $activityFilter = $request->get('activity_filter', 'all');
        $filteredActivities = $this->filterActivitiesByType($userActivities, $activityFilter);
        $activitiesGroupedByDay = $this->groupActivitiesByDay($filteredActivities);

        $html = view('userprofile::partials.activity-timeline', [
            'activitiesGroupedByDay' => $activitiesGroupedByDay,
        ])->render();

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Kategorija aktivnosti za filter: security, profile, system (ili null = ostalo, prikazuje se samo u "Sve").
     */
    protected function getActivityCategory(Activity $activity): ?string
    {
        $logName = $activity->log_name;
        $desc = $activity->description ?? '';

        if ($logName === 'auth') {
            return 'system';
        }

        if ($logName === 'userprofile') {
            if (in_array($desc, UserProfileActivity::SECURITY_DESCRIPTIONS, true)) {
                return 'security';
            }
            $profileDescriptions = ['updated profile details', 'updated notification settings', 'updated privacy settings'];
            if (in_array($desc, $profileDescriptions, true) || str_starts_with($desc, 'changed theme to')) {
                return 'profile';
            }
        }

        return null;
    }

    /**
     * Filtrira aktivnosti po tipu: all | security | profile | system.
     */
    protected function filterActivitiesByType($activities, string $filter): \Illuminate\Support\Collection
    {
        if ($filter === 'all') {
            return $activities;
        }
        return $activities->filter(fn (Activity $a) => $this->getActivityCategory($a) === $filter)->values();
    }

    /**
     * Grupiše aktivnosti po danu. Vraća niz [ ['label' => 'Danas', 'activities' => [...]], ... ].
     */
    protected function groupActivitiesByDay(\Illuminate\Support\Collection $activities): array
    {
        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();
        $groups = [];
        $byDate = $activities->groupBy(fn (Activity $a) => $a->created_at->format('Y-m-d'));

        foreach ($byDate as $dateStr => $items) {
            $date = Carbon::parse($dateStr);
            if ($date->isSameDay($today)) {
                $label = __('userprofile::userprofile.activity_filter.today');
            } elseif ($date->isSameDay($yesterday)) {
                $label = __('userprofile::userprofile.activity_filter.yesterday');
            } else {
                $label = $date->locale(app()->getLocale())->translatedFormat('j. F Y.');
            }
            $groups[] = ['label' => $label, 'date' => $dateStr, 'activities' => $items->values()];
        }

        return $groups;
    }

    /**
     * Bezbednosne aktivnosti sa filterom i paginacijom (za AJAX).
     */
    protected function getSecurityActivitiesPaginated(User $user, Request $request): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $securityDescriptions = UserProfileActivity::securityDescriptions();

        $query = Activity::where(function ($q) use ($user, $securityDescriptions) {
            $q->where(function ($q2) use ($user) {
                $q2->where('log_name', 'auth')
                    ->where(function ($q3) use ($user) {
                        $q3->where(function ($q4) use ($user) {
                            $q4->where('causer_id', $user->id)
                                ->where('causer_type', User::class)
                                ->where('description', 'logged in');
                        })->orWhere(function ($q4) use ($user) {
                            $q4->where('description', 'failed login attempt')
                                ->where('properties->email', $user->email);
                        });
                    });
            })->orWhere(function ($q2) use ($user, $securityDescriptions) {
                $q2->where('log_name', 'userprofile')
                    ->where('causer_id', $user->id)
                    ->where('causer_type', User::class)
                    ->whereIn('description', $securityDescriptions);
            });
        });

        $today = Carbon::today()->format('Y-m-d');
        $dateFrom = $request->filled('date_from') ? $request->date_from : null;
        $dateTo = $request->filled('date_to') ? $request->date_to : null;
        if ($dateFrom && $dateFrom > $today) {
            $dateFrom = $today;
        }
        if ($dateTo && $dateTo > $today) {
            $dateTo = $today;
        }
        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }
        if ($request->filled('event_type')) {
            $query->where('description', $request->event_type);
        }

        $perPage = (int) $request->get('per_page', 10);
        $perPage = max(5, min(50, $perPage));

        return $query->latest()->paginate($perPage);
    }

    /**
     * Vraća HTML tabele bezbednosnih aktivnosti za AJAX (filter + paginacija).
     */
    public function securityActivityData(Request $request): \Illuminate\Http\Response
    {
        $user = Auth::user();
        $sessionService = app(UserSessionService::class);
        $paginator = $this->getSecurityActivitiesPaginated($user, $request);

        $html = view('userprofile::partials.security-activities-table', [
            'securityActivities' => $paginator->getCollection(),
            'sessionService' => $sessionService,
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

        $labels = UserProfileActivity::notificationLabels();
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
            ->with('success', __('userprofile::userprofile.notifications.saved'));
    }

    /**
     * Čuva oba bloka iz taba Podešavanja: email notifikacije + privatnost i prikaz.
     */
    public function updateSettings(UpdateSettingsRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        $oldNotif = [
            'notify_on_login' => $user->notify_on_login,
            'notify_on_failed_login' => $user->notify_on_failed_login,
            'notify_on_password_change' => $user->notify_on_password_change,
        ];
        $newNotif = [
            'notify_on_login' => $request->boolean('notify_on_login'),
            'notify_on_failed_login' => $request->boolean('notify_on_failed_login'),
            'notify_on_password_change' => $request->boolean('notify_on_password_change'),
        ];

        $oldPrivacy = [
            'visibility_name' => $user->visibility_name,
            'hide_email' => $user->hide_email,
            'analytics_cookies_consent' => $user->analytics_cookies_consent,
        ];
        $newVisibility = $request->input('visibility_name');
        $newHideEmail = $request->boolean('hide_email');
        $newAnalytics = $request->boolean('analytics_cookies_consent');
        $newPrivacy = [
            'visibility_name' => $newVisibility,
            'hide_email' => $newHideEmail,
            'analytics_cookies_consent' => $newAnalytics,
        ];

        $user->update(array_merge($newNotif, $newPrivacy));

        $notifLabels = UserProfileActivity::notificationLabels();
        // Jedan activity zapis za sve promene notifikacija (svako polje u properties['changes']).
        $notifChanges = [];
        foreach (['notify_on_login', 'notify_on_failed_login', 'notify_on_password_change'] as $key) {
            if ($oldNotif[$key] !== $newNotif[$key]) {
                $notifChanges[$key] = ['label' => $notifLabels[$key], 'from' => $oldNotif[$key], 'to' => $newNotif[$key]];
            }
        }
        if (! empty($notifChanges)) {
            activity()->causedBy($user)->performedOn($user)->useLog('userprofile')
                ->withProperties(['changes' => $notifChanges])->log('updated notification settings');
        }

        // Jedan activity zapis za sve promene privatnosti (svako polje u properties['changes']).
        $visibilityLabels = UserProfileActivity::visibilityLabels();
        $privacyLabels = UserProfileActivity::privacyChangeLabels();
        $privacyChanges = [];
        if (($oldPrivacy['visibility_name'] ?? null) !== $newVisibility) {
            $privacyChanges['visibility_name'] = [
                'label' => $privacyLabels['visibility_name'] ?? 'Ko vidi moje ime',
                'from' => $visibilityLabels[$oldPrivacy['visibility_name'] ?? ''] ?? '—',
                'to' => $visibilityLabels[$newVisibility ?? ''] ?? '—',
            ];
        }
        if ($oldPrivacy['hide_email'] !== $newHideEmail) {
            $privacyChanges['hide_email'] = ['label' => $privacyLabels['hide_email'] ?? 'Sakrij email', 'from' => $oldPrivacy['hide_email'] ? 'da' : 'ne', 'to' => $newHideEmail ? 'da' : 'ne'];
        }
        if ($oldPrivacy['analytics_cookies_consent'] !== $newAnalytics) {
            $privacyChanges['analytics_cookies_consent'] = ['label' => $privacyLabels['analytics_cookies_consent'] ?? 'Analitika', 'from' => $oldPrivacy['analytics_cookies_consent'] ? 'da' : 'ne', 'to' => $newAnalytics ? 'da' : 'ne'];
        }
        if (! empty($privacyChanges)) {
            activity()->causedBy($user)->performedOn($user)->useLog('userprofile')
                ->withProperties(['changes' => $privacyChanges])->log('updated privacy settings');
        }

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
            $dir = public_path('avatars');
            File::ensureDirectoryExists($dir);
            $oldPath = $user->avatar;
            $file = $request->file('avatar');
            $name = Str::random(40) . '.' . $file->getClientOriginalExtension();
            $path = $dir . DIRECTORY_SEPARATOR . $name;
            $file->move($dir, $name);
            $data['avatar'] = 'avatars/' . $name;
            if ($oldPath) {
                if (str_starts_with($oldPath, 'avatars/') && File::exists(public_path($oldPath))) {
                    File::delete(public_path($oldPath));
                } elseif (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        } elseif ($request->filled('avatar_remove')) {
            if ($user->avatar) {
                if (str_starts_with($user->avatar, 'avatars/') && File::exists(public_path($user->avatar))) {
                    File::delete(public_path($user->avatar));
                } elseif (Storage::disk('public')->exists($user->avatar)) {
                    Storage::disk('public')->delete($user->avatar);
                }
            }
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
        $user = Auth::user();
        $theme = $request->validated('theme');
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
    public function updatePrivacySettings(UpdatePrivacySettingsRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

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
