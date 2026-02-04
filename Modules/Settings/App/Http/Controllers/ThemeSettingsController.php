<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Settings\ThemeSettings;
use App\Events\Settings\SettingsUpdated;

/**
 * ThemeSettingsController - Theme tab
 * 
 * @package Modules\Settings\App\Http\Controllers
 */
class ThemeSettingsController extends Controller
{
    /**
     * Display theme settings form
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $settings = app(ThemeSettings::class);
        return view('settings::theme.index', compact('settings'));
    }

    /**
     * Update theme settings
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $settings = app(ThemeSettings::class);
        
        // TODO: Add validation
        foreach ($request->except(['_token', '_method']) as $key => $value) {
            $settings->$key = $value;
        }
        
        $settings->save();

        event(new SettingsUpdated('theme', $request->except(['_token', '_method'])));

        return redirect()->back()->with('success', 'Theme settings updated');
    }
}
