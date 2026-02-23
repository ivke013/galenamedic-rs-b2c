<?php

namespace Modules\Catalog\App\Services;

use Illuminate\Support\Str;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Store\App\Models\Store;

/**
 * BrandService - Business logic for brands (Magento-style manufacturer)
 * Handles URL rewrites, unique slugs, and store sync.
 */
class BrandService
{
    public const BRAND_PATH_PREFIX = 'brend/';

    public function __construct(
        protected UrlRewriteService $urlRewriteService
    ) {}

    public function create(array $data): Brand
    {
        $name = is_array($data['name'] ?? null) ? reset($data['name']) : ($data['name'] ?? '');
        $slug = $data['slug'] ?? null;
        if (is_array($slug)) $slug = reset($slug);
        $slug = $slug ? Str::slug($slug) : Str::slug($name);
        $slug = $this->ensureUniqueSlug($slug);

        $brand = Brand::create([
            'name' => $name,
            'slug' => $slug,
            'description' => is_array($data['description'] ?? null) ? reset($data['description']) : ($data['description'] ?? null),
            'logo' => $data['logo'] ?? null,
            'meta_title' => is_array($data['meta_title'] ?? null) ? reset($data['meta_title']) : ($data['meta_title'] ?? null),
            'meta_description' => is_array($data['meta_description'] ?? null) ? reset($data['meta_description']) : ($data['meta_description'] ?? null),
            'status' => $data['status'] ?? 'active',
            'website_url' => $data['website_url'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
        ]);

        $this->syncBrandToUrlRewrite($brand);
        return $brand->fresh();
    }

    public function update(Brand $brand, array $data): Brand
    {
        $oldSlug = $brand->getSlug();
        $updates = [];

        if (array_key_exists('name', $data)) {
            $updates['name'] = is_array($data['name']) ? reset($data['name']) : $data['name'];
        }
        if (array_key_exists('slug', $data)) {
            $slug = is_array($data['slug']) ? reset($data['slug']) : $data['slug'];
            $slug = $slug ? Str::slug($slug) : $oldSlug;
            $updates['slug'] = $slug ? $this->ensureUniqueSlug($slug, $brand->id) : null;
        }
        foreach (['description', 'logo', 'meta_title', 'meta_description', 'status', 'website_url', 'supplier_id'] as $key) {
            if (array_key_exists($key, $data)) {
                $val = $data[$key];
                $updates[$key] = is_array($val) ? reset($val) : $val;
            }
        }

        $brand->update($updates);
        $newSlug = $brand->getSlug();
        $createRedirect = (bool) ($data['create_redirect'] ?? true);
        $redirectInfo = $this->syncBrandToUrlRewrite($brand->fresh(), $oldSlug !== $newSlug ? $oldSlug : null, $createRedirect);

        $fresh = $brand->fresh();
        $fresh->syncRedirectInfo = $redirectInfo ?? null;
        return $fresh;
    }

    public function delete(Brand $brand): void
    {
        $this->urlRewriteService->deleteForEntity(UrlRewrite::ENTITY_BRAND, $brand->id);
        $brand->delete();
    }

    /**
     * @return array{redirect_created: bool, redirect_from?: string, redirect_to?: string}|null
     */
    public function syncBrandToUrlRewrite(Brand $brand, ?string $oldSlug = null, bool $createRedirect = true): ?array
    {
        $slug = $brand->getSlug();
        if (!$slug) {
            return null;
        }

        $path = self::BRAND_PATH_PREFIX . $slug;
        $stores = Store::where('is_active', true)->pluck('id');

        foreach ($stores as $storeId) {
            if ($oldSlug && $createRedirect) {
                $oldPath = self::BRAND_PATH_PREFIX . $oldSlug;
                $this->urlRewriteService->createRedirect($oldPath, $path, $storeId, UrlRewrite::REDIRECT_301);
            }
            $this->urlRewriteService->upsert(
                UrlRewrite::ENTITY_BRAND,
                $brand->id,
                $path,
                $storeId
            );
        }

        if ($oldSlug && $createRedirect) {
            return ['redirect_created' => true, 'redirect_from' => self::BRAND_PATH_PREFIX . $oldSlug, 'redirect_to' => $path];
        }
        return null;
    }

    public function isSlugAvailable(string $slug, ?int $excludeBrandId = null): bool
    {
        $slug = \Illuminate\Support\Str::slug($slug);
        if (!$slug) {
            return true;
        }
        $store = Store::where('is_active', true)->first();
        if (!$store) {
            return true;
        }
        $path = self::BRAND_PATH_PREFIX . $slug;
        return $this->urlRewriteService->isPathAvailable(
            $path,
            $store->id,
            UrlRewrite::ENTITY_BRAND,
            $excludeBrandId
        );
    }

    public function ensureUniqueSlugForSuggestion(string $base): string
    {
        return $this->ensureUniqueSlug($base);
    }

    protected function ensureUniqueSlug(string $base, ?int $excludeBrandId = null): string
    {
        $store = Store::where('is_active', true)->first();
        if (!$store) {
            return $base;
        }

        $path = self::BRAND_PATH_PREFIX . $base;
        $available = $this->urlRewriteService->isPathAvailable(
            $path,
            $store->id,
            UrlRewrite::ENTITY_BRAND,
            $excludeBrandId
        );

        if ($available) {
            return $base;
        }

        $i = 2;
        while (true) {
            $candidate = $base . '-' . $i;
            $candidatePath = self::BRAND_PATH_PREFIX . $candidate;
            if ($this->urlRewriteService->isPathAvailable($candidatePath, $store->id, UrlRewrite::ENTITY_BRAND, $excludeBrandId)) {
                return $candidate;
            }
            $i++;
        }
    }

}
