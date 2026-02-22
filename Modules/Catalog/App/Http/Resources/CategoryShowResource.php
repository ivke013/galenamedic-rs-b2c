<?php

namespace Modules\Catalog\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Store\App\Models\Store;

/**
 * API Resource for category show/detail response.
 *
 * @mixin Category
 */
class CategoryShowResource extends JsonResource
{
    public function __construct(
        $resource,
        protected ?int $storeId = null,
        protected ?array $breadcrumb = null,
        protected ?array $rootCategory = null,
        protected ?array $storesInTree = null,
        protected ?string $previewUrl = null,
    ) {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $category = $this->resource;
        $pivot = $category->storePivot($this->storeId);
        if (!$pivot && $category->stores->isNotEmpty()) {
            $pivot = $category->storePivot($category->stores->first()->id);
        }

        return [
            'id' => $category->id,
            'parent_id' => $category->parent_id,
            'breadcrumb' => $this->breadcrumb ?? [],
            'root_category' => $this->rootCategory,
            'stores_in_tree' => $this->storesInTree ?? [],
            'name' => $category->name,
            'store_ids' => $category->stores->pluck('id')->all(),
            'slug' => $pivot?->slug,
            'preview_url' => $this->previewUrl,
            'enabled' => $pivot?->is_active ?? true,
            'include_in_menu' => (bool) ($pivot?->include_in_menu ?? false),
            'is_default' => $category->is_default,
            'image_url' => $category->getFirstMediaUrl('image'),
            'description_above' => $pivot?->description_above ?? '',
            'description_below' => $pivot?->description_below ?? '',
            'display_mode' => $pivot?->display_mode ?? 'products_and_page',
            'sort_by' => $pivot?->sort_by ?? 'position',
            'meta_title' => $pivot?->meta_title ?? '',
            'meta_description' => $pivot?->meta_description ?? '',
            'meta_robots' => $pivot?->meta_robots ?? '',
            'og_image_override' => $pivot?->og_image_override ?? '',
            'canonical_override' => $pivot?->canonical_override ?? '',
            'seo_data' => $pivot?->seo_data ?? [],
            'faq_items' => $pivot?->faq_items ?? [],
            'include_in_sitemap' => (bool) ($pivot?->include_in_sitemap ?? true),
            'custom_attributes' => $category->customAttributes->mapWithKeys(fn ($a) => [$a->attribute_code => $a->value])->all(),
            'products' => [],
            'products_count' => (int) ($category->products_count ?? $category->products?->count() ?? 0),
            'children_count' => $category->children()->count(),
        ];
    }

    public static function withStoreContext(Category $category, ?int $storeId): self
    {
        $breadcrumb = app(\Modules\Catalog\App\Services\CategoryService::class)->getBreadcrumb($category);
        $pivot = $category->storePivot($storeId);
        if (!$pivot && $category->stores->isNotEmpty()) {
            $pivot = $category->storePivot($category->stores->first()->id);
        }
        $slug = $pivot?->slug;
        $previewUrl = $slug ? route('storefront.url', ['path' => $slug]) : null;

        $rootCategory = null;
        $storesInTree = [];
        try {
            $root = app(\Modules\Catalog\App\Services\CategoryService::class)->getTreeRootForCategory($category);
            if ($root) {
                $rootCategory = ['id' => $root->id, 'name' => $root->name];
                $storesInTree = Store::query()
                    ->where('root_category_id', $root->id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name'])
                    ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])
                    ->values()
                    ->all();
            }
        } catch (\Throwable $e) {
        }

        return new self($category, $storeId, $breadcrumb, $rootCategory, $storesInTree, $previewUrl);
    }
}
