<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Settings\ShippingSettings;
use App\Events\Settings\SettingsUpdated;

/**
 * ShippingSettingsController - Shipping tab
 * 
 * @package Modules\Settings\App\Http\Controllers
 */
class ShippingSettingsController extends Controller
{
    /**
     * Display shipping settings form
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $settings = app(ShippingSettings::class);
        return view('settings::shipping.index', compact('settings'));
    }

    /**
     * Update shipping settings
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $settings = app(ShippingSettings::class);
        
        // TODO: Add validation
        foreach ($request->except(['_token', '_method']) as $key => $value) {
            $settings->$key = $value;
        }
        
        $settings->save();

        event(new SettingsUpdated('shipping', $request->except(['_token', '_method'])));

        return redirect()->back()->with('success', 'Shipping settings updated');
    }
}
