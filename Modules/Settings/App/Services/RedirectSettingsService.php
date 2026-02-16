<?php

namespace Modules\Settings\App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Store\App\Models\Store;

class RedirectSettingsService
{
    public function __construct(
        protected UrlRewriteService $urlRewriteService
    ) {}

    /**
     * Get paginated list of redirects, optionally filtered by store.
     */
    public function getRedirects(?int $storeId = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = UrlRewrite::query()
            ->whereIn('redirect_type', [UrlRewrite::REDIRECT_301, UrlRewrite::REDIRECT_302])
            ->with('store')
            ->orderBy('request_path');

        if ($storeId !== null) {
            $query->where('store_id', $storeId);
        }

        return $query->paginate($perPage);
    }

    /**
     * Create a new redirect.
     */
    public function createRedirect(string $fromPath, string $toPath, int $storeId, int $redirectType = UrlRewrite::REDIRECT_301): void
    {
        $this->urlRewriteService->createRedirect($fromPath, $toPath, $storeId, $redirectType);
    }

    /**
     * Delete a redirect by id.
     */
    public function deleteRedirect(int $id): bool
    {
        return $this->urlRewriteService->deleteRedirectById($id);
    }

    /**
     * Check if from path is available for redirect (not already used by non-redirect entity).
     */
    public function isPathAvailableForRedirect(string $path, int $storeId): bool
    {
        return $this->urlRewriteService->isPathAvailable($path, $storeId, 'redirect', 0);
    }

    /**
     * Get all stores for dropdown.
     */
    public function getStores(): \Illuminate\Database\Eloquent\Collection
    {
        return Store::query()->where('is_active', true)->orderBy('name')->get();
    }
}
