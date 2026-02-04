<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Settings\PaymentSettings;
use App\Events\Settings\SettingsUpdated;

/**
 * PaymentSettingsController - Payments tab
 * 
 * @package Modules\Settings\App\Http\Controllers
 */
class PaymentSettingsController extends Controller
{
    /**
     * Display payment settings form
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $settings = app(PaymentSettings::class);
        return view('settings::payments.index', compact('settings'));
    }

    /**
     * Update payment settings
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $settings = app(PaymentSettings::class);
        
        // TODO: Add validation
        foreach ($request->except(['_token', '_method']) as $key => $value) {
            $settings->$key = $value;
        }
        
        $settings->save();

        event(new SettingsUpdated('payments', $request->except(['_token', '_method'])));

        return redirect()->back()->with('success', 'Payment settings updated');
    }
}
