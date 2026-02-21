<?php

namespace Modules\Catalog\App\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\UrlRedirectAudit;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Store\App\Models\Store;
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
 * - Multi-store: slug unique per store
 *
 * @package Modules\Catalog\App\Services
 */
class CategoryService
{
    public function __construct(
        protected UrlRewriteService $urlRewriteService
    ) {}

    /**
     * Normalize slug (preserves slashes for nested paths like parent/child).
     */
    public function normalizeSlug(string $slug): string
    {
        $slug = trim($slug);
        if ($slug === '') {
            return 'category';
        }
        if (str_contains($slug, '/')) {
            $segments = explode('/', $slug);
            $segments = array_map(fn ($s) => \Illuminate\Support\Str::slug(trim($s)) ?: 'category', $segments);
            return implode('/', array_filter($segments)) ?: 'category';
        }
        return \Illuminate\Support\Str::slug($slug) ?: 'category';
    }

    /**
     * Check if slug is available (not taken by any entity in url_rewrite for this store).
     */
    public function isSlugAvailableForStore(string $slug, int $storeId, ?int $excludeCategoryId = null): bool
    {
        $slug = $this->normalizeSlug($slug);
        return $this->urlRewriteService->isPathAvailable(
            $slug,
            $storeId,
            $excludeCategoryId !== null ? UrlRewrite::ENTITY_CATEGORY : null,
            $excludeCategoryId
        );
    }

    /**
     * Ensure slug is unique within a store (checks url_rewrite). Appends -2, -3 etc. if conflict.
     */
    public function ensureUniqueSlugForStore(string $baseSlug, int $storeId, ?int $excludeCategoryId = null): string
    {
        $slug = $this->normalizeSlug($baseSlug);
        if ($this->urlRewriteService->isPathAvailable($slug, $storeId, UrlRewrite::ENTITY_CATEGORY, $excludeCategoryId)) {
            return $slug;
        }
        $i = 2;
        $maxAttempts = 500;
        while ($i < $maxAttempts) {
            $candidate = $slug . '-' . $i;
            if ($this->urlRewriteService->isPathAvailable($candidate, $storeId, UrlRewrite::ENTITY_CATEGORY, $excludeCategoryId)) {
                return $candidate;
            }
            $i++;
        }
        return $slug . '-' . $i;
    }

    /**
     * Build full slug path from first real category (skip default root) to current category.
     */
    protected function buildFullSlugPathFromTree(Category $category): string
    {
        $segments = [];
        $current = $category;
        while ($current) {
            if (!$current->is_default) {
                array_unshift($segments, \Illuminate\Support\Str::slug($current->name) ?: 'category');
            }
            $current = $current->parent;
        }
        return implode('/', $segments) ?: 'category';
    }

    /**
     * Suggest slug for a category (by parent_id, name, store). Used by admin when typing name.
     */
    public function suggestSlugForStore(?int $parentId, string $name, int $storeId, ?int $excludeCategoryId = null): string
    {
        $segment = \Illuminate\Support\Str::slug($name) ?: 'category';
        if (!$parentId) {
            return $this->ensureUniqueSlugForStore($segment, $storeId, $excludeCategoryId);
        }
        $parent = Category::find($parentId);
        if (!$parent) {
            return $this->ensureUniqueSlugForStore($segment, $storeId, $excludeCategoryId);
        }
        $parentPath = $this->buildFullSlugPathFromTree($parent);
        $fullSlug = $parentPath ? $parentPath . '/' . $segment : $segment;
        return $this->ensureUniqueSlugForStore($fullSlug, $storeId, $excludeCategoryId);
    }

    /**
     * Generate nested slug for category in store: full path from root to leaf.
     */
    public function generateNestedSlugForStore(Category $category, int $storeId, ?int $excludeCategoryId = null): string
    {
        $fullSlug = $this->buildFullSlugPathFromTree($category);
        return $this->ensureUniqueSlugForStore($fullSlug, $storeId, $excludeCategoryId ?? $category->id);
    }

    /**
     * Attach category to a store with default pivot data. Uses unique nested slug.
     * Also syncs to url_rewrite for Magento-style routing.
     */
    public function attachToStore(Category $category, int $storeId, array $overrides = []): void
    {
        if ($category->stores()->where('stores.id', $storeId)->exists()) {
            return;
        }
        try {
            $slug = $overrides['slug'] ?? $this->generateNestedSlugForStore($category, $storeId);
            $maxPos = DB::table('category_store')->where('store_id', $storeId)->max('position') ?? 0;
            $category->stores()->attach($storeId, array_merge([
                'is_active' => true,
                'include_in_menu' => true,
                'slug' => $slug,
                'position' => $maxPos + 1,
                'display_mode' => 'products_and_page',
                'sort_by' => 'position',
            ], $overrides));

            $this->syncCategoryToUrlRewrite($category, $storeId, $slug);
        } catch (\Illuminate\Database\QueryException $e) {
            $msg = $e->getMessage();
            if (str_contains($msg, 'Duplicate') || str_contains($msg, 'UNIQUE constraint')) {
                // Race: row was inserted by another request, ignore
                return;
            }
            throw $e;
        }
    }

    /**
     * Sync category slug to url_rewrite for Magento-style routing.
     * When oldSlug is provided, createRedirect is true and slug differs, creates 301 redirect from old to new.
     * Returns ['redirect_created' => bool, 'redirect_from' => string, 'redirect_to' => string] or null.
     */
    public function syncCategoryToUrlRewrite(Category $category, int $storeId, ?string $slug = null, ?string $oldSlug = null, bool $createRedirect = true): ?array
    {
        $slug = $slug ?? $category->getSlugForStore($storeId);
        if (!$slug) {
            return null;
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('url_rewrite')) {
            return null;
        }
        try {
            $oldSlug = $oldSlug ? trim($oldSlug, '/') : null;
            $newSlug = trim($slug, '/');

            // Slug revert: if newSlug is owned by a redirect (user reverting to old URL), delete it first
            $this->urlRewriteService->deleteRedirect($storeId, $newSlug);

            $this->urlRewriteService->upsert(
                UrlRewrite::ENTITY_CATEGORY,
                $category->id,
                $slug,
                $storeId
            );
            if ($createRedirect && $oldSlug && $oldSlug !== $newSlug) {
                // SEO: consolidate chains – redirects that point to oldSlug now point to newSlug
                $this->urlRewriteService->consolidateRedirectsToTarget($storeId, $oldSlug, $newSlug);
                $this->urlRewriteService->createRedirect($oldSlug, $newSlug, $storeId);
                $this->logRedirectAudit($storeId, $oldSlug, $newSlug, UrlRewrite::ENTITY_CATEGORY, $category->id);
                return ['redirect_created' => true, 'redirect_from' => $oldSlug, 'redirect_to' => $newSlug];
            }
        } catch (\Throwable $e) {
            // Ignore if url_rewrite not yet migrated
        }
        return null;
    }

    /**
     * Log 301 redirect creation to audit table.
     */
    protected function logRedirectAudit(int $storeId, string $fromPath, string $toPath, string $entityType, int $entityId): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('url_redirect_audit')) {
            return;
        }
        try {
            UrlRedirectAudit::create([
                'store_id' => $storeId,
                'request_path' => trim($fromPath, '/'),
                'target_path' => trim($toPath, '/'),
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Ignore audit failure
        }
    }

    /**
     * Check if $descendant is in the subtree of $ancestor (would create cycle if ancestor moved under descendant).
     */
    public function isDescendantOf(Category $descendant, Category $ancestor): bool
    {
        $current = $descendant;
        while ($current->parent_id) {
            $current = $current->parent;
            if ($current->id === $ancestor->id) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get tree root for a category (walk parent_id up until null).
     */
    public function getTreeRootForCategory(Category $category): ?Category
    {
        $current = $category;
        while ($current->parent_id) {
            $current = $current->parent;
        }
        return $current;
    }

    /**
     * Get store IDs that show the tree containing this category (Magento-style: stores whose root is this category's tree root).
     */
    public function getStoreIdsForCategoryTree(Category $category): array
    {
        try {
            $root = $this->getTreeRootForCategory($category);
            if (!$root) {
                return [];
            }
            return Store::query()
                ->where('root_category_id', $root->id)
                ->where('is_active', true)
                ->pluck('id')
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Build breadcrumb path for a category (root to current). Uses 2 queries: collect path IDs, then bulk load.
     */
    public function getBreadcrumb(Category $category): array
    {
        $chain = [];
        $nextId = $category->id;
        while ($nextId) {
            $chain[] = $nextId;
            $nextId = DB::table('categories')->where('id', $nextId)->value('parent_id');
        }
        if (empty($chain)) {
            return [];
        }
        $categories = Category::whereIn('id', $chain)->get()->keyBy('id');
        $ordered = array_reverse($chain);
        return array_map(fn ($id) => ['id' => $id, 'name' => $categories->get($id)?->name ?? ''], $ordered);
    }

    /**
     * Get store IDs for a new category's parent - the parent is in those stores' trees.
     */
    public function getStoreIdsForNewCategory(?int $parentId): array
    {
        if (!$parentId) {
            return Store::query()->whereNotNull('root_category_id')->where('is_active', true)->pluck('id')->all();
        }
        $parent = Category::find($parentId);
        if (!$parent) {
            return [];
        }
        return $this->getStoreIdsForCategoryTree($parent);
    }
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
     * Duplicate a category, optionally with all descendants.
     * Optionally under a different parent (for paste-as-copy).
     */
    public function duplicate(Category $source, bool $withChildren = false, ?int $targetParentId = null): Category
    {
        $newParentId = $targetParentId !== null ? $targetParentId : $source->parent_id;
        $newCat = $this->create([
            'parent_id' => $newParentId,
            'name' => $source->name . ' (copy)',
        ]);
        $storeIds = $targetParentId !== null
            ? $this->getStoreIdsForNewCategory($targetParentId)
            : $this->getStoreIdsForCategoryTree($source);
        foreach ($storeIds as $sid) {
            $this->attachToStore($newCat, $sid);
        }
        if ($withChildren) {
            $children = $source->children()->get();
            foreach ($children as $child) {
                $this->duplicateRecursive($child, $newCat->id, $storeIds);
            }
        }
        return $newCat;
    }

    protected function duplicateRecursive(Category $source, int $newParentId, array $storeIds): void
    {
        $newCat = $this->create(['parent_id' => $newParentId, 'name' => $source->name . ' (copy)']);
        foreach ($storeIds as $sid) {
            if (!$newCat->stores()->where('stores.id', $sid)->exists()) {
                $this->attachToStore($newCat, $sid);
            }
        }
        foreach ($source->children()->get() as $child) {
            $this->duplicateRecursive($child, $newCat->id, $storeIds);
        }
    }

    /**
     * Delete category and all its descendants (recursive).
     *
     * @param Category $category Category instance
     * @return bool
     */
    public function delete(Category $category): bool
    {
        foreach ($category->children()->get() as $child) {
            $this->delete($child);
        }
        $categoryId = $category->id;
        $this->urlRewriteService->deleteForEntity(UrlRewrite::ENTITY_CATEGORY, $categoryId);
        $deleted = $category->delete();

        if ($deleted) {
            event(new CategoryDeleted($categoryId));
        }

        return $deleted;
    }

    /**
     * Restore category and re-sync url rewrites for all attached stores.
     */
    public function restoreWithUrlRewriteSync(Category $category): void
    {
        foreach ($category->stores as $store) {
            $slug = $category->getSlugForStore($store->id);
            if ($slug) {
                $this->syncCategoryToUrlRewrite($category, $store->id, $slug);
            }
        }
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

    /**
     * Move category to new parent and/or position.
     * parent_id is global; position is per store when store_id is set.
     */
    public function move(Category $category, array $data): void
    {
        $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : null;
        $position = array_key_exists('position', $data) ? $data['position'] : null;
        $storeId = isset($data['store_id']) ? (int) $data['store_id'] : null;

        $newParentId = $parentId === '' || $parentId === '#' ? null : $parentId;
        if ($newParentId !== null) {
            $newParentId = (int) $newParentId;
        }

        $category->update(['parent_id' => $newParentId]);

        $storeIds = $storeId ? [$storeId] : $this->getStoreIdsForCategoryTree($category);
        if (empty($storeIds) && $category->parent_id === null) {
            $storeIds = Store::query()->whereNotNull('root_category_id')->where('is_active', true)->pluck('id')->all();
        }
        foreach ($storeIds as $sid) {
            if (!$category->stores()->where('stores.id', $sid)->exists()) {
                $this->attachToStore($category, $sid);
            } else {
                $newSlug = $this->generateNestedSlugForStore($category, $sid, $category->id);
                $category->stores()->updateExistingPivot($sid, ['slug' => $newSlug]);
                $this->syncCategoryToUrlRewrite($category, $sid, $newSlug);
            }
            $children = Category::where('parent_id', $newParentId)->get();
            $positions = DB::table('category_store')
                ->where('store_id', $sid)
                ->whereIn('category_id', $children->pluck('id'))
                ->pluck('position', 'category_id');
            $ordered = $children->sortBy(fn ($c) => [$positions[$c->id] ?? 999, $c->id])->values();
            $ids = $ordered->pluck('id')->all();
            $movedId = $category->id;
            $idx = array_search($movedId, $ids);
            if ($idx !== false && $position !== null) {
                $pos = (int) $position;
                array_splice($ids, $idx, 1);
                array_splice($ids, min($pos, count($ids)), 0, [$movedId]);
            }
            foreach ($ids as $i => $cid) {
                if (Category::find($cid)?->stores()->where('stores.id', $sid)->exists()) {
                    DB::table('category_store')
                        ->where('store_id', $sid)
                        ->where('category_id', $cid)
                        ->update(['position' => $i]);
                }
            }
        }
    }
}
