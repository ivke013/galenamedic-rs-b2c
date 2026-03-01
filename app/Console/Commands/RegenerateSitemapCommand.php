<?php

namespace App\Console\Commands;

use App\Jobs\RegenerateSitemapJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Modules\Cms\App\Services\SeoService;
use Modules\Store\App\Models\Store;

class RegenerateSitemapCommand extends Command
{
    protected $signature = 'sitemap:regenerate-dirty {--force : Regenerate all stores, ignore dirty flag}';

    protected $description = 'Regenerate sitemaps for stores marked as dirty (content changed), or all stores with --force';

    public function handle(SeoService $seoService): int
    {
        $storeIds = $this->resolveStoreIds();

        if (empty($storeIds)) {
            $this->info('No stores to regenerate.');
            return self::SUCCESS;
        }

        foreach ($storeIds as $storeId) {
            try {
                $seoService->generateSitemap((int) $storeId);
                $this->line('Regenerated sitemap for store ' . $storeId);
            } catch (\Throwable $e) {
                $this->warn('Failed for store ' . $storeId . ': ' . $e->getMessage());
            }
        }

        Cache::forget(RegenerateSitemapJob::CACHE_KEY);
        $this->info('Done.');

        return self::SUCCESS;
    }

    private function resolveStoreIds(): array
    {
        if ($this->option('force')) {
            return Store::query()->where('is_active', true)->pluck('id')->all();
        }

        $dirty = Cache::get(RegenerateSitemapJob::CACHE_KEY);

        if ($dirty === null) {
            return [];
        }

        return $dirty === true
            ? Store::query()->where('is_active', true)->pluck('id')->all()
            : array_unique((array) $dirty);
    }
}
