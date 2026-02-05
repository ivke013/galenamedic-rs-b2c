<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\Localization\LocaleService;

/**
 * LanguageController - Controller za promenu admin UI jezika
 * 
 * @package App\Http\Controllers
 */
class LanguageController extends Controller
{
    /**
     * LocaleService instance
     * 
     * @var LocaleService
     */
    protected LocaleService $localeService;

    /**
     * LanguageController constructor
     * 
     * @param LocaleService $localeService
     */
    public function __construct(LocaleService $localeService)
    {
        $this->localeService = $localeService;
    }

    /**
     * Switch admin UI language
     * 
     * @param Request $request
     * @param string $language
     * @return \Illuminate\Http\RedirectResponse
     */
    public function switch(Request $request, string $language)
    {
        // Validate that language is enabled for admin
        if (!$this->localeService->isAdminLanguageEnabled($language)) {
            return redirect()->back()->with('error', 'Language is not enabled');
        }

        // Set language in session
        session(['admin_language' => $language]);

        // Log language change for logged-in user
        if (Auth::check()) {
            activity()
                ->causedBy(Auth::user())
                ->useLog('admin')
                ->withProperties(['language' => $language])
                ->log('changed admin language to ' . $language);
        }

        // Poruka za toast u novom jeziku
        app()->setLocale($language);
        $message = __('userprofile::userprofile.settings.language_switched');

        // Set language in cookie (expires in 1 year)
        return redirect()->back()->with('success', $message)->cookie('admin_language', $language, 525600);
    }
}
