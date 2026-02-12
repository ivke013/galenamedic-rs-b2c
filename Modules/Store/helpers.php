<?php

use Modules\Store\App\Models\Store;

if (!function_exists('currentStore')) {
    /**
     * Get the current store resolved by StoreResolver middleware.
     *
     * @return Store|null
     */
    function currentStore(): ?Store
    {
        return app()->bound('currentStore')
            ? app('currentStore')
            : null;
    }
}
