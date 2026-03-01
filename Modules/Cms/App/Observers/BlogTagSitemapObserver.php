<?php

namespace Modules\Cms\App\Observers;

use Modules\Cms\App\Models\BlogTag;

class BlogTagSitemapObserver extends SitemapObserver
{
    public function created(BlogTag $tag): void
    {
        $this->dispatchSitemapRegeneration($tag);
    }

    public function updated(BlogTag $tag): void
    {
        $this->dispatchSitemapRegeneration($tag);
    }

    public function deleted(BlogTag $tag): void
    {
        $this->dispatchSitemapRegeneration($tag);
    }

    protected function getAffectedStoreIds(mixed $model): ?array
    {
        return $model->store_id
            ? [$model->store_id]
            : $this->allActiveStoreIds();
    }
}
