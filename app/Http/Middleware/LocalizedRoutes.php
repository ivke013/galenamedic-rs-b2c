<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\Localization\LocaleService;

/**
 * LocalizedRoutes - Middleware za lokalizovane rute
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - URL struktura: `/{locale}/...` za storefront
 * - Automatsko postavljanje locale-a iz URL-a
 * - Fallback na default locale ako locale nije validan
 * 
 * @package App\Http\Middleware
 */
class LocalizedRoutes
{
    /**
     * LocaleService instance
     * 
     * @var LocaleService
     */
    protected LocaleService $localeService;

    /**
     * LocalizedRoutes constructor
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
        // Extract locale from URL segment
        $locale = $request->segment(1);
        
        // Check if locale is enabled
        if ($locale && $this->localeService->isLocaleEnabled($locale)) {
            app()->setLocale($locale);
        } else {
            // Use default locale if no valid locale in URL
            app()->setLocale($this->localeService->getDefaultLocale());
        }

        return $next($request);
    }
}
