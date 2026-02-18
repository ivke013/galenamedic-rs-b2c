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
        $locale = config('app.fallback_locale', 'en');
        $name = is_array($data['name'] ?? null) ? ($data['name'][$locale] ?? reset($data['name'])) : ($data['name'] ?? '');
        $slug = $data['slug'] ?? null;
        if (is_array($slug)) {
            $slug = $slug[$locale] ?? reset($slug);
        }
        $slug = $slug ? Str::slug($slug) : Str::slug($name);
        $slug = $this->ensureUniqueSlug($slug);

        $brand = Brand::create([
            'name' => is_array($data['name'] ?? null) ? $data['name'] : [$locale => $name],
            'slug' => [$locale => $slug],
            'description' => $data['description'] ?? null,
            'logo' => $data['logo'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'status' => $data['status'] ?? 'active',
            'website_url' => $data['website_url'] ?? null,
        ]);

        $this->syncBrandToUrlRewrite($brand);

        return $brand->fresh();
    }

    public function update(Brand $brand, array $data): Brand
    {
        $locale = config('app.fallback_locale', 'en');
        $updates = [];
        $oldSlug = $brand->getSlug($locale);

        if (array_key_exists('name', $data)) {
            $updates['name'] = is_array($data['name']) ? $data['name'] : [$locale => $data['name']];
        }
        if (array_key_exists('slug', $data)) {
            $slug = is_array($data['slug']) ? ($data['slug'][$locale] ?? reset($data['slug'])) : $data['slug'];
            $slug = $slug ? Str::slug($slug) : $oldSlug;
            $updates['slug'] = $slug ? [$locale => $this->ensureUniqueSlug($slug, $brand->id)] : null;
        }
        foreach (['description', 'logo', 'meta_title', 'meta_description', 'status', 'website_url'] as $key) {
            if (array_key_exists($key, $data)) {
                $updates[$key] = $data[$key];
            }
        }

        $brand->update($updates);
        $newSlug = $brand->getSlug($locale);
        $createRedirect = (bool) ($data['create_redirect'] ?? true);
        $redirectInfo = $this->syncBrandToUrlRewrite($brand, $oldSlug !== $newSlug ? $oldSlug : null, $createRedirect);

        $fresh = $brand->fresh();
        $fresh->syncRedirectInfo = $redirectInfo;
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
