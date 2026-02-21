<?php

namespace Modules\Catalog\App\Actions;

use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;

class RestoreCategoryAction
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * Restore a soft-deleted category and its descendants.
     */
    public function execute(Category $category): bool
    {
        if (!$category->trashed()) {
            return true;
        }

        $this->restoreRecursive($category);
        return true;
    }

    protected function restoreRecursive(Category $category): void
    {
        $children = Category::withTrashed()
            ->where('parent_id', $category->id)
            ->get();

        foreach ($children as $child) {
            if ($child->trashed()) {
                $this->restoreRecursive($child);
            }
        }

        $category->restore();
        $this->categoryService->restoreWithUrlRewriteSync($category->fresh());
    }
}
