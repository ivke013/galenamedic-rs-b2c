<?php

namespace Modules\UserProfile\App\Services;

use Modules\Core\App\Entities\Country;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Models\UserSession;
use App\Services\Localization\LocaleService;
use App\Services\UserSessionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

/**
 * Priprema podataka za overview stranicu profila (view userprofile::overview).
 * Skuplja: korisnik, online status, aktivnosti (grupisane i za widget), sesije, bezbednosne aktivnosti,
 * procenat popunjenosti profila, jezici za admin, URL-ove za AJAX učitavanje aktivnosti.
 */
class UserProfileOverviewService
{
    public function __construct(
        protected ProfileCompletionService $profileCompletion,
        protected UserActivityService $activityService,
        protected LocaleService $localeService,
        protected UserSessionService $sessionService
    ) {}

    /**
     * Vraća sve podatke potrebne za view overview: user, aktivnosti, sesije, bezbednost, jezici, URL-ovi za AJAX.
     * userActivities se učitavaju sa ->with('causer') da bi se prikazalo "ko je izvršio" (npr. admin).
     *
     * @return array<string, mixed>
     */
    public function dataFor(User $user, Request $request): array
    {
        $activityFilter = $request->get('activity_filter', 'all');
        $activitiesGroupedByDay = $this->activityService->getFilteredAndGroupedActivities(
            $user,
            $activityFilter,
            $request->filled('date_from') ? $request->date_from : null,
            $request->filled('date_to') ? $request->date_to : null
        );

        $userSessions = UserSession::where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();
        $currentSessionId = $request->session()->getId();
        $userIsOnline = $userSessions->contains(
            fn (UserSession $s) => $s->last_activity && $s->last_activity->gte(Carbon::now()->subMinutes(5))
        );

        $securityRequest = new Request(['page' => 1, 'per_page' => 10]);
        $securityActivityPaginator = $this->activityService->getSecurityActivitiesPaginated($user, $securityRequest);

        return [
            'user' => $user,
            'countries' => Country::active()->sorted()->get(),
            'userIsOnline' => $userIsOnline,
            'userActivities' => Activity::with('causer')
                ->where(function ($q) use ($user) {
                    $morph = $user->getMorphClass();
                    $q->where(function ($q2) use ($user, $morph) {
                        $q2->where('causer_id', $user->id)->where('causer_type', $morph);
                    })->orWhere(function ($q2) use ($user, $morph) {
                        $q2->where('subject_id', $user->id)->where('subject_type', $morph);
                    });
                })
                ->latest()
                ->limit(50)
                ->get(),
            'activityFilter' => $activityFilter,
            'activitiesGroupedByDay' => $activitiesGroupedByDay,
            'activityCountLast7Days' => $this->activityService->getActivityCountLast7Days($user),
            'activityDataUrl' => route('admin.user-profile.activity.data'),
            'profileCompletionPercent' => $this->profileCompletion->percentage($user),
            'adminEnabledLanguages' => $this->localeService->getAdminEnabledLanguages(),
            'currentAdminLanguage' => app()->getLocale(),
            'userSessions' => $userSessions,
            'currentSessionId' => $currentSessionId,
            'sessionService' => $this->sessionService,
            'securityActivities' => $securityActivityPaginator->getCollection(),
            'securityActivityPaginator' => $securityActivityPaginator,
        ];
    }
}
