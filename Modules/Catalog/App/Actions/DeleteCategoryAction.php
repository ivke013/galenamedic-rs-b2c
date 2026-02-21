<?php

namespace Modules\Catalog\App\Actions;

use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;

class DeleteCategoryAction
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * Soft delete a category (and descendants).
     *
     * @throws \RuntimeException When category cannot be deleted
     */
    public function execute(Category $category): bool
    {
        if ($category->is_default) {
            throw new \RuntimeException(__('catalog::catalog.cannot_delete_default'));
        }

        if ($category->parent_id === null) {
            throw new \RuntimeException(__('catalog::catalog.cannot_delete_root'));
        }

        $productsCount = $category->products()->count();
        if ($productsCount > 0) {
            throw new \RuntimeException(__('catalog::catalog.cannot_delete_has_products', ['count' => $productsCount]));
        }

        return $this->categoryService->delete($category);
    }
}
