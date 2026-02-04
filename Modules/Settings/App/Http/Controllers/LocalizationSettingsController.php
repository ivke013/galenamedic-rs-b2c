<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Settings\LocalizationSettings;
use App\Events\Settings\SettingsUpdated;

/**
 * LocalizationSettingsController - Localization tab
 * 
 * @package Modules\Settings\App\Http\Controllers
 */
class LocalizationSettingsController extends Controller
{
    /**
     * Display localization settings form
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $settings = app(LocalizationSettings::class);
        return view('settings::localization.index', compact('settings'));
    }

    /**
     * Update localization settings
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $settings = app(LocalizationSettings::class);
        
        // TODO: Add validation
        foreach ($request->except(['_token', '_method']) as $key => $value) {
            $settings->$key = $value;
        }
        
        $settings->save();

        event(new SettingsUpdated('localization', $request->except(['_token', '_method'])));

        return redirect()->back()->with('success', 'Localization settings updated');
    }
}
