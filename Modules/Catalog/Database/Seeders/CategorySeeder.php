<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Store\App\Models\Store;

/**
 * Seeds categories from database/sql/categories.sql and database/sql/category_store.sql
 * into the default store, preserving hierarchy and slugs.
 */
class CategorySeeder extends Seeder
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    public function run(): void
    {
        $categoriesPath = database_path('sql/categories.sql');
        $categoryStorePath = database_path('sql/category_store.sql');

        if (! File::exists($categoriesPath) || ! File::exists($categoryStorePath)) {
            return;
        }

        $categories = $this->parseCategoriesFile($categoriesPath);
        $storeData = $this->parseCategoryStoreFile($categoryStorePath);

        if (empty($categories)) {
            return;
        }

        usort($categories, fn ($a, $b) => $a['id'] <=> $b['id']);

        $defaultStore = Store::where('is_default', true)->first() ?? Store::first();
        if (! $defaultStore) {
            return;
        }

        if (Category::where('is_default', true)->exists()) {
            return;
        }

        // Build id_map: old_id -> new Category
        $idMap = [];

        foreach ($categories as $cat) {
            $parentId = isset($cat['parent_id']) ? ($idMap[$cat['parent_id']] ?? null) : null;
            $category = Category::create([
                'parent_id' => $parentId,
                'name' => $cat['name'],
                'is_default' => (bool) $cat['is_default'],
            ]);
            $idMap[$cat['id']] = $category->id;
        }

        // Default display settings for category store pivot (Display Mode, Sort, Subcategory, Per page, Product columns)
        $defaultPivotDisplay = [
            'display_mode' => 'products_and_page',
            'sort_by' => 'newest',
            'subcategory_display' => 'grid',
            'show_subcategories_above_products' => true,
            'per_page' => 12,
            'product_columns' => 4,
        ];

        // Attach categories to default store with slugs, positions and display defaults
        foreach ($storeData as $row) {
            $newCategoryId = $idMap[$row['category_id']] ?? null;
            if (! $newCategoryId) {
                continue;
            }
            $category = Category::find($newCategoryId);
            if (! $category || $category->stores()->where('stores.id', $defaultStore->id)->exists()) {
                continue;
            }
            $pivotData = array_merge($defaultPivotDisplay, [
                'slug' => $row['slug'],
                'position' => (int) $row['position'],
            ]);
            try {
                $this->categoryService->attachToStore($category, $defaultStore->id, $pivotData);
            } catch (UniqueConstraintViolationException $e) {
                $this->categoryService->attachToStore($category, $defaultStore->id, array_merge($defaultPivotDisplay, [
                    'position' => (int) $row['position'],
                ]));
            }
        }

        // Update root_category_id on stores
        $rootCategory = Category::where('is_default', true)->first();
        if ($rootCategory && \Illuminate\Support\Facades\Schema::hasColumn('stores', 'root_category_id')) {
            DB::table('stores')->update(['root_category_id' => $rootCategory->id]);
        }
    }

    /**
     * Parse categories.sql - extract (id, parent_id, name, is_default).
     *
     * @return array<int, array{id: int, parent_id: int|null, name: string, is_default: int}>
     */
    protected function parseCategoriesFile(string $path): array
    {
        $content = File::get($path);
        if (! preg_match('/insert\s+into\s+`categories`.*?values\s+(.+?);/s', $content, $m)) {
            return [];
        }
        $values = $m[1];
        $rows = preg_split('/\)\s*,\s*\(/', trim($values, ' ()'));
        $result = [];
        foreach ($rows as $row) {
            $row = trim($row, ' ()');
            // Match: id, parent_id, name, is_default
            if (preg_match("/^(\d+),(NULL|\d+),'((?:[^'\\\\]|\\\\'|'')*)',(\d)/", $row, $matches)) {
                $result[] = [
                    'id' => (int) $matches[1],
                    'parent_id' => $matches[2] === 'NULL' ? null : (int) $matches[2],
                    'name' => str_replace("''", "'", $matches[3]),
                    'is_default' => (int) $matches[4],
                ];
            }
        }

        return $result;
    }

    /**
     * Parse category_store.sql - extract (category_id, store_id, slug, position) for default store.
     *
     * @return array<int, array{category_id: int, store_id: int, slug: string, position: int}>
     */
    protected function parseCategoryStoreFile(string $path): array
    {
        $content = File::get($path);
        if (! preg_match('/insert\s+into\s+`category_store`.*?values\s+(.+?);/s', $content, $m)) {
            return [];
        }
        $values = $m[1];
        $rows = preg_split('/\)\s*,\s*\(/', trim($values, ' ()'));
        $result = [];
        foreach ($rows as $row) {
            $row = trim($row, ' ()');
            // id, category_id, store_id, is_active, include_in_menu, slug, meta_title, meta_description, description_above, description_below, position, ...
            if (preg_match("/^(\d+),(\d+),(\d+),\d+,\d+,'((?:[^'\\\\]|\\\\'|'')*)'/", $row, $matches)) {
                $slug = str_replace("''", "'", $matches[4]);
                $position = 0;
                if (preg_match("/,(\d+),'products_and_page'/", $row, $posM)) {
                    $position = (int) $posM[1];
                }
                $result[] = [
                    'category_id' => (int) $matches[2],
                    'store_id' => (int) $matches[3],
                    'slug' => $slug,
                    'position' => $position,
                ];
            }
        }

        return $result;
    }
}
