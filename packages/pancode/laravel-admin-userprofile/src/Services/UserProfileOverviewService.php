<?php

namespace PanCode\UserProfile\Services;

use PanCode\UserProfile\Contracts\SessionServiceContract;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Spatie\Activitylog\Models\Activity;

class UserProfileOverviewService
{
    public function __construct(
        protected ProfileCompletionService $profileCompletion,
        protected UserActivityService $activityService,
        protected SessionServiceContract $sessionService
    ) {}

    protected function userModelClass(): string
    {
        return config('userprofile.models.user');
    }

    protected function userSessionModel(): string
    {
        return config('userprofile.models.user_session');
    }

    /**
     * Data for overview view.
     *
     * @param object $user User model (id)
     * @return array<string, mixed>
     */
    public function dataFor(object $user, Request $request): array
    {
        $userClass = $this->userModelClass();
        $userSessionModel = $this->userSessionModel();
        $activityFilter = $request->get('activity_filter', 'all');
        $activitiesGroupedByDay = $this->activityService->getFilteredAndGroupedActivities(
            $user,
            $activityFilter,
            $request->filled('date_from') ? $request->date_from : null,
            $request->filled('date_to') ? $request->date_to : null
        );

        $userSessions = $userSessionModel::where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();
        $currentSessionId = $request->session()->getId();
        $userIsOnline = $userSessions->contains(
            fn ($s) => $s->last_activity && $s->last_activity->gte(Carbon::now()->subMinutes(5))
        );

        $securityRequest = new Request(['page' => 1, 'per_page' => 10]);
        $securityActivityPaginator = $this->activityService->getSecurityActivitiesPaginated($user, $securityRequest);

        $adminEnabledLanguages = [];
        $localeServiceClass = config('userprofile.services.locale');
        if ($localeServiceClass && class_exists($localeServiceClass)) {
            $localeService = App::make($localeServiceClass);
            if (method_exists($localeService, 'getAdminEnabledLanguages')) {
                $adminEnabledLanguages = $localeService->getAdminEnabledLanguages();
            }
        }

        $routeNamePrefix = config('userprofile.route_name_prefix', 'admin.user-profile.');

        return [
            'user' => $user,
            'userIsOnline' => $userIsOnline,
            'userActivities' => Activity::where('causer_id', $user->id)
                ->where('causer_type', $userClass)
                ->latest()
                ->limit(50)
                ->get(),
            'activityFilter' => $activityFilter,
            'activitiesGroupedByDay' => $activitiesGroupedByDay,
            'activityCountLast7Days' => $this->activityService->getActivityCountLast7Days($user),
            'activityDataUrl' => route($routeNamePrefix . 'activity.data'),
            'profileCompletionPercent' => $this->profileCompletion->percentage($user),
            'adminEnabledLanguages' => $adminEnabledLanguages,
            'currentAdminLanguage' => app()->getLocale(),
            'userSessions' => $userSessions,
            'currentSessionId' => $currentSessionId,
            'sessionService' => $this->sessionService,
            'securityActivities' => $securityActivityPaginator->getCollection(),
            'securityActivityPaginator' => $securityActivityPaginator,
        ];
    }
}
