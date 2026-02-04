<?php

namespace Modules\UserProfile\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Localization\LocaleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->with('success', __('Podešavanja notifikacija su sačuvana.'));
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
}
