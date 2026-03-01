<?php

namespace Modules\Cms\App\Observers;

use Modules\Cms\App\Models\BlogPost;

class BlogPostSitemapObserver extends SitemapObserver
{
    public function created(BlogPost $post): void
    {
        $this->dispatchSitemapRegeneration($post);
    }

    public function updated(BlogPost $post): void
    {
        $this->dispatchSitemapRegeneration($post);
    }

    public function deleted(BlogPost $post): void
    {
        $this->dispatchSitemapRegeneration($post);
    }

    protected function getAffectedStoreIds(mixed $model): ?array
    {
        return $model->store_id
            ? [$model->store_id]
            : $this->allActiveStoreIds();
    }
}
