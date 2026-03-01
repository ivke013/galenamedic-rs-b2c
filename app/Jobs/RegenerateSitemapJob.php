<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Cms\App\Services\SeoService;
use Modules\Store\App\Models\Store;

class RegenerateSitemapJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const CACHE_KEY = 'sitemap_dirty_stores';
    private const CACHE_TTL = 3600;
    private const THROTTLE_MINUTES = 2;
    private const LAST_REGENERATED_KEY = 'sitemap_last_regenerated';

    public function __construct(
        private ?array $storeIds = null
    ) {}

    public function handle(SeoService $seoService): void
    {
        $storeIds = $this->storeIds ?? $this->getDirtyStoreIds();

        if (empty($storeIds)) {
            return;
        }

        $throttleKey = self::LAST_REGENERATED_KEY . '_' . implode('_', $storeIds);
        $lastRun = Cache::get($throttleKey);
        if ($lastRun && $lastRun->addMinutes(self::THROTTLE_MINUTES)->isFuture()) {
            return;
        }

        foreach ($storeIds as $storeId) {
            try {
                $seoService->generateSitemap((int) $storeId);
            } catch (\Throwable $e) {
                Log::warning('Sitemap regeneration failed for store ' . $storeId . ': ' . $e->getMessage());
            }
        }

        Cache::put($throttleKey, now(), 3600);
        Cache::forget(self::CACHE_KEY);
    }

    private function getDirtyStoreIds(): array
    {
        $ids = Cache::get(self::CACHE_KEY, []);

        if ($ids === true || empty($ids)) {
            return Store::query()->where('is_active', true)->pluck('id')->all();
        }

        return array_unique((array) $ids);
    }

    public static function markDirty(?array $storeIds = null): void
    {
        if ($storeIds === null || $storeIds === []) {
            Cache::put(self::CACHE_KEY, true, self::CACHE_TTL);
            return;
        }

        $existing = Cache::get(self::CACHE_KEY, []);
        $existing = $existing === true ? [] : (array) $existing;
        $merged = array_unique(array_merge($existing, $storeIds));
        Cache::put(self::CACHE_KEY, $merged, self::CACHE_TTL);
    }

    public static function dispatchAfterContentChange(?array $storeIds = null): void
    {
        self::markDirty($storeIds);
        self::dispatch()->delay(now()->addMinutes(10));
    }

    public function uniqueId(): string
    {
        return 'sitemap_regenerate';
    }

    public function uniqueFor(): int
    {
        return 660;
    }
}
