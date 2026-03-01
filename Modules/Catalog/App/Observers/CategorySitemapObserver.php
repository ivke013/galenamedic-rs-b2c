<?php

namespace Modules\Catalog\App\Observers;

use App\Jobs\RegenerateSitemapJob;
use Modules\Catalog\App\Models\Category;

class CategorySitemapObserver
{
    public function created(Category $category): void
    {
        $this->dispatchSitemapRegeneration($category);
    }

    public function updated(Category $category): void
    {
        $this->dispatchSitemapRegeneration($category);
    }

    public function deleted(Category $category): void
    {
        $this->dispatchSitemapRegeneration($category);
    }

    private function dispatchSitemapRegeneration(Category $category): void
    {
        $storeIds = $category->stores()->pluck('stores.id')->all();
        RegenerateSitemapJob::dispatchAfterContentChange(
            empty($storeIds) ? null : $storeIds
        );
    }
}
