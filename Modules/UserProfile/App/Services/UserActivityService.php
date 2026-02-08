<?php

namespace Modules\UserProfile\App\Services;

use Modules\UserManager\App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\UserProfile\App\Support\UserProfileActivity;
use Spatie\Activitylog\Models\Activity;

class UserActivityService
{
    private const PROFILE_DESCRIPTIONS = [
        'updated profile details',
        'updated notification settings',
        'updated privacy settings',
        'updated role',
    ];

    /**
     * Vraća aktivnosti filtrirane po tipu i datumima, grupisane po danu.
     *
     * @return array<int, array{label: string, date: string, activities: \Illuminate\Support\Collection}>
     */
    public function getFilteredAndGroupedActivities(
        User $user,
        string $activityFilter = 'all',
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $limit = 50
    ): array {
        $userMorph = $user->getMorphClass();
        $query = Activity::where(function ($q) use ($user, $userMorph) {
            $q->where(function ($q2) use ($user, $userMorph) {
                $q2->where('causer_id', $user->id)->where('causer_type', $userMorph);
            })->orWhere(function ($q2) use ($user, $userMorph) {
                $q2->where('subject_id', $user->id)->where('subject_type', $userMorph);
            });
        });

        [$dateFrom, $dateTo] = $this->clampDates($dateFrom, $dateTo);
        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $activities = $query->latest()->limit($limit)->get();
        $filtered = $this->filterActivitiesByType($activities, $activityFilter);

        return $this->groupActivitiesByDay($filtered);
    }

    public function getSecurityActivitiesPaginated(User $user, Request $request): LengthAwarePaginator
    {
        $securityDescriptions = UserProfileActivity::securityDescriptions();

        $query = Activity::where(function ($q) use ($user, $securityDescriptions) {
            $q->where(function ($q2) use ($user) {
                $q2->where('log_name', 'auth')
                    ->where(function ($q3) use ($user) {
                        $q3->where(function ($q4) use ($user) {
                            $q4->where('causer_id', $user->id)
                                ->where('causer_type', $user->getMorphClass())
                                ->where('description', 'logged in');
                        })->orWhere(function ($q4) use ($user) {
                            $q4->where('description', 'failed login attempt')
                                ->where('properties->email', $user->email);
                        });
                    });
            })->orWhere(function ($q2) use ($user, $securityDescriptions) {
                $userMorph = $user->getMorphClass();
                $q2->where('log_name', 'userprofile')
                    ->whereIn('description', $securityDescriptions)
                    ->where(function ($q3) use ($user, $userMorph) {
                        $q3->where(function ($q4) use ($user, $userMorph) {
                            $q4->where('causer_id', $user->id)->where('causer_type', $userMorph);
                        })->orWhere(function ($q4) use ($user, $userMorph) {
                            $q4->where('subject_id', $user->id)->where('subject_type', $userMorph);
                        });
                    });
            });
        });

        [$dateFrom, $dateTo] = $this->clampDates(
            $request->filled('date_from') ? $request->date_from : null,
            $request->filled('date_to') ? $request->date_to : null
        );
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

    public function getActivityCountLast7Days(User $user): int
    {
        $userMorph = $user->getMorphClass();
        return Activity::where(function ($q) use ($user, $userMorph) {
            $q->where(function ($q2) use ($user, $userMorph) {
                $q2->where('causer_id', $user->id)->where('causer_type', $userMorph);
            })->orWhere(function ($q2) use ($user, $userMorph) {
                $q2->where('subject_id', $user->id)->where('subject_type', $userMorph);
            });
        })
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->count();
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    protected function clampDates(?string $dateFrom, ?string $dateTo): array
    {
        $today = Carbon::today()->format('Y-m-d');
        if ($dateFrom && $dateFrom > $today) {
            $dateFrom = $today;
        }
        if ($dateTo && $dateTo > $today) {
            $dateTo = $today;
        }
        if ($dateFrom && $dateTo && $dateTo < $dateFrom) {
            $dateTo = $dateFrom;
        }

        return [$dateFrom, $dateTo];
    }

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
            if (in_array($desc, self::PROFILE_DESCRIPTIONS, true) || str_starts_with($desc, 'changed theme to')) {
                return 'profile';
            }
        }

        return null;
    }

    protected function filterActivitiesByType(Collection $activities, string $filter): Collection
    {
        if ($filter === 'all') {
            return $activities;
        }

        return $activities->filter(fn (Activity $a) => $this->getActivityCategory($a) === $filter)->values();
    }

    /**
     * @return array<int, array{label: string, date: string, activities: \Illuminate\Support\Collection}>
     */
    protected function groupActivitiesByDay(Collection $activities): array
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
}
