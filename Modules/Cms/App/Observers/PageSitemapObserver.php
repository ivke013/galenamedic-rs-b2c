<?php

namespace Modules\Cms\App\Observers;

use Modules\Cms\App\Models\Page;

class PageSitemapObserver extends SitemapObserver
{
    public function created(Page $page): void
    {
        $this->dispatchSitemapRegeneration($page);
    }

    public function updated(Page $page): void
    {
        $this->dispatchSitemapRegeneration($page);
    }

    public function deleted(Page $page): void
    {
        $this->dispatchSitemapRegeneration($page);
    }

    protected function getAffectedStoreIds(mixed $model): ?array
    {
        return $model->store_id
            ? [$model->store_id]
            : $this->allActiveStoreIds();
    }
}
