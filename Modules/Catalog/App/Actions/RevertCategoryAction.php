<?php

namespace Modules\Catalog\App\Actions;

use Illuminate\Http\Request;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;
use Spatie\Activitylog\Models\Activity;

class RevertCategoryAction
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    public function execute(Category $category, int $activityId): array
    {
        $activity = Activity::where('id', $activityId)
            ->where('subject_type', $category->getMorphClass())
            ->where('subject_id', $category->id)
            ->firstOrFail();

        $properties = $activity->properties;
        if (!$properties || !$properties->has('old')) {
            return ['reverted' => false, 'message' => 'No revert data in this revision.'];
        }

        $old = $properties->get('old', []);
        if (isset($old['name'])) {
            $category->update(['name' => $old['name']]);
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
                        'meta_title' => $pivotData['meta_title'] ?? '',
                        'meta_description' => $pivotData['meta_description'] ?? '',
                        'meta_robots' => $pivotData['meta_robots'] ?? null,
                        'og_image_override' => $pivotData['og_image_override'] ?? null,
                        'canonical_override' => $pivotData['canonical_override'] ?? null,
                        'seo_data' => $pivotData['seo_data'] ?? null,
                        'include_in_sitemap' => (bool) ($pivotData['include_in_sitemap'] ?? true),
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
