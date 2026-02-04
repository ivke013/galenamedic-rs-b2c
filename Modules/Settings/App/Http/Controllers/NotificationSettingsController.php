<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Settings\NotificationSettings;
use App\Events\Settings\SettingsUpdated;

/**
 * NotificationSettingsController - Notifications tab
 * 
 * @package Modules\Settings\App\Http\Controllers
 */
class NotificationSettingsController extends Controller
{
    /**
     * Display notification settings form
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $settings = app(NotificationSettings::class);
        return view('settings::notifications.index', compact('settings'));
    }

    /**
     * Update notification settings
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $settings = app(NotificationSettings::class);
        
        // TODO: Add validation
        foreach ($request->except(['_token', '_method']) as $key => $value) {
            $settings->$key = $value;
        }
        
        $settings->save();

        event(new SettingsUpdated('notifications', $request->except(['_token', '_method'])));

        return redirect()->back()->with('success', 'Notification settings updated');
    }
}
