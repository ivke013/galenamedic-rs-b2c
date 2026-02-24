<?php

namespace Modules\Catalog\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ScraperApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = config('catalog.scraper_api_key', '');
        if ($key === '' || $key === null) {
            return response()->json(['success' => false, 'message' => 'Scraper API nije konfigurisan (catalog.scraper_api_key)'], 500);
        }

        $provided = $request->header('X-API-Key') ?? $request->bearerToken();
        if ($provided !== $key) {
            return response()->json(['success' => false, 'message' => 'Neispravan API ključ'], 401);
        }

        return $next($request);
    }
}
