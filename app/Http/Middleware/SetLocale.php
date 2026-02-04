<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\Localization\LocaleService;

/**
 * SetLocale - Middleware za postavljanje locale-a
 * 
 * @package App\Http\Middleware
 */
class SetLocale
{
    /**
     * LocaleService instance
     * 
     * @var LocaleService
     */
    protected LocaleService $localeService;

    /**
     * SetLocale constructor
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
        $locale = $request->segment(1);
        
        if ($this->localeService->isLocaleEnabled($locale)) {
            app()->setLocale($locale);
        } else {
            app()->setLocale($this->localeService->getDefaultLocale());
        }

        return $next($request);
    }
}
