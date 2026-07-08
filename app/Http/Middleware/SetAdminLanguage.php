<?php

namespace App\Http\Middleware;

use App\Services\Localization\LocaleService;
use Closure;
use Illuminate\Http\Request;

/**
 * SetAdminLanguage - Middleware za postavljanje admin UI jezika
 *
 * ARHITEKTONSKI PRINCIPI:
 * - Admin UI localization koristi Laravel lang files
 * - Zasebno od content translations (JSON structures)
 * - Admin može menjati UI jezik admin panela nezavisno od storefront locale-a
 */
class SetAdminLanguage
{
    /**
     * LocaleService instance
     */
    protected LocaleService $localeService;

    /**
     * SetAdminLanguage constructor
     */
    public function __construct(LocaleService $localeService)
    {
        $this->localeService = $localeService;
    }

    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Only set admin UI language on admin/dashboard routes; storefront uses store locale or storefront_locale
        if (! $request->is('admin*') && ! $request->is('dashboard*')) {
            return $next($request);
        }

        // Check if user has selected admin language preference
        $adminLanguage = $request->cookie('admin_language')
            ?? session('admin_language')
            ?? $this->localeService->getAdminDefaultLanguage();

        // Validate that language is enabled for admin
        if ($this->localeService->isAdminLanguageEnabled($adminLanguage)) {
            app()->setLocale($adminLanguage);
        } else {
            app()->setLocale($this->localeService->getAdminDefaultLanguage());
        }

        return $next($request);
    }
}
