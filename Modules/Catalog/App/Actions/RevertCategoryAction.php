<?php

namespace Modules\Catalog\App\Actions;

use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Media\App\Services\MediaService;
use Spatie\Activitylog\Models\Activity;

class RevertCategoryAction
{
    public function __construct(
        protected CategoryService $categoryService,
        protected MediaService $mediaService
    ) {}

    public function execute(Category $category, int $activityId): array
    {
        $activity = Activity::where('id', $activityId)
            ->where('subject_type', $category->getMorphClass())
            ->where('subject_id', $category->id)
            ->firstOrFail();

        $properties = $activity->properties;
        if (! $properties || ! $properties->has('old')) {
            return ['reverted' => false, 'message' => 'No revert data in this revision.'];
        }

        $old = $properties->get('old', []);
        if (isset($old['name'])) {
            $category->update(['name' => $old['name']]);
        }
        if (array_key_exists('image_media_id', $old)) {
            $category->clearMediaCollection('image');
            if (! empty($old['image_media_id'])) {
                $this->mediaService->attachMediaToModel($category, (int) $old['image_media_id'], 'image');
            }
        }
        if (isset($old['pivot']) && is_array($old['pivot'])) {
            foreach ($old['pivot'] as $storeId => $pivotData) {
                $storeId = (int) $storeId;
                if ($category->stores()->where('stores.id', $storeId)->exists()) {
                    $currentSlug = $category->getSlugForStore($storeId);
                    $newSlug = $pivotData['slug'] ?? '';
                    $category->stores()->updateExistingPivot($storeId, [
                        'is_active' => $pivotData['is_active'] ?? true,
                        'include_in_menu' => (bool) ($pivotData['include_in_menu'] ?? false),
                        'slug' => $newSlug,
                        'description_above' => $pivotData['description_above'] ?? '',
                        'description_below' => $pivotData['description_below'] ?? '',
                        'h1_override' => $pivotData['h1_override'] ?? null,
                        'featured_snippet_paragraph' => $pivotData['featured_snippet_paragraph'] ?? null,
                        'meta_title' => $pivotData['meta_title'] ?? '',
                        'meta_description' => $pivotData['meta_description'] ?? '',
                        'meta_robots' => $pivotData['meta_robots'] ?? null,
                        'og_image_override' => $pivotData['og_image_override'] ?? null,
                        'og_image_media_id' => $pivotData['og_image_media_id'] ?? null,
                        'canonical_override' => $pivotData['canonical_override'] ?? null,
                        'seo_data' => $pivotData['seo_data'] ?? null,
                        'include_in_sitemap' => (bool) ($pivotData['include_in_sitemap'] ?? true),
                        'faq_items' => $pivotData['faq_items'] ?? [],
                        'hero_media_id' => $pivotData['hero_media_id'] ?? null,
                        'hero_image_url' => $pivotData['hero_image_url'] ?? null,
                        'hero_link_url' => $pivotData['hero_link_url'] ?? null,
                        'layout' => $pivotData['layout'] ?? 'default',
                        'subcategory_display' => $pivotData['subcategory_display'] ?? 'grid',
                        'subcategory_columns' => (int) ($pivotData['subcategory_columns'] ?? 3),
                        'show_subcategories_above_products' => (bool) ($pivotData['show_subcategories_above_products'] ?? true),
                        'subcategories_above_heading' => $pivotData['subcategories_above_heading'] ?? null,
                        'product_columns' => isset($pivotData['product_columns']) ? ($pivotData['product_columns'] !== null ? (int) $pivotData['product_columns'] : null) : null,
                        'filterable_attribute_ids' => $pivotData['filterable_attribute_ids'] ?? [],
                        'include_brand_in_filters' => (bool) ($pivotData['include_brand_in_filters'] ?? false),
                        'filter_show_counts' => (bool) ($pivotData['filter_show_counts'] ?? true),
                        'show_filter_sidebar' => (bool) ($pivotData['show_filter_sidebar'] ?? true),
                        'is_anchor' => (bool) ($pivotData['is_anchor'] ?? true),
                        'landing_cta_url' => $pivotData['landing_cta_url'] ?? null,
                        'landing_cta_label' => $pivotData['landing_cta_label'] ?? null,
                        'visible_from' => $pivotData['visible_from'] ?? null,
                        'visible_until' => $pivotData['visible_until'] ?? null,
                        'gallery_media_ids' => $pivotData['gallery_media_ids'] ?? [],
                        'featured_product_ids' => $pivotData['featured_product_ids'] ?? [],
                        'featured_products_columns' => $pivotData['featured_products_columns'] ?? null,
                        'featured_products_heading' => $pivotData['featured_products_heading'] ?? null,
                        'display_mode' => $pivotData['display_mode'] ?? 'products_and_page',
                        'sort_by' => $pivotData['sort_by'] ?? 'position',
                    ]);
                    $this->categoryService->syncCategoryToUrlRewrite($category, $storeId, $newSlug ?: null, $currentSlug ?: null, true);
                }
            }
        }
        if (array_key_exists('custom_attributes', $old)) {
            $category->customAttributes()->delete();
            $attrs = $old['custom_attributes'] ?? [];
            if (is_array($attrs)) {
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

        return ['reverted' => true];
    }
}
