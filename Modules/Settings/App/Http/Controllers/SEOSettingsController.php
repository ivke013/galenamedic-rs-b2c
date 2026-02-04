<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Settings\SEOSettings;
use App\Events\Settings\SettingsUpdated;

/**
 * SEOSettingsController - SEO tab
 * 
 * @package Modules\Settings\App\Http\Controllers
 */
class SEOSettingsController extends Controller
{
    /**
     * Display SEO settings form
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $settings = app(SEOSettings::class);
        return view('settings::seo.index', compact('settings'));
    }

    /**
     * Update SEO settings
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $settings = app(SEOSettings::class);
        
        // TODO: Add validation
        foreach ($request->except(['_token', '_method']) as $key => $value) {
            $settings->$key = $value;
        }
        
        $settings->save();

        event(new SettingsUpdated('seo', $request->except(['_token', '_method'])));

        return redirect()->back()->with('success', 'SEO settings updated');
    }
}
