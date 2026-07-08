<?php

namespace App\Http\Controllers;

use App\Services\Localization\LocaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * LanguageController - Controller za promenu admin UI jezika
 */
class LanguageController extends Controller
{
    /**
     * LocaleService instance
     */
    protected LocaleService $localeService;

    /**
     * LanguageController constructor
     */
    public function __construct(LocaleService $localeService)
    {
        $this->localeService = $localeService;
    }

    /**
     * Switch admin UI language
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function switch(Request $request, string $language)
    {
        // Validate that language is enabled for admin
        if (! $this->localeService->isAdminLanguageEnabled($language)) {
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
                ->log('changed admin language to '.$language);
        }

        // Poruka za toast u novom jeziku
        app()->setLocale($language);
        $message = __('userprofile::userprofile.settings.language_switched');

        // Set language in cookie (expires in 1 year)
        return redirect()->back()->with('success', $message)->cookie('admin_language', $language, 525600);
    }

    /**
     * Switch storefront language (session + cookie), then redirect back.
     */
    public function switchStorefront(Request $request, string $locale)
    {
        $available = config('app.available_locales', ['en', 'sr']);
        if (! in_array($locale, $available, true)) {
            return redirect()->back();
        }

        session(['storefront_locale' => $locale]);
        $cookie = cookie('storefront_locale', $locale, 525600); // 1 year

        return redirect()->back()->cookie($cookie);
    }
}
