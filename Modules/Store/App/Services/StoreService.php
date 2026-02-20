<?php

namespace Modules\Store\App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Core\App\Entities\Currency;
use Modules\Store\App\Models\Store;

/**
 * Service for store CRUD and context management.
 */
class StoreService
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return Store::query()
            ->with('rootCategory')
            ->when(! empty($filters['search']), fn ($q) => $q->where(function ($q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where('name', 'like', $term)
                    ->orWhere('domain', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('email', 'like', $term);
            }))
            ->when(isset($filters['is_active']) && $filters['is_active'] !== null, fn ($q) => $q->where('is_active', (bool) $filters['is_active']))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Store
    {
        if (empty($data['code'])) {
            $data['code'] = strtoupper(Str::limit(Str::slug($data['name'], ''), 20));
        }

        $data = $this->syncCurrencySymbol($data);

        if (!empty($data['is_default'])) {
            Store::where('id', '!=', 0)->update(['is_default' => false]);
        }

        $store = Store::create($data);
        $this->invalidateStoreCache($store->domain);

        $this->assignDefaultRootCategoryToStore($store);

        return $store;
    }

    public function update(Store $store, array $data): Store
    {
        $oldDomain = $store->domain;
        $wasDefault = $store->is_default;

        $data = $this->syncCurrencySymbol($data);

        if (!empty($data['is_default']) && !$wasDefault) {
            Store::where('id', '!=', $store->id)->update(['is_default' => false]);
        }

        $store->update($data);
        $this->invalidateStoreCache($store->domain, $oldDomain);

        if (($wasDefault xor !empty($data['is_default']))) {
            Cache::delete('store:resolver:default');
        }

        return $store->fresh();
    }

    public function delete(Store $store): bool
    {
        $domain = $store->domain;
        $deleted = $store->delete();
        if ($deleted) {
            $this->invalidateStoreCache($domain);
        }

        return $deleted;
    }

    private function syncCurrencySymbol(array $data): array
    {
        if (!empty($data['currency'])) {
            $currency = Currency::where('code', $data['currency'])->first();
            if ($currency && $currency->symbol) {
                $data['currency_symbol'] = $currency->symbol;
            }
        }

        return $data;
    }

    private function assignDefaultRootCategoryToStore(Store $store): void
    {
        try {
            $rootCategory = $store->rootCategory;
            if (!$rootCategory) {
                $defaultCategory = \Modules\Catalog\App\Models\Category::getDefault();
                if ($defaultCategory) {
                    $store->update(['root_category_id' => $defaultCategory->id]);
                    $rootCategory = $defaultCategory;
                }
            }
            if ($rootCategory) {
                $categoryService = app(\Modules\Catalog\App\Services\CategoryService::class);
                $categoryService->attachToStore($rootCategory, $store->id);
            }
        } catch (\Throwable $e) {
            // Catalog module may not be installed
        }
    }

    private function invalidateStoreCache(?string $domain = null, ?string $oldDomain = null): void
    {
        $keys = ['store:resolver:default'];
        if ($domain) {
            $keys[] = 'store:domain:' . strtolower($domain);
        }
        if ($oldDomain) {
            $keys[] = 'store:domain:' . strtolower($oldDomain);
        }
        foreach (array_unique($keys) as $key) {
            Cache::forget($key);
        }
    }

    public function getAllActive(): \Illuminate\Support\Collection
    {
        return Store::active()->orderBy('name')->get();
    }

    public function getDefault(): ?Store
    {
        $id = config('store.default_store_id');
        return Store::find($id) ?? Store::first();
    }
}
