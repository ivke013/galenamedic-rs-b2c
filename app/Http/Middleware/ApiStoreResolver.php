<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Modules\Store\App\Models\Store;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the current store for API requests.
 * Uses X-Store-Id header if present, otherwise resolves by host (same as StoreResolver).
 */
class ApiStoreResolver
{
    private const CACHE_KEY_PREFIX = 'store:domain:';

    public function handle(Request $request, Closure $next): Response
    {
        $store = $this->resolveStore($request);

        app()->instance('currentStore', $store);
        App::setLocale($store->locale);
        date_default_timezone_set($store->timezone);

        return $next($request);
    }

    private function resolveStore(Request $request): Store
    {
        $storeId = $request->header('X-Store-Id');
        if ($storeId !== null && $storeId !== '') {
            $store = Store::query()->active()->find((int) $storeId);
            if ($store) {
                return $store;
            }
        }

        $host = $this->normalizeHost($request->getHost());
        $store = $this->findStoreByDomain($host);

        if (! $store) {
            $store = $this->findDefaultStore();
        }

        if (! $store) {
            $store = Store::query()->active()->orderBy('id')->first();
        }

        if (! $store) {
            abort(503, 'No store configured. Please add at least one active store or provide valid X-Store-Id header.');
        }

        return $store;
    }

    private function normalizeHost(string $host): string
    {
        $host = strtolower(trim($host));

        return preg_replace('/^www\./', '', $host);
    }

    private function findStoreByDomain(string $host): ?Store
    {
        $cacheKey = self::CACHE_KEY_PREFIX.$host;

        $storeId = Cache::remember($cacheKey, (int) config('store.resolver_cache_ttl', 3600), function () use ($host) {
            $store = Store::query()
                ->active()
                ->where('domain', $host)
                ->first();

            return $store?->id;
        });

        if (! $storeId) {
            return null;
        }

        return Store::find($storeId);
    }

    private function findDefaultStore(): ?Store
    {
        $cacheKey = 'store:resolver:default';

        $storeId = Cache::remember($cacheKey, (int) config('store.resolver_cache_ttl', 3600), function () {
            $store = Store::query()
                ->active()
                ->default()
                ->first();

            return $store?->id;
        });

        if (! $storeId) {
            return null;
        }

        return Store::find($storeId);
    }
}
