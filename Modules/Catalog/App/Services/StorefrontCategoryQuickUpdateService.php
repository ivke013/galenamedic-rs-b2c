<?php

namespace Modules\Catalog\App\Services;

use Modules\Catalog\App\Models\Category;

/**
 * Partial category updates from storefront drawer (current store pivot only).
 */
final class StorefrontCategoryQuickUpdateService
{
    /** @var list<string> */
    private const PIVOT_FIELDS = [
        'description_above',
        'description_below',
        'h1_override',
        'featured_snippet_paragraph',
        'meta_title',
        'meta_description',
        'meta_robots',
    ];

    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    /**
     * @param  array<string, mixed>  $changes
     * @return array{redirect_info: array<string, mixed>|null}
     */
    public function update(Category $category, int $storeId, array $changes): array
    {
        $pivot = $category->storePivot($storeId);
        if ($pivot === null) {
            throw new \RuntimeException(__('catalog::catalog.save_error'));
        }

        $redirectInfo = null;

        if (array_key_exists('name', $changes) && is_string($changes['name'])) {
            $name = trim($changes['name']);
            if ($name !== '') {
                $category->update(['name' => $name]);
            }
        }

        $pivotUpdates = [];

        if (array_key_exists('enabled', $changes)) {
            $pivotUpdates['is_active'] = (bool) $changes['enabled'];
        }
        if (array_key_exists('include_in_menu', $changes)) {
            $pivotUpdates['include_in_menu'] = (bool) $changes['include_in_menu'];
        }

        foreach (self::PIVOT_FIELDS as $field) {
            if (! array_key_exists($field, $changes)) {
                continue;
            }
            $value = $changes[$field];
            if (in_array($field, ['description_above', 'description_below'], true)) {
                $pivotUpdates[$field] = CategoryDescriptionHtmlSanitizer::sanitize(
                    is_string($value) ? $value : null
                );
            } elseif (in_array($field, ['h1_override', 'featured_snippet_paragraph'], true)) {
                $trimmed = trim((string) $value);
                $pivotUpdates[$field] = $trimmed !== '' ? $trimmed : null;
            } else {
                $pivotUpdates[$field] = is_string($value) ? $value : null;
            }
        }

        $slugChange = null;
        if (array_key_exists('slug', $changes) && is_string($changes['slug'])) {
            $newSlug = $this->categoryService->normalizeSlug($changes['slug']);
            if ($newSlug !== '') {
                if (! $this->categoryService->isSlugAvailableForStore($newSlug, $storeId, $category->id)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'slug' => [__('catalog::catalog.slug_taken')],
                    ]);
                }
                $oldSlug = (string) ($pivot->slug ?? '');
                if ($newSlug !== $oldSlug) {
                    $pivotUpdates['slug'] = $newSlug;
                    $slugChange = ['old' => $oldSlug, 'new' => $newSlug];
                }
            }
        }

        if ($pivotUpdates !== []) {
            $category->stores()->updateExistingPivot($storeId, $pivotUpdates);
        }

        if ($slugChange !== null) {
            $redirectInfo = $this->categoryService->syncCategoryToUrlRewrite(
                $category->fresh(),
                $storeId,
                $slugChange['new'],
                $slugChange['old'],
                (bool) ($changes['create_redirect'] ?? true)
            );
        }

        return ['redirect_info' => $redirectInfo];
    }
}
