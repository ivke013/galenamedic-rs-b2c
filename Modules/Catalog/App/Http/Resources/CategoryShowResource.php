<?php

namespace Modules\Catalog\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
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
        if (! $pivot && $category->stores->isNotEmpty()) {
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
            'image_media_id' => $this->getCategoryImageMediaId($category),
            'description_above' => $pivot?->description_above ?? '',
            'description_below' => $pivot?->description_below ?? '',
            'h1_override' => $pivot?->h1_override ?? '',
            'featured_snippet_paragraph' => $pivot?->featured_snippet_paragraph ?? '',
            'display_mode' => $pivot?->display_mode ?? 'products_and_page',
            'sort_by' => $pivot?->sort_by ?? 'position',
            'meta_title' => $pivot?->meta_title ?? '',
            'meta_description' => $pivot?->meta_description ?? '',
            'meta_robots' => $pivot?->meta_robots ?? '',
            'og_image_override' => $pivot?->og_image_override ?? '',
            'og_image_media_id' => $pivot?->og_image_media_id,
            'og_image_url' => $this->getResolvedOgImageUrl($category, $pivot),
            'canonical_override' => $pivot?->canonical_override ?? '',
            'seo_data' => $pivot?->seo_data ?? [],
            'faq_items' => $pivot?->faq_items ?? [],
            'hero_media_id' => $pivot?->hero_media_id,
            'hero_image_url' => $this->getResolvedHeroImageUrl($pivot),
            'hero_image_url_external' => $pivot?->hero_image_url ?? '',
            'hero_link_url' => $pivot?->hero_link_url ?? '',
            'layout' => $pivot?->layout ?? 'default',
            'subcategory_display' => $pivot?->subcategory_display ?? 'grid',
            'subcategory_columns' => (int) ($pivot?->subcategory_columns ?? 3),
            'show_subcategories_above_products' => (bool) ($pivot?->show_subcategories_above_products ?? true),
            'subcategories_above_heading' => $pivot?->subcategories_above_heading ?? '',
            'product_columns' => $pivot?->product_columns !== null ? (int) $pivot->product_columns : null,
            'per_page' => $pivot?->per_page !== null ? (int) $pivot->per_page : null,
            'filterable_attribute_ids' => $pivot?->filterable_attribute_ids ?? [],
            'include_brand_in_filters' => (bool) ($pivot?->include_brand_in_filters ?? false),
            'filter_show_counts' => (bool) ($pivot?->filter_show_counts ?? true),
            'show_filter_sidebar' => (bool) ($pivot?->show_filter_sidebar ?? true),
            'is_anchor' => (bool) ($pivot?->is_anchor ?? true),
            'landing_cta_url' => $pivot?->landing_cta_url ?? '',
            'landing_cta_label' => $pivot?->landing_cta_label ?? '',
            'visible_from' => $pivot?->visible_from?->format('Y-m-d\TH:i'),
            'visible_until' => $pivot?->visible_until?->format('Y-m-d\TH:i'),
            'gallery_media_ids' => $pivot?->gallery_media_ids ?? [],
            'featured_product_ids' => $pivot?->featured_product_ids ?? [],
            'featured_products_columns' => $pivot?->featured_products_columns !== null ? (int) $pivot->featured_products_columns : null,
            'featured_products_heading' => $pivot?->featured_products_heading ?? '',
            'featured_products' => $this->getFeaturedProductsDetail($category, $pivot),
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
        if (! $pivot && $category->stores->isNotEmpty()) {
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

    protected function getCategoryImageMediaId(Category $category): ?int
    {
        $media = $category->getFirstMedia('image');
        if (! $media) {
            return null;
        }
        $sourceId = $media->getCustomProperty('source_media_id');

        return $sourceId ? (int) $sourceId : (int) $media->id;
    }

    protected function getResolvedOgImageUrl($category, $pivot): ?string
    {
        $override = $pivot?->og_image_override ?? null;
        if (! empty($override)) {
            return str_starts_with($override, 'http') ? $override : url($override);
        }
        $mediaId = $pivot?->og_image_media_id ?? null;
        if ($mediaId) {
            $media = \Spatie\MediaLibrary\MediaCollections\Models\Media::find($mediaId);
            $url = $media?->getUrl();
            if ($url) {
                return str_starts_with($url, 'http') ? $url : url($url);
            }
        }
        $url = $category->getFirstMediaUrl('image');

        return $url ? (str_starts_with($url, 'http') ? $url : url($url)) : null;
    }

    protected function getResolvedHeroImageUrl($pivot): ?string
    {
        $mediaId = $pivot?->hero_media_id ?? null;
        if ($mediaId) {
            $media = \Spatie\MediaLibrary\MediaCollections\Models\Media::find($mediaId);
            $url = $media?->getUrl();
            if ($url) {
                return str_starts_with($url, 'http') ? $url : url($url);
            }
        }
        $external = $pivot?->hero_image_url ?? null;
        if (! empty($external)) {
            return str_starts_with($external, 'http') ? $external : url($external);
        }

        return null;
    }

    protected function getFeaturedProductsDetail($category, $pivot): array
    {
        $ids = $pivot?->featured_product_ids ?? [];
        if (! is_array($ids) || empty($ids)) {
            return [];
        }
        $products = Product::query()->whereIn('id', $ids)->get(['id', 'name', 'sku']);
        $order = array_flip(array_values(array_filter(array_map('intval', $ids))));

        return $products->sortBy(fn ($p) => $order[$p->id] ?? 999)->values()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku ?? '',
        ])->all();
    }
}
