<?php

namespace Modules\Catalog\App\Services;

use Modules\Catalog\App\Models\Category;
use App\Events\Catalog\CategoryCreated;
use App\Events\Catalog\CategoryUpdated;
use App\Events\Catalog\CategoryDeleted;

/**
 * CategoryService - Business logika za kategorije
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Emituje evente: CategoryCreated, CategoryUpdated, CategoryDeleted
 * - Translatable content handling
 * - Hierarchical structure management
 * 
 * @package Modules\Catalog\App\Services
 */
class CategoryService
{
    /**
     * Create a new category
     * 
     * @param array $data Category data
     * @return Category
     */
    public function create(array $data): Category
    {
        $category = Category::create($data);

        event(new CategoryCreated($category->id));

        return $category;
    }

    /**
     * Update category
     * 
     * @param Category $category Category instance
     * @param array $data Category data
     * @return Category
     */
    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        event(new CategoryUpdated($category->id));

        return $category;
    }

    /**
     * Delete category
     * 
     * @param Category $category Category instance
     * @return bool
     */
    public function delete(Category $category): bool
    {
        $categoryId = $category->id;
        $deleted = $category->delete();

        if ($deleted) {
            event(new CategoryDeleted($categoryId));
        }

        return $deleted;
    }

    /**
     * Get category tree (hierarchical structure)
     * 
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getTree()
    {
        // TODO: Implement hierarchical tree structure
        return Category::whereNull('parent_id')->with('children')->get();
    }
}
