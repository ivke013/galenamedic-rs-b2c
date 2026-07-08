<?php

namespace Modules\Catalog\App\Services;

use Modules\Catalog\App\Models\Category;

/**
 * Replace a single editable HTML block inside category description fields (store pivot).
 */
final class CategoryContentBlockService
{
    public function __construct(
        private readonly ProductContentBlockService $blocks,
    ) {}

    /**
     * @return array{field: string, html: string}
     */
    public function updateBlock(Category $category, int $storeId, string $field, int $blockIndex, string $blockHtml): array
    {
        if (! in_array($field, ['description_above', 'description_below'], true)) {
            throw new \InvalidArgumentException('Invalid content field.');
        }

        if ($category->storePivot($storeId) === null) {
            throw new \RuntimeException(__('catalog::catalog.save_error'));
        }

        $current = $field === 'description_above'
            ? (string) ($category->getDescriptionAbove($storeId) ?? '')
            : (string) ($category->getDescriptionBelow($storeId) ?? '');

        $updated = $this->blocks->replaceBlockInHtml($current, $blockIndex, $blockHtml);
        $updated = CategoryDescriptionHtmlSanitizer::sanitize($updated) ?? '';

        $category->stores()->updateExistingPivot($storeId, [$field => $updated]);

        return [
            'field' => $field,
            'html' => $updated,
        ];
    }
}
