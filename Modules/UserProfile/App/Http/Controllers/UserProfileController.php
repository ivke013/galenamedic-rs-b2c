<?php

namespace Modules\UserProfile\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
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

        return view('userprofile::overview', [
            'user' => $user,
            'userActivities' => $userActivities,
            'activityCountLast7Days' => $activityCountLast7Days,
        ]);
    }
}
