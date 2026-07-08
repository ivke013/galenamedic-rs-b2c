<?php

namespace Modules\Catalog\App\Actions;

use App\Activity\LogNames;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryDescriptionHtmlSanitizer;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Media\App\Services\MediaService;

class UpdateCategoryAction
{
    public function __construct(
        protected CategoryService $categoryService,
        protected MediaService $mediaService
    ) {}

    public function execute(Category $category, Request $request): array
    {
        $validated = $request->validated();
        $storeId = $request->input('store_id') ? (int) $request->input('store_id') : null;

        $oldSnapshot = $this->captureOldSnapshot($category, $storeId);

        $category->update(['name' => $validated['name']]);

        $rawSlug = $validated['slug'] ?? null;
        $slugToValidate = $rawSlug ? $this->categoryService->normalizeSlug($rawSlug) : $this->categoryService->normalizeSlug($category->name ?? '');

        if ($slugToValidate) {
            $checkStores = $storeId ? [$storeId] : $category->stores->pluck('id')->all();
            foreach ($checkStores as $sid) {
                if (! $this->categoryService->isSlugAvailableForStore($slugToValidate, $sid, $category->id)) {
                    throw ValidationException::withMessages(['slug' => [__('catalog::catalog.slug_taken')]]);
                }
            }
        }

        $redirectInfo = null;

        if ($storeId) {
            $slug = $slugToValidate ?: 'category';
            $pivotData = [
                'is_active' => $request->boolean('enabled', true),
                'include_in_menu' => $request->boolean('include_in_menu', false),
                'slug' => $slug,
                'description_above' => CategoryDescriptionHtmlSanitizer::sanitize($request->input('description_above')),
                'description_below' => CategoryDescriptionHtmlSanitizer::sanitize($request->input('description_below')),
                'h1_override' => $request->filled('h1_override') ? $request->input('h1_override') : null,
                'featured_snippet_paragraph' => $request->filled('featured_snippet_paragraph') ? $request->input('featured_snippet_paragraph') : null,
                'meta_title' => $request->input('meta_title'),
                'meta_description' => $request->input('meta_description'),
                'meta_robots' => $request->input('meta_robots'),
                'og_image_override' => $request->filled('og_image_override') ? $request->input('og_image_override') : null,
                'og_image_media_id' => $request->filled('og_image_media_id') ? (int) $request->input('og_image_media_id') : null,
                'canonical_override' => $request->filled('canonical_override') ? $request->input('canonical_override') : null,
                'seo_data' => $request->has('seo_data') && is_array($request->seo_data) ? $request->seo_data : null,
                'faq_items' => $this->normalizeFaqItems($request->input('faq_items')),
                'include_in_sitemap' => $request->boolean('include_in_sitemap', true),
                'hero_media_id' => $request->filled('hero_media_id') ? (int) $request->input('hero_media_id') : null,
                'hero_image_url' => $request->filled('hero_image_url') ? $request->input('hero_image_url') : null,
                'hero_link_url' => $request->filled('hero_link_url') ? $request->input('hero_link_url') : null,
                'layout' => $request->input('layout') ?: 'default',
                'subcategory_display' => $request->input('subcategory_display') ?: 'grid',
                'subcategory_columns' => $this->clampInt($request->input('subcategory_columns'), 3, 2, 6),
                'show_subcategories_above_products' => $request->boolean('show_subcategories_above_products', true),
                'subcategories_above_heading' => $request->filled('subcategories_above_heading') ? mb_substr(trim((string) $request->input('subcategories_above_heading')), 0, 255) : null,
                'product_columns' => $request->filled('product_columns') ? $this->clampInt($request->input('product_columns'), 3, 2, 6) : null,
                'per_page' => $request->filled('per_page') ? (int) $request->input('per_page') : null,
                'filterable_attribute_ids' => $this->normalizeIntArray($request->input('filterable_attribute_ids')),
                'include_brand_in_filters' => $request->boolean('include_brand_in_filters', false),
                'filter_show_counts' => $request->boolean('filter_show_counts', true),
                'show_filter_sidebar' => $request->boolean('show_filter_sidebar', true),
                'is_anchor' => $request->boolean('is_anchor', true),
                'landing_cta_url' => $request->filled('landing_cta_url') ? $request->input('landing_cta_url') : null,
                'landing_cta_label' => $request->filled('landing_cta_label') ? $request->input('landing_cta_label') : null,
                'visible_from' => $request->filled('visible_from') ? $request->input('visible_from') : null,
                'visible_until' => $request->filled('visible_until') ? $request->input('visible_until') : null,
                'gallery_media_ids' => $this->normalizeIntArray($request->input('gallery_media_ids')),
                'featured_product_ids' => $this->normalizeIntArray($request->input('featured_product_ids')),
                'featured_products_columns' => $request->filled('featured_products_columns') ? $this->clampInt($request->input('featured_products_columns'), 3, 2, 6) : null,
                'featured_products_heading' => $request->filled('featured_products_heading') ? mb_substr(trim((string) $request->input('featured_products_heading')), 0, 255) : null,
                'display_mode' => $validated['display_mode'] ?? 'products_and_page',
                'sort_by' => $validated['sort_by'] ?? 'position',
            ];
            if ($category->stores()->where('stores.id', $storeId)->exists()) {
                $oldSlug = $category->getSlugForStore($storeId);
                $category->stores()->updateExistingPivot($storeId, $pivotData);
                $createRedirect = (bool) $request->input('create_redirect', true);
                $redirectInfo = $this->categoryService->syncCategoryToUrlRewrite($category, $storeId, $slug, $oldSlug, $createRedirect);
            } else {
                $this->categoryService->attachToStore($category, $storeId, $pivotData);
            }
        } else {
            $slugForAll = $slugToValidate ?: 'category';
            foreach ($category->stores->pluck('id') as $sid) {
                $updates = [
                    'is_active' => $request->boolean('enabled', true),
                    'include_in_menu' => $request->boolean('include_in_menu', false),
                    'display_mode' => $validated['display_mode'] ?? 'products_and_page',
                    'sort_by' => $validated['sort_by'] ?? 'position',
                ];
                if ($request->has('slug') && $slugForAll) {
                    $updates['slug'] = $slugForAll;
                }
                if ($request->has('description_above')) {
                    $updates['description_above'] = CategoryDescriptionHtmlSanitizer::sanitize($request->description_above);
                }
                if ($request->has('description_below')) {
                    $updates['description_below'] = CategoryDescriptionHtmlSanitizer::sanitize($request->description_below);
                }
                if ($request->has('h1_override')) {
                    $updates['h1_override'] = $request->filled('h1_override') ? $request->input('h1_override') : null;
                }
                if ($request->has('featured_snippet_paragraph')) {
                    $updates['featured_snippet_paragraph'] = $request->filled('featured_snippet_paragraph') ? $request->input('featured_snippet_paragraph') : null;
                }
                if ($request->has('meta_title')) {
                    $updates['meta_title'] = $request->meta_title;
                }
                if ($request->has('meta_description')) {
                    $updates['meta_description'] = $request->meta_description;
                }
                if ($request->has('meta_robots')) {
                    $updates['meta_robots'] = $request->meta_robots;
                }
                if ($request->has('og_image_override')) {
                    $updates['og_image_override'] = $request->filled('og_image_override') ? $request->og_image_override : null;
                }
                if ($request->has('og_image_media_id')) {
                    $updates['og_image_media_id'] = $request->filled('og_image_media_id') ? (int) $request->input('og_image_media_id') : null;
                }
                if ($request->has('canonical_override')) {
                    $updates['canonical_override'] = $request->filled('canonical_override') ? $request->canonical_override : null;
                }
                if ($request->has('seo_data')) {
                    $updates['seo_data'] = is_array($request->seo_data) ? $request->seo_data : null;
                }
                if ($request->has('faq_items')) {
                    $updates['faq_items'] = $this->normalizeFaqItems($request->input('faq_items'));
                }
                if ($request->has('include_in_sitemap')) {
                    $updates['include_in_sitemap'] = $request->boolean('include_in_sitemap', true);
                }
                if ($request->has('hero_media_id')) {
                    $updates['hero_media_id'] = $request->filled('hero_media_id') ? (int) $request->input('hero_media_id') : null;
                }
                if ($request->has('hero_image_url')) {
                    $updates['hero_image_url'] = $request->filled('hero_image_url') ? $request->input('hero_image_url') : null;
                }
                if ($request->has('hero_link_url')) {
                    $updates['hero_link_url'] = $request->filled('hero_link_url') ? $request->input('hero_link_url') : null;
                }
                if ($request->has('layout')) {
                    $updates['layout'] = $request->input('layout') ?: 'default';
                }
                if ($request->has('subcategory_display')) {
                    $updates['subcategory_display'] = $request->input('subcategory_display') ?: 'grid';
                }
                if ($request->has('subcategory_columns')) {
                    $updates['subcategory_columns'] = $this->clampInt($request->input('subcategory_columns'), 3, 2, 6);
                }
                if ($request->has('show_subcategories_above_products')) {
                    $updates['show_subcategories_above_products'] = $request->boolean('show_subcategories_above_products', true);
                }
                if ($request->has('subcategories_above_heading')) {
                    $updates['subcategories_above_heading'] = $request->filled('subcategories_above_heading') ? mb_substr(trim((string) $request->input('subcategories_above_heading')), 0, 255) : null;
                }
                if ($request->has('product_columns')) {
                    $updates['product_columns'] = $request->filled('product_columns') ? $this->clampInt($request->input('product_columns'), 3, 2, 6) : null;
                }
                if ($request->has('per_page')) {
                    $updates['per_page'] = $request->filled('per_page') ? (int) $request->input('per_page') : null;
                }
                if ($request->has('filterable_attribute_ids')) {
                    $updates['filterable_attribute_ids'] = $this->normalizeIntArray($request->input('filterable_attribute_ids'));
                }
                if ($request->has('include_brand_in_filters')) {
                    $updates['include_brand_in_filters'] = $request->boolean('include_brand_in_filters', false);
                }
                if ($request->has('filter_show_counts')) {
                    $updates['filter_show_counts'] = $request->boolean('filter_show_counts', true);
                }
                if ($request->has('show_filter_sidebar')) {
                    $updates['show_filter_sidebar'] = $request->boolean('show_filter_sidebar', true);
                }
                if ($request->has('landing_cta_url')) {
                    $updates['landing_cta_url'] = $request->filled('landing_cta_url') ? $request->input('landing_cta_url') : null;
                }
                if ($request->has('landing_cta_label')) {
                    $updates['landing_cta_label'] = $request->filled('landing_cta_label') ? $request->input('landing_cta_label') : null;
                }
                if ($request->has('is_anchor')) {
                    $updates['is_anchor'] = $request->boolean('is_anchor', true);
                }
                if ($request->has('visible_from')) {
                    $updates['visible_from'] = $request->filled('visible_from') ? $request->input('visible_from') : null;
                }
                if ($request->has('visible_until')) {
                    $updates['visible_until'] = $request->filled('visible_until') ? $request->input('visible_until') : null;
                }
                if ($request->has('gallery_media_ids')) {
                    $updates['gallery_media_ids'] = $this->normalizeIntArray($request->input('gallery_media_ids'));
                }
                if ($request->has('featured_product_ids')) {
                    $updates['featured_product_ids'] = $this->normalizeIntArray($request->input('featured_product_ids'));
                }
                if ($request->has('featured_products_columns')) {
                    $updates['featured_products_columns'] = $request->filled('featured_products_columns') ? $this->clampInt($request->input('featured_products_columns'), 3, 2, 6) : null;
                }
                if ($request->has('featured_products_heading')) {
                    $updates['featured_products_heading'] = $request->filled('featured_products_heading') ? mb_substr(trim((string) $request->input('featured_products_heading')), 0, 255) : null;
                }
                $oldSlug = $category->getSlugForStore($sid);
                $category->stores()->updateExistingPivot($sid, $updates);
                if (isset($updates['slug'])) {
                    $createRedirect = (bool) $request->input('create_redirect', true);
                    $r = $this->categoryService->syncCategoryToUrlRewrite($category, $sid, $updates['slug'], $oldSlug, $createRedirect);
                    if ($r) {
                        $redirectInfo = $r;
                    }
                }
            }
        }

        if ($request->boolean('remove_image')) {
            $category->clearMediaCollection('image');
        } elseif ($request->hasFile('image')) {
            $category->clearMediaCollection('image');
            $category->addMediaFromRequest('image')->toMediaCollection('image');
        } elseif ($request->filled('image_media_id')) {
            $mediaId = (int) $request->input('image_media_id');
            if ($mediaId > 0 && $this->mediaService->getMedia($mediaId)) {
                $category->clearMediaCollection('image');
                $this->mediaService->attachMediaToModel($category, $mediaId, 'image');
            }
        }

        if ($request->has('custom_attributes')) {
            $attrs = $request->input('custom_attributes', []);
            if (is_array($attrs)) {
                $category->customAttributes()->delete();
                foreach ($attrs as $code => $value) {
                    $code = trim((string) $code);
                    if ($code !== '') {
                        $category->customAttributes()->create([
                            'attribute_code' => $code,
                            'value' => $value !== null ? (string) $value : null,
                        ]);
                    }
                }
            }
        }

        $category->refresh();
        $category->load(['stores', 'customAttributes']);
        $newSnapshot = $this->captureOldSnapshot($category, $storeId);
        $properties = [
            'store_id' => $storeId,
            'old' => $oldSnapshot,
            'attributes' => $newSnapshot,
        ];

        activity()
            ->performedOn($category)
            ->causedBy(auth()->user())
            ->withProperties($properties)
            ->useLog(LogNames::CATALOG)
            ->log('updated');

        return [
            'saved' => true,
            'redirect_info' => $redirectInfo,
        ];
    }

    protected function captureOldSnapshot(Category $category, ?int $storeId): array
    {
        $firstMedia = $category->getFirstMedia('image');
        $imageMediaId = $firstMedia?->getCustomProperty('source_media_id') ?? null;
        $snapshot = ['name' => $category->name, 'image_media_id' => $imageMediaId];
        $stores = $storeId ? $category->stores()->where('stores.id', $storeId)->get() : $category->stores;
        $pivotByStore = [];
        foreach ($stores as $store) {
            $pivot = $category->storePivot($store->id);
            if ($pivot) {
                $pivotByStore[$store->id] = [
                    'is_active' => $pivot->is_active ?? true,
                    'include_in_menu' => (bool) ($pivot->include_in_menu ?? false),
                    'slug' => $pivot->slug ?? '',
                    'description_above' => $pivot->description_above ?? '',
                    'description_below' => $pivot->description_below ?? '',
                    'h1_override' => $pivot->h1_override ?? '',
                    'featured_snippet_paragraph' => $pivot->featured_snippet_paragraph ?? '',
                    'meta_title' => $pivot->meta_title ?? '',
                    'meta_description' => $pivot->meta_description ?? '',
                    'meta_robots' => $pivot->meta_robots ?? '',
                    'og_image_override' => $pivot->og_image_override ?? '',
                    'og_image_media_id' => $pivot->og_image_media_id ?? null,
                    'canonical_override' => $pivot->canonical_override ?? '',
                    'seo_data' => $pivot->seo_data ?? [],
                    'include_in_sitemap' => (bool) ($pivot->include_in_sitemap ?? true),
                    'faq_items' => $pivot->faq_items ?? [],
                    'hero_media_id' => $pivot->hero_media_id ?? null,
                    'hero_image_url' => $pivot->hero_image_url ?? null,
                    'hero_link_url' => $pivot->hero_link_url ?? null,
                    'layout' => $pivot->layout ?? 'default',
                    'subcategory_display' => $pivot->subcategory_display ?? 'grid',
                    'subcategory_columns' => $pivot->subcategory_columns ?? 3,
                    'show_subcategories_above_products' => (bool) ($pivot->show_subcategories_above_products ?? true),
                    'subcategories_above_heading' => $pivot->subcategories_above_heading ?? null,
                    'product_columns' => $pivot->product_columns ?? null,
                    'filterable_attribute_ids' => $pivot->filterable_attribute_ids ?? [],
                    'include_brand_in_filters' => (bool) ($pivot->include_brand_in_filters ?? false),
                    'filter_show_counts' => (bool) ($pivot->filter_show_counts ?? true),
                    'show_filter_sidebar' => (bool) ($pivot->show_filter_sidebar ?? true),
                    'is_anchor' => (bool) ($pivot->is_anchor ?? true),
                    'landing_cta_url' => $pivot->landing_cta_url ?? null,
                    'landing_cta_label' => $pivot->landing_cta_label ?? null,
                    'visible_from' => $pivot->visible_from ?? null,
                    'visible_until' => $pivot->visible_until ?? null,
                    'gallery_media_ids' => $pivot->gallery_media_ids ?? [],
                    'featured_product_ids' => $pivot->featured_product_ids ?? [],
                    'featured_products_columns' => $pivot->featured_products_columns ?? null,
                    'featured_products_heading' => $pivot->featured_products_heading ?? null,
                    'display_mode' => $pivot->display_mode ?? 'products_and_page',
                    'sort_by' => $pivot->sort_by ?? 'position',
                ];
            }
        }
        if (! empty($pivotByStore)) {
            $snapshot['pivot'] = $pivotByStore;
        }
        $customAttrs = $category->customAttributes->mapWithKeys(fn ($a) => [$a->attribute_code => $a->value])->all();
        if (! empty($customAttrs)) {
            $snapshot['custom_attributes'] = $customAttrs;
        }

        return $snapshot;
    }

    protected function normalizeFaqItems(mixed $input): ?array
    {
        if (! is_array($input)) {
            return null;
        }
        $items = [];
        foreach ($input as $item) {
            if (! is_array($item)) {
                continue;
            }
            $q = trim((string) ($item['question'] ?? ''));
            $a = trim((string) ($item['answer'] ?? ''));
            if ($q !== '' || $a !== '') {
                $items[] = ['question' => $q, 'answer' => $a];
            }
        }

        return empty($items) ? null : $items;
    }

    protected function normalizeIntArray(mixed $input): ?array
    {
        if (! is_array($input)) {
            return null;
        }
        $ids = array_values(array_filter(array_map('intval', $input)));

        return empty($ids) ? null : $ids;
    }

    protected function clampInt(mixed $value, int $default, int $min, int $max): int
    {
        $v = $value !== null && $value !== '' ? (int) $value : $default;

        return max($min, min($max, $v));
    }
}
