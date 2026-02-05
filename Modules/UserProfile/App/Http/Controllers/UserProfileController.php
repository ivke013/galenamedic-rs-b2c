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
            $securityDescriptions = [
                'changed password', 'failed password change', 'revoked session', 'revoked all sessions',
                'enabled two factor authentication', 'disabled two factor authentication',
                'regenerated two factor backup codes', 'requested password reset link',
                'requested email verification resend', 'email verified',
            ];
            if (in_array($desc, $securityDescriptions, true)) {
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
                $label = __('userprofile.activity_filter.today');
            } elseif ($date->isSameDay($yesterday)) {
                $label = __('userprofile.activity_filter.yesterday');
            } else {
                $label = $date->locale(app()->getLocale())->translatedFormat('j. F Y.');
            }
            $groups[] = ['label' => $label, 'date' => $dateStr, 'activities' => $items->values()];
        }

        return $groups;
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
            ->whereIn('description', ['changed password', 'failed password change', 'changed email', 'enabled two factor authentication', 'disabled two factor authentication', 'regenerated two factor backup codes', 'requested email verification resend', 'email verified', 'requested password reset link', 'revoked session', 'revoked all sessions'])
            ->latest()
            ->limit(30)
            ->get();

        return $auth->concat($userprofile)
            ->sortByDesc('created_at')
            ->take(20)
            ->values();
    }

    /**
     * Bezbednosne aktivnosti sa filterom i paginacijom (za AJAX).
     */
    protected function getSecurityActivitiesPaginated(User $user, Request $request): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $securityDescriptions = [
            'changed password', 'failed password change', 'changed email',
            'enabled two factor authentication', 'disabled two factor authentication',
            'regenerated two factor backup codes', 'requested email verification resend',
            'email verified', 'requested password reset link', 'revoked session', 'revoked all sessions',
        ];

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
     * Čuva oba bloka iz taba Podešavanja: email notifikacije + privatnost i prikaz.
     */
    public function updateSettings(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'visibility_name' => ['nullable', 'in:public,logged_in,nobody'],
            'hide_email' => ['boolean'],
            'analytics_cookies_consent' => ['boolean'],
        ]);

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

        $notifLabels = [
            'notify_on_login' => 'Prijava na nalog',
            'notify_on_failed_login' => 'Neuspešan login',
            'notify_on_password_change' => 'Promena lozinke',
        ];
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
        $visibilityLabels = ['public' => 'Svi', 'logged_in' => 'Samo ulogovani', 'nobody' => 'Niko'];
        $privacyChanges = [];
        if (($oldPrivacy['visibility_name'] ?? null) !== $newVisibility) {
            $privacyChanges['visibility_name'] = [
                'label' => 'Ko vidi moje ime',
                'from' => $visibilityLabels[$oldPrivacy['visibility_name'] ?? ''] ?? '—',
                'to' => $visibilityLabels[$newVisibility ?? ''] ?? '—',
            ];
        }
        if ($oldPrivacy['hide_email'] !== $newHideEmail) {
            $privacyChanges['hide_email'] = ['label' => 'Sakrij email u prikazu', 'from' => $oldPrivacy['hide_email'] ? 'da' : 'ne', 'to' => $newHideEmail ? 'da' : 'ne'];
        }
        if ($oldPrivacy['analytics_cookies_consent'] !== $newAnalytics) {
            $privacyChanges['analytics_cookies_consent'] = ['label' => 'Pristanak na analitiku / kolačiće', 'from' => $oldPrivacy['analytics_cookies_consent'] ? 'da' : 'ne', 'to' => $newAnalytics ? 'da' : 'ne'];
        }
        if (! empty($privacyChanges)) {
            activity()->causedBy($user)->performedOn($user)->useLog('userprofile')
                ->withProperties(['changes' => $privacyChanges])->log('updated privacy settings');
        }

        $message = __('userprofile.settings.saved');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('admin.user-profile.overview')->withFragment('tab-podesavanja')
            ->with('success', $message);
    }

    /**
     * Ažurira detalje profila (ime, prezime, email, adresa, kontakt, avatar).
     */
    public function updateProfileDetails(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:255'],
            'contact_1' => ['nullable', 'string', 'max:100'],
            'contact_2' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'jmbg' => ['nullable', 'string', 'size:13', 'regex:/^[0-9]{13}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ], [], [
            'first_name' => __('userprofile.profile.fields.first_name'),
            'last_name' => __('userprofile.profile.fields.last_name'),
            'email' => __('userprofile.profile.fields.email'),
            'address' => __('userprofile.profile.fields.address'),
            'city' => __('userprofile.profile.fields.city'),
            'zip_code' => __('userprofile.profile.fields.zip_code'),
            'country' => __('userprofile.profile.fields.country'),
            'contact_1' => __('userprofile.profile.fields.contact_1'),
            'contact_2' => __('userprofile.profile.fields.contact_2'),
            'website' => __('userprofile.profile.fields.website'),
            'jmbg' => __('userprofile.profile.fields.jmbg'),
            'avatar' => __('userprofile.profile.fields.avatar'),
        ]);

        if ($validator->fails()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors()->toArray(),
                ], 422);
            }
            return redirect()->route('admin.user-profile.overview')
                ->withErrors($validator)
                ->withInput()
                ->with('open_edit_profile_modal', true);
        }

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
                $oldStr = $oldValue ? __('userprofile.profile.avatar_image') : '—';
                $newStr = $newValue ? __('userprofile.profile.avatar_image') : '—';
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
                'message' => __('userprofile.profile.saved'),
                'user' => [
                    'full_name' => $user->full_name ?: __('userprofile.general.default_name'),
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
            ->with('success', __('userprofile.profile.saved'));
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
    public function updatePassword(Request $request): RedirectResponse|JsonResponse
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

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()->toArray()], 422);
            }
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
        $message = __($successKey);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'refresh' => $request->boolean('logout_other_sessions')]);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', $message);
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

        $message = __('userprofile.sessions.revoked_one');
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

        return redirect()->route('login')->with('status', __('userprofile.sessions.revoked_all'));
    }

    /**
     * Uključi 2FA: generiše secret i backup kodove, beleži u activity log.
     */
    public function enableTwoFactor(Request $request): RedirectResponse|JsonResponse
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

        $message = __('userprofile.two_factor.enabled');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'recovery_codes' => $codes, 'refresh' => true]);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', $message)
            ->with('two_factor_recovery_codes', $codes);
    }

    /**
     * Isključi 2FA: briše secret i backup kodove, beleži u activity log.
     */
    public function disableTwoFactor(Request $request): RedirectResponse|JsonResponse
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

        $message = __('userprofile.two_factor.disabled');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'refresh' => true]);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', $message);
    }

    /**
     * Regeneriši backup kodove; beleži u activity log.
     */
    public function regenerateBackupCodes(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if (! $user->hasTwoFactorEnabled()) {
            $msg = __('userprofile.two_factor.not_enabled');
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $msg], 422);
            }
            return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
                ->with('error', $msg);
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

        $message = __('userprofile.two_factor.backup_codes_regenerated');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'recovery_codes' => $codes, 'refresh' => true]);
        }
        return redirect()->route('admin.user-profile.overview')->withFragment('tab-bezbednost')
            ->with('success', $message)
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
    public function resendVerificationEmail(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if ($user->hasVerifiedEmail()) {
            $msg = __('userprofile.email_verification.already_verified');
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

            $errMsg = __('userprofile.email_verification.send_failed');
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

        $msg = __('userprofile.email_verification.sent');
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

            $errMsg = __('userprofile.recovery.send_failed');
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
            $msg = __('userprofile.recovery.reset_link_sent');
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
}
