<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For storefront requests, allow user to override locale via session/cookie (storefront_locale).
 * Runs after StoreResolver; if storefront_locale is set and valid, use it instead of store locale.
 */
class SetStorefrontLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin*') || $request->is('dashboard*')) {
            return $next($request);
        }

        $locale = $request->cookie('storefront_locale')
            ?? session('storefront_locale');

        $available = config('app.available_locales', ['en', 'sr']);
        if ($locale && in_array($locale, $available, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
