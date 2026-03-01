<?php

namespace Modules\Catalog\App\Observers;

use App\Jobs\RegenerateSitemapJob;
use Modules\Catalog\App\Models\Product;

class ProductSitemapObserver
{
    public function created(Product $product): void
    {
        $this->dispatchSitemapRegeneration($product);
    }

    public function updated(Product $product): void
    {
        $this->dispatchSitemapRegeneration($product);
    }

    public function deleted(Product $product): void
    {
        $this->dispatchSitemapRegeneration($product);
    }

    private function dispatchSitemapRegeneration(Product $product): void
    {
        $storeIds = $product->stores()->pluck('stores.id')->all();
        RegenerateSitemapJob::dispatchAfterContentChange(
            empty($storeIds) ? null : $storeIds
        );
    }
}
