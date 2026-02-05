<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

/**
 * ActivityLogController - Controller za Activity Logs drawer
 * 
 * @package App\Http\Controllers
 */
class ActivityLogController extends Controller
{
    /**
     * Get recent activity logs
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $limit = $request->get('limit', 20);
        
        $activities = Activity::with(['causer'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($activity) {
                return [
                    'id' => $activity->id,
                    'description' => $activity->description,
                    'log_name' => $activity->log_name,
                    'causer_name' => $activity->causer ? $activity->causer->name : 'System',
                    'causer_email' => $activity->causer ? $activity->causer->email : null,
                    'causer_avatar' => $activity->causer ? asset('admin-default/assets/media/avatars/300-1.jpg') : null,
                    'subject_type' => $activity->subject_type,
                    'subject_id' => $activity->subject_id,
                    'properties' => $activity->properties,
                    'created_at' => $activity->created_at,
                    'created_at_human' => $activity->created_at->diffForHumans(),
                    'created_at_formatted' => $activity->created_at->format('M d, Y h:i A'),
                ];
            });
        
        return response()->json([
            'success' => true,
            'data' => $activities,
        ]);
    }

    /**
     * Označi sve activity logove kao pročitane (skida badge).
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        Auth::user()?->update(['activity_log_read_at' => now()]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return back();
    }
}
