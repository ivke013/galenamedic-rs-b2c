<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Settings\StoreSettings;
use App\Events\Settings\SettingsUpdated;

/**
 * StoreSettingsController - Store tab
 * 
 * @package Modules\Settings\App\Http\Controllers
 */
class StoreSettingsController extends Controller
{
    /**
     * Display store settings form
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $settings = app(StoreSettings::class);
        return view('settings::store.index', compact('settings'));
    }

    /**
     * Update store settings
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $settings = app(StoreSettings::class);
        
        // TODO: Add validation
        foreach ($request->except(['_token', '_method']) as $key => $value) {
            $settings->$key = $value;
        }
        
        $settings->save();

        event(new SettingsUpdated('store', $request->except(['_token', '_method'])));

        return redirect()->back()->with('success', 'Store settings updated');
    }
}
