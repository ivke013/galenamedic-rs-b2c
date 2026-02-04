<?php

namespace Modules\UserProfile\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Localization\LocaleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;
use Carbon\Carbon;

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

        return view('userprofile::overview', [
            'user' => $user,
            'userActivities' => $userActivities,
            'activityCountLast7Days' => $activityCountLast7Days,
            'profileCompletionPercent' => $profileCompletionPercent,
            'adminEnabledLanguages' => $adminEnabledLanguages,
            'currentAdminLanguage' => $currentAdminLanguage,
        ]);
    }
}
