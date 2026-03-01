<?php

namespace Modules\Catalog\App\Observers;

use App\Jobs\RegenerateSitemapJob;
use Modules\Catalog\App\Models\Brand;

class BrandSitemapObserver
{
    public function created(Brand $brand): void
    {
        RegenerateSitemapJob::dispatchAfterContentChange(null);
    }

    public function updated(Brand $brand): void
    {
        RegenerateSitemapJob::dispatchAfterContentChange(null);
    }

    public function deleted(Brand $brand): void
    {
        RegenerateSitemapJob::dispatchAfterContentChange(null);
    }
}
