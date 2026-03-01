<?php

namespace Modules\Cms\App\Observers;

use App\Jobs\RegenerateSitemapJob;
use Modules\Store\App\Models\Store;

abstract class SitemapObserver
{
    protected function dispatchSitemapRegeneration(mixed $model): void
    {
        $storeIds = $this->getAffectedStoreIds($model);
        RegenerateSitemapJob::dispatchAfterContentChange($storeIds);
    }

    abstract protected function getAffectedStoreIds(mixed $model): ?array;

    protected function allActiveStoreIds(): array
    {
        return Store::query()->where('is_active', true)->pluck('id')->all();
    }
}
