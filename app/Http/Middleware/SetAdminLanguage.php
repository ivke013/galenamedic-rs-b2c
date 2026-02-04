<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\Localization\LocaleService;

/**
 * SetAdminLanguage - Middleware za postavljanje admin UI jezika
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Admin UI localization koristi Laravel lang files
 * - Zasebno od content translations (JSON structures)
 * - Admin može menjati UI jezik admin panela nezavisno od storefront locale-a
 * 
 * @package App\Http\Middleware
 */
class SetAdminLanguage
{
    /**
     * LocaleService instance
     * 
     * @var LocaleService
     */
    protected LocaleService $localeService;

    /**
     * SetAdminLanguage constructor
     * 
     * @param LocaleService $localeService
     */
    public function __construct(LocaleService $localeService)
    {
        $this->localeService = $localeService;
    }

    /**
     * Handle an incoming request.
     * 
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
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
