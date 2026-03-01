<?php

namespace Modules\Cms\App\Observers;

use Modules\Cms\App\Models\BlogCategory;

class BlogCategorySitemapObserver extends SitemapObserver
{
    public function created(BlogCategory $category): void
    {
        $this->dispatchSitemapRegeneration($category);
    }

    public function updated(BlogCategory $category): void
    {
        $this->dispatchSitemapRegeneration($category);
    }

    public function deleted(BlogCategory $category): void
    {
        $this->dispatchSitemapRegeneration($category);
    }

    protected function getAffectedStoreIds(mixed $model): ?array
    {
        return $model->store_id
            ? [$model->store_id]
            : $this->allActiveStoreIds();
    }
}
