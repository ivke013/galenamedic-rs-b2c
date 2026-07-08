<?php

namespace Modules\Catalog\App\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Catalog\App\Models\Category;
use Modules\Store\App\Models\Store;

/**
 * Storefront category drawer config for Admin / Super Admin.
 */
final class StorefrontCategoryEditor
{
    /**
     * @param  array<string, mixed>  $config
     */
    private function __construct(
        private readonly Category $category,
        private readonly array $config,
    ) {}

    public static function forCategory(Category $category, ?Authenticatable $user): ?self
    {
        if (! self::userCanEdit($user)) {
            return null;
        }

        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store instanceof Store) {
            return null;
        }

        return new self($category, self::buildConfig($category, $store));
    }

    public static function userCanEdit(?Authenticatable $user): bool
    {
        return StorefrontEditorAccess::userCanEdit($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->config;
    }

    public function category(): Category
    {
        return $this->category;
    }

    /**
     * @return array<string, mixed>
     */
    private static function buildConfig(Category $category, Store $store): array
    {
        $storeId = (int) $store->id;
        $pivot = $category->storePivot($storeId);

        return [
            'categoryId' => $category->id,
            'storeId' => $storeId,
            'originalSlug' => (string) ($category->getSlugForStore($storeId) ?? ''),
            'general' => [
                'name' => $category->name,
                'slug' => (string) ($category->getSlugForStore($storeId) ?? ''),
                'enabled' => $pivot ? (bool) $pivot->is_active : true,
                'include_in_menu' => $pivot ? (bool) $pivot->include_in_menu : false,
            ],
            'content' => [
                'h1_override' => (string) ($category->getH1Override($storeId) ?? ''),
                'featured_snippet_paragraph' => (string) ($category->getFeaturedSnippetParagraph($storeId) ?? ''),
                'description_above' => (string) ($category->getDescriptionAbove($storeId) ?? ''),
                'description_below' => (string) ($category->getDescriptionBelow($storeId) ?? ''),
            ],
            'seo' => [
                'meta_title' => (string) ($category->getMetaTitle($storeId) ?? ''),
                'meta_description' => (string) ($category->getMetaDescription($storeId) ?? ''),
                'meta_robots' => (string) ($category->getMetaRobots($storeId) ?? ''),
            ],
            'urls' => [
                'quickUpdate' => route('catalog.categories.storefront-quick-update', $category),
                'checkSlug' => route('catalog.categories.check-slug'),
                'suggestSlug' => route('catalog.categories.suggest-slug'),
                'updateContentBlock' => route('catalog.categories.update-content-block', $category),
                'mediaUpload' => route('media.upload'),
                'adminEdit' => route('catalog.categories.index'),
            ],
            'features' => [
                'fastBlockEdit' => true,
                'fastScalarEdit' => true,
            ],
        ];
    }
}
